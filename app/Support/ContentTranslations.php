<?php

namespace App\Support;

use App\Services\GeminiTranslator;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ContentTranslations
{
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
                    'excerpt', 'description', 'meta_description', 'instructor_description' => Textarea::make($name)->label($label)->rows(4),
                    default => TextInput::make($name)->label($label)->maxLength(in_array($field, ['title', 'name', 'meta_title', 'meta_keywords', 'tag', 'instructor_role'], true) ? 500 : 191),
                };
            }, self::FIELDS[$model]))
            ->collapsible()->collapsed()->columnSpanFull();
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
                    $sourceValue = $get($field);
                    if (blank($sourceValue)) {
                        continue;
                    }

                    $hasAnySource = true;
                    $existingTranslation = $get('translations.en.'.$field);

                    if ($overwrite || blank($existingTranslation)) {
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
                        $set('translations.en.'.$field, $value);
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
