<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TranslateContentCommand extends Command
{
    protected $signature = 'content:translate
        {--model=* : Tên model cần dịch (ví dụ: Post, Course, Service, Setting). Mặc định dịch tất cả.}
        {--id= : ID bản ghi cụ thể (dùng kèm --model)}
        {--force : Dịch đè lại cả các trường đã có bản dịch tiếng Anh}
        {--dry-run : Chỉ xem trước số bản ghi cần dịch, không gọi API và không lưu}
        {--limit=0 : Giới hạn số bản ghi mỗi model (0 = không giới hạn)}
        {--delay=4 : Số giây nghỉ giữa các lần gọi Gemini API để tránh vượt giới hạn tốc độ (429)}';

    protected $description = 'Dịch tự động nội dung CMS song ngữ (VI → EN) bằng Gemini API';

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

        if (! $dryRun && (! Schema::hasColumn('posts', 'translations') || ! Schema::hasColumn('settings', 'value_en'))) {
            $this->error('Cơ sở dữ liệu chưa có cột translations / value_en. Vui lòng chạy "php artisan migrate" trước.');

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
                $result = $this->callWithRetry(fn () => $translator->translateFields($sourceFields, 'vi', 'en', $modelName));

                if ($result === []) {
                    $skippedCount++;

                    continue;
                }

                $translations['en'] = array_merge($existingEn, $result);
                $record->translations = $translations;
                $record->save();

                $this->info("  ✓ #{$record->getKey()}: đã dịch ".count($result).' trường.');
                $translatedCount++;
                $this->pauseBetweenRequests();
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
            ->whereNotIn('key', ContentTranslations::NON_TRANSLATABLE_SETTING_KEYS)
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
            if (! ContentTranslations::isTranslatableSetting($setting)) {
                $skippedCount++;

                continue;
            }

            $value = trim((string) $setting->value);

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
                $translated = $this->callWithRetry(fn () => $translator->translateText(
                    $value,
                    'vi',
                    'en',
                    $setting->type === 'editor',
                    'Website Setting ('.$setting->key.')',
                ));

                if (blank($translated)) {
                    $skippedCount++;

                    continue;
                }

                $setting->value_en = $translated;
                $setting->save();

                $this->info("  ✓ #{$setting->id} ({$setting->key}): đã dịch.");
                $translatedCount++;
                $this->pauseBetweenRequests();
            } catch (Throwable $e) {
                $this->error("  ✗ #{$setting->id} ({$setting->key}): {$e->getMessage()}");
                $failedCount++;
            }
        }

        return [$translatedCount, $skippedCount, $failedCount];
    }

    /**
     * Retry transient 429 / 503 Gemini API errors with backoff.
     */
    private function callWithRetry(callable $callback): mixed
    {
        $maxAttempts = app()->runningUnitTests() ? 1 : 4;
        $attempt = 0;

        while (true) {
            $attempt++;
            try {
                return $callback();
            } catch (Throwable $e) {
                $message = $e->getMessage();
                $isTransient = str_contains($message, '(429)') || str_contains($message, 'HTTP 503');

                if (! $isTransient || $attempt >= $maxAttempts) {
                    throw $e;
                }

                $waitSeconds = str_contains($message, '(429)') ? (20 * $attempt) : (8 * $attempt);
                $this->warn("    ⏳ Gặp giới hạn tạm thời, đợi {$waitSeconds}s rồi thử lại (lần {$attempt}/{$maxAttempts})...");
                sleep($waitSeconds);
            }
        }
    }

    private function pauseBetweenRequests(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $delay = max(0, (int) $this->option('delay'));
        if ($delay > 0) {
            sleep($delay);
        }
    }
}
