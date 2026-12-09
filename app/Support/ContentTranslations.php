<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\GeminiTranslator;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class ContentTranslations
{
    public const NON_TRANSLATABLE_SETTING_KEYS = [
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

    public const FIELDS = [
        'Page' => ['title', 'excerpt', 'content', 'meta_title', 'meta_description', 'meta_keywords'],
        'Post' => ['title', 'excerpt', 'content', 'meta_title', 'meta_description', 'meta_keywords', 'tags'],
        'Service' => ['name', 'short_description', 'content', 'meta_title', 'meta_description', 'meta_keywords'],
        'Project' => ['title', 'excerpt', 'content', 'client_name', 'location', 'meta_title', 'meta_description'],
        'Course' => ['title', 'description', 'content', 'tag', 'price', 'instructor_role', 'instructor_description', 'curriculum', 'meta_title', 'meta_description', 'meta_keywords'],
        'ServiceCategory' => ['name', 'description'],
        'PostCategory' => ['name', 'description'],
        'CourseCategory' => ['name'],
        'TeamMember' => ['role', 'description'],
        'Gallery' => ['title'],
        'Document' => ['title', 'type', 'description'],
    ];

    public static function section(string $model): Section
    {
        return Section::make('English / Tiếng Anh')
            ->key('translations_en_section')
            ->description('Nhập nội dung tiếng Anh hoặc dùng nút dịch AI từ tiếng Việt. Để trống để hiển thị bản gốc tiếng Việt. Slug, tên riêng và tệp dùng chung.')
            ->headerActions([
                self::translateAction($model, overwrite: false),
                self::translateAction($model, overwrite: true),
            ])
            ->schema(array_map(function (string $field) {
                $name = 'translations.en.'.$field;
                $label = ucfirst(str_replace('_', ' ', $field)).' (EN)';

                return match ($field) {
                    'content' => OptimizedImageUpload::configureRichEditor(RichEditor::make($name)->label($label))
                        ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('translations/attachments')->columnSpanFull(),
                    'tags' => TagsInput::make($name)->label($label),
                    'curriculum' => Repeater::make($name)->label($label)->defaultItems(0)->schema([
                        TextInput::make('title')->label('Chapter')->required(),
                        Repeater::make('lessons')->defaultItems(0)->schema([
                            TextInput::make('title')->label('Lesson')->required(),
                            TextInput::make('duration')->label('Duration'),
                        ]),
                    ])->columnSpanFull(),
                    'excerpt', 'description', 'short_description', 'meta_description', 'instructor_description' => Textarea::make($name)->label($label)->rows(4),
                    default => TextInput::make($name)->label($label)->maxLength(in_array($field, ['title', 'name', 'meta_title', 'meta_keywords', 'tag', 'instructor_role'], true) ? 500 : 191),
                };
            }, self::FIELDS[$model]))
            ->collapsible()->collapsed()->columnSpanFull();
    }

    /**
     * @return array{translated: int, total: int}
     */
    public static function translationProgress(Model $record, string $model): array
    {
        $fields = self::FIELDS[$model] ?? [];
        $translations = is_array($record->translations ?? null) ? $record->translations : [];
        $existingEn = is_array($translations['en'] ?? null) ? $translations['en'] : [];

        $total = 0;
        $translated = 0;

        foreach ($fields as $field) {
            $source = $record->getAttribute($field);
            $sourceIsEmpty = $field === 'content'
                ? self::isRichContentEmpty($source)
                : blank($source);

            if ($sourceIsEmpty) {
                continue;
            }

            $total++;
            $existing = $existingEn[$field] ?? null;
            $hasExisting = $field === 'content'
                ? ! self::isRichContentEmpty($existing)
                : filled($existing);

            if ($hasExisting) {
                $translated++;
            }
        }

        return [
            'translated' => $translated,
            'total' => $total,
        ];
    }

    public static function statusColumn(string $model): TextColumn
    {
        return TextColumn::make('en_translation_status')
            ->label('Tiếng Anh (EN)')
            ->badge()
            ->state(function (Model $record) use ($model): string {
                $progress = self::translationProgress($record, $model);

                if ($progress['total'] === 0) {
                    return '—';
                }

                if ($progress['translated'] === 0) {
                    return 'Chưa dịch';
                }

                if ($progress['translated'] >= $progress['total']) {
                    return 'Đủ EN';
                }

                return "EN {$progress['translated']}/{$progress['total']}";
            })
            ->color(function (Model $record) use ($model): string {
                $progress = self::translationProgress($record, $model);

                if ($progress['total'] === 0 || $progress['translated'] === 0) {
                    return 'gray';
                }

                return $progress['translated'] >= $progress['total'] ? 'success' : 'warning';
            });
    }

    public static function bulkTranslateAction(string $model): BulkAction
    {
        return BulkAction::make('bulk_translate_en')
            ->label('Dịch tự động AI (VI → EN)')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Dịch các bản ghi đã chọn sang tiếng Anh?')
            ->modalDescription('Hệ thống sẽ dùng Gemini AI dịch các trường tiếng Anh còn trống của các bản ghi đã chọn. Bản dịch tiếng Anh đã có sẵn sẽ được giữ nguyên.')
            ->modalSubmitActionLabel('Bắt đầu dịch')
            ->deselectRecordsAfterCompletion()
            ->action(function (EloquentCollection $records) use ($model): void {
                $translator = app(GeminiTranslator::class);
                $fields = self::FIELDS[$model] ?? [];

                $translatedCount = 0;
                $skippedCount = 0;
                $failedCount = 0;
                $lastError = null;

                foreach ($records as $record) {
                    $translations = is_array($record->translations ?? null) ? $record->translations : [];
                    $existingEn = is_array($translations['en'] ?? null) ? $translations['en'] : [];
                    $sourceFields = [];

                    foreach ($fields as $field) {
                        $value = $record->getAttribute($field);
                        if (blank($value) || filled($existingEn[$field] ?? null)) {
                            continue;
                        }

                        $sourceFields[$field] = $value;
                    }

                    if ($sourceFields === []) {
                        $skippedCount++;

                        continue;
                    }

                    try {
                        $result = $translator->translateFields($sourceFields, 'vi', 'en', $model);

                        if ($result === []) {
                            $skippedCount++;

                            continue;
                        }

                        $translations['en'] = array_merge($existingEn, $result);
                        $record->translations = $translations;
                        $record->save();
                        $translatedCount++;
                    } catch (Throwable $e) {
                        $failedCount++;
                        $lastError = $e->getMessage();
                    }
                }

                $notification = Notification::make()
                    ->title("Đã dịch {$translatedCount} bản ghi sang tiếng Anh")
                    ->body("Bỏ qua: {$skippedCount} bản ghi. Lỗi: {$failedCount}.".($lastError ? " Chi tiết lỗi: {$lastError}" : ''));

                if ($failedCount > 0 && $translatedCount === 0) {
                    $notification->danger()->send();
                } elseif ($failedCount > 0) {
                    $notification->warning()->send();
                } else {
                    $notification->success()->send();
                }
            });
    }

    public static function isTranslatableSetting(Setting $setting): bool
    {
        if (! in_array($setting->type, ['text', 'textarea', 'editor'], true)) {
            return false;
        }

        if (in_array($setting->key, self::NON_TRANSLATABLE_SETTING_KEYS, true)) {
            return false;
        }

        $value = trim((string) $setting->value);

        if ($value === '' || preg_match('/^https?:\/\//i', $value) || preg_match('/^[\d\s.,+%+-]+$/', $value)) {
            return false;
        }

        return true;
    }

    public static function richContentToHtml(mixed $value): string
    {
        if (is_array($value) && ($value['type'] ?? null) === 'doc') {
            return RichContentRenderer::make($value)->toHtml();
        }

        return is_string($value) ? $value : '';
    }

    public static function isRichContentEmpty(mixed $value): bool
    {
        $html = self::richContentToHtml($value);

        if (trim($html) === '') {
            return true;
        }

        $plainText = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($plainText !== '' && preg_replace('/[\s\x{00A0}]+/u', '', $plainText) !== '') {
            return false;
        }

        return ! preg_match('/<(?:img|iframe|video|audio|embed|object|hr)\b/i', $html);
    }

    /**
     * @return array<string, mixed>
     */
    public static function htmlToRichContentDocument(string $html): array
    {
        return RichContentRenderer::make($html)->getEditor()->getDocument();
    }

    private static function translateAction(string $model, bool $overwrite): Action
    {
        $action = Action::make($overwrite ? 'translate_en_overwrite' : 'translate_en_missing')
            ->label($overwrite ? 'Dịch lại toàn bộ (AI)' : 'Dịch tự động AI (VI → EN)')
            ->icon($overwrite ? Heroicon::OutlinedArrowPath : Heroicon::OutlinedSparkles)
            ->color($overwrite ? 'gray' : 'success')
            ->size('sm')
            ->outlined()
            ->action(function (Get $get, Set $set) use ($model, $overwrite): void {
                $fields = self::FIELDS[$model] ?? [];
                $sourceToTranslate = [];
                $hasAnySource = false;

                foreach ($fields as $field) {
                    $rawSource = $get($field);
                    $isRichContent = $field === 'content';

                    if ($isRichContent) {
                        if (self::isRichContentEmpty($rawSource)) {
                            continue;
                        }
                        $sourceValue = self::richContentToHtml($rawSource);
                    } else {
                        if (blank($rawSource)) {
                            continue;
                        }
                        $sourceValue = $rawSource;
                    }

                    $hasAnySource = true;
                    $existingTranslation = $get('translations.en.'.$field);
                    $existingIsEmpty = $isRichContent
                        ? self::isRichContentEmpty($existingTranslation)
                        : blank($existingTranslation);

                    if ($overwrite || $existingIsEmpty) {
                        $sourceToTranslate[$field] = $sourceValue;
                    }
                }

                if (! $hasAnySource) {
                    Notification::make()
                        ->title('Chưa có nội dung tiếng Việt để dịch')
                        ->body('Vui lòng nhập nội dung tiếng Việt trước khi sử dụng dịch tự động.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($sourceToTranslate === []) {
                    Notification::make()
                        ->title('Các trường đã có bản dịch tiếng Anh')
                        ->body('Nhấn "Dịch lại toàn bộ (AI)" nếu bạn muốn dịch đè lại toàn bộ các trường.')
                        ->info()
                        ->send();

                    return;
                }

                try {
                    $translated = app(GeminiTranslator::class)->translateFields(
                        $sourceToTranslate,
                        'vi',
                        'en',
                        $model,
                    );

                    foreach ($translated as $field => $value) {
                        if ($field === 'content' && is_string($value)) {
                            $set('translations.en.'.$field, self::htmlToRichContentDocument($value));
                        } else {
                            $set('translations.en.'.$field, $value);
                        }
                    }

                    Notification::make()
                        ->title('Đã dịch xong '.count($translated).' trường sang tiếng Anh')
                        ->body('Vui lòng mở mục English / Tiếng Anh để rà soát trước khi lưu.')
                        ->success()
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Không thể dịch tự động')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });

        if ($overwrite) {
            $action
                ->requiresConfirmation()
                ->modalHeading('Dịch lại toàn bộ sang tiếng Anh?')
                ->modalDescription('Thao tác này sẽ dùng Gemini AI dịch lại và ghi đè toàn bộ các trường tiếng Anh hiện có trong biểu mẫu.')
                ->modalSubmitActionLabel('Dịch lại');
        }

        return $action;
    }
}
