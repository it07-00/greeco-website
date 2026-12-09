<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class TranslateContentCommand extends Command
{
    protected $signature = 'content:translate
        {--model=* : Tên model cần dịch (ví dụ: Post, Course, Service, Setting). Mặc định dịch tất cả.}
        {--id= : ID bản ghi cụ thể (dùng kèm --model)}
        {--force : Dịch đè lại cả các trường đã có bản dịch tiếng Anh}
        {--dry-run : Chỉ xem trước số bản ghi cần dịch, không gọi API và không lưu}
        {--limit=0 : Giới hạn số bản ghi mỗi model (0 = không giới hạn)}';

    protected $description = 'Dịch tự động nội dung CMS song ngữ (VI → EN) bằng Gemini API';

    private const NON_TRANSLATABLE_SETTING_KEYS = [
        'phone',
        'phone_2',
        'phone_name',
        'phone_2_name',
        'email',
        'facebook_url',
        'twitter_url',
        'youtube_url',
        'pinterest_url',
        'instagram_url',
        'whatsapp_url',
        'zalo_url',
        'messenger_url',
    ];

    public function handle(GeminiTranslator $translator): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $limit = max(0, (int) $this->option('limit'));
        $recordId = $this->option('id');

        if (! $dryRun && ! $translator->isConfigured()) {
            $this->error('Chưa cấu hình GEMINI_API_KEY trong tệp .env.');

            return self::FAILURE;
        }

        $previousLocale = app()->getLocale();
        app()->setLocale('vi');

        try {
            $availableModels = array_merge(array_keys(ContentTranslations::FIELDS), ['Setting']);
            $requestedModels = array_values(array_filter((array) $this->option('model')));

            if ($requestedModels === []) {
                $targetModels = $availableModels;
            } else {
                $invalid = array_diff($requestedModels, $availableModels);
                if ($invalid !== []) {
                    $this->error('Model không hợp lệ: '.implode(', ', $invalid));
                    $this->line('Các model hỗ trợ: '.implode(', ', $availableModels));

                    return self::FAILURE;
                }
                $targetModels = $requestedModels;
            }

            $totalTranslated = 0;
            $totalSkipped = 0;
            $totalFailed = 0;

            foreach ($targetModels as $modelName) {
                if ($modelName === 'Setting') {
                    [$translated, $skipped, $failed] = $this->translateSettings($translator, $force, $dryRun, $limit, $recordId);
                } else {
                    [$translated, $skipped, $failed] = $this->translateModel($modelName, $translator, $force, $dryRun, $limit, $recordId);
                }

                $totalTranslated += $translated;
                $totalSkipped += $skipped;
                $totalFailed += $failed;
            }

            $this->newLine();
            $this->info(sprintf(
                'Hoàn tất%s: %d bản ghi đã dịch, %d bản ghi bỏ qua, %d lỗi.',
                $dryRun ? ' (dry-run)' : '',
                $totalTranslated,
                $totalSkipped,
                $totalFailed,
            ));

            return $totalFailed > 0 ? self::FAILURE : self::SUCCESS;
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function translateModel(
        string $modelName,
        GeminiTranslator $translator,
        bool $force,
        bool $dryRun,
        int $limit,
        mixed $recordId,
    ): array {
        /** @var class-string<Model> $modelClass */
        $modelClass = 'App\\Models\\'.$modelName;
        $fields = ContentTranslations::FIELDS[$modelName] ?? [];

        if (! class_exists($modelClass) || $fields === []) {
            return [0, 0, 0];
        }

        $query = $modelClass::query()->orderBy('id');

        if (filled($recordId)) {
            $query->whereKey($recordId);
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $records = $query->get();

        if ($records->isEmpty()) {
            return [0, 0, 0];
        }

        $this->line("<comment>[{$modelName}]</comment> Kiểm tra {$records->count()} bản ghi...");

        $translatedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        foreach ($records as $record) {
            $translations = is_array($record->translations) ? $record->translations : [];
            $existingEn = is_array($translations['en'] ?? null) ? $translations['en'] : [];
            $sourceFields = [];

            foreach ($fields as $field) {
                $value = $record->getAttribute($field);
                if (blank($value)) {
                    continue;
                }

                if ($force || blank($existingEn[$field] ?? null)) {
                    $sourceFields[$field] = $value;
                }
            }

            if ($sourceFields === []) {
                $skippedCount++;

                continue;
            }

            if ($dryRun) {
                $this->line("  - #{$record->getKey()}: sẽ dịch ".count($sourceFields).' trường ('.implode(', ', array_keys($sourceFields)).')');
                $translatedCount++;

                continue;
            }

            try {
                $result = $translator->translateFields($sourceFields, 'vi', 'en', $modelName);

                if ($result === []) {
                    $skippedCount++;

                    continue;
                }

                $translations['en'] = array_merge($existingEn, $result);
                $record->translations = $translations;
                $record->save();

                $this->info("  ✓ #{$record->getKey()}: đã dịch ".count($result).' trường.');
                $translatedCount++;
            } catch (Throwable $e) {
                $this->error("  ✗ #{$record->getKey()}: {$e->getMessage()}");
                $failedCount++;
            }
        }

        return [$translatedCount, $skippedCount, $failedCount];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function translateSettings(
        GeminiTranslator $translator,
        bool $force,
        bool $dryRun,
        int $limit,
        mixed $recordId,
    ): array {
        $query = Setting::query()
            ->whereIn('type', ['text', 'textarea', 'editor'])
            ->whereNotIn('key', self::NON_TRANSLATABLE_SETTING_KEYS)
            ->orderBy('id');

        if (filled($recordId)) {
            $query->whereKey($recordId);
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $settings = $query->get();

        if ($settings->isEmpty()) {
            return [0, 0, 0];
        }

        $this->line("<comment>[Setting]</comment> Kiểm tra {$settings->count()} cấu hình...");

        $translatedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        foreach ($settings as $setting) {
            $value = trim((string) $setting->value);

            if ($value === '' || preg_match('/^https?:\/\//i', $value) || preg_match('/^[\d\s.,+%+-]+$/', $value)) {
                $skippedCount++;

                continue;
            }

            if (! $force && filled($setting->value_en)) {
                $skippedCount++;

                continue;
            }

            if ($dryRun) {
                $this->line("  - #{$setting->id} ({$setting->key}): sẽ dịch value_en");
                $translatedCount++;

                continue;
            }

            try {
                $translated = $translator->translateText(
                    $value,
                    'vi',
                    'en',
                    $setting->type === 'editor',
                    'Website Setting ('.$setting->key.')',
                );

                if (blank($translated)) {
                    $skippedCount++;

                    continue;
                }

                $setting->value_en = $translated;
                $setting->save();

                $this->info("  ✓ #{$setting->id} ({$setting->key}): đã dịch.");
                $translatedCount++;
            } catch (Throwable $e) {
                $this->error("  ✗ #{$setting->id} ({$setting->key}): {$e->getMessage()}");
                $failedCount++;
            }
        }

        return [$translatedCount, $skippedCount, $failedCount];
    }
}
