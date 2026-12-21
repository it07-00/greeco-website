<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdminQuickActions
{
    /**
     * @var list<class-string<Model>>
     */
    private const FLAT_SLUG_MODELS = [
        Post::class,
        Course::class,
        Project::class,
        Service::class,
        Page::class,
    ];

    public static function bulkSetBoolean(
        string $name,
        string $attribute,
        bool $value,
        string $label,
        string $notificationVerb,
        string|BackedEnum|null $icon = null,
        string $color = 'success',
        bool $requiresConfirmation = false,
        ?Closure $extraAttributesResolver = null,
    ): BulkAction {
        $action = BulkAction::make($name)
            ->label($label)
            ->icon($icon ?? ($value ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedEyeSlash))
            ->color($color)
            ->deselectRecordsAfterCompletion()
            ->action(function (EloquentCollection $records) use ($attribute, $value, $notificationVerb, $extraAttributesResolver): void {
                $updated = 0;

                foreach ($records as $record) {
                    $payload = [$attribute => $value];
                    if ($extraAttributesResolver !== null) {
                        $payload = array_merge($payload, (array) $extraAttributesResolver($record));
                    }

                    $record->update($payload);
                    $updated++;
                }

                Notification::make()
                    ->title("Đã {$notificationVerb} ({$updated} mục)")
                    ->success()
                    ->send();
            });

        if ($requiresConfirmation) {
            $action->requiresConfirmation();
        }

        return $action;
    }

    /**
     * @param  array<string|int, string>|Closure  $options
     */
    public static function bulkAssignSelect(
        string $name,
        string $attribute,
        string $label,
        string $fieldLabel,
        array|Closure $options,
        string $notificationTitle = 'Đã cập nhật hàng loạt',
        string|BackedEnum|null $icon = null,
        string $color = 'info',
        bool $nullable = false,
        ?string $placeholder = null,
    ): BulkAction {
        return BulkAction::make($name)
            ->label($label)
            ->icon($icon ?? Heroicon::OutlinedTag)
            ->color($color)
            ->form([
                Select::make('target_value')
                    ->label($fieldLabel)
                    ->options($options)
                    ->searchable()
                    ->preload()
                    ->placeholder($placeholder ?? ($nullable ? '— Bỏ phân loại —' : 'Chọn giá trị...'))
                    ->required(! $nullable),
            ])
            ->modalHeading($label)
            ->modalSubmitActionLabel('Áp dụng cho các mục đã chọn')
            ->deselectRecordsAfterCompletion()
            ->action(function (EloquentCollection $records, array $data) use ($attribute, $notificationTitle): void {
                $targetValue = $data['target_value'] ?? null;
                $updated = 0;

                foreach ($records as $record) {
                    $record->update([$attribute => $targetValue]);
                    $updated++;
                }

                Notification::make()
                    ->title("{$notificationTitle} ({$updated} mục)")
                    ->success()
                    ->send();
            });
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function replicateAction(
        string $titleAttribute = 'title',
        ?string $slugAttribute = 'slug',
        array $overrides = [],
        ?Closure $editUrlResolver = null,
    ): Action {
        return Action::make('quick_replicate')
            ->label('Nhân bản')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Nhân bản mục này?')
            ->modalDescription('Hệ thống sẽ tạo một bản sao ở trạng thái ẩn/nháp để bạn rà soát và chỉnh sửa trước khi hiển thị công khai.')
            ->modalSubmitActionLabel('Tạo bản sao')
            ->action(function (Model $record) use ($titleAttribute, $slugAttribute, $overrides, $editUrlResolver): void {
                $excluded = [];
                foreach (['posts_count', 'applications_count', 'registrations_count', 'services_count', 'courses_count'] as $countCol) {
                    if (array_key_exists($countCol, $record->getAttributes())) {
                        $excluded[] = $countCol;
                    }
                }

                $replica = $record->replicate($excluded);

                $rawAttributes = $record->getAttributes();
                if (array_key_exists($titleAttribute, $rawAttributes) && filled($record->getRawOriginal($titleAttribute))) {
                    $originalTitle = (string) $record->getRawOriginal($titleAttribute);
                    $replica->setAttribute($titleAttribute, Str::limit('Bản sao · '.$originalTitle, 250, ''));
                }

                if (is_array($record->getAttribute('translations'))) {
                    $translations = $record->getAttribute('translations');
                    if (filled($translations['en'][$titleAttribute] ?? null)) {
                        $translations['en'][$titleAttribute] = Str::limit('Copy · '.(string) $translations['en'][$titleAttribute], 250, '');
                        $replica->setAttribute('translations', $translations);
                    }
                }

                if ($slugAttribute !== null && array_key_exists($slugAttribute, $rawAttributes)) {
                    $baseSlug = (string) ($record->getAttribute($slugAttribute) ?: Str::slug((string) $replica->getAttribute($titleAttribute)));
                    $replica->setAttribute($slugAttribute, self::generateUniqueSlug($baseSlug, $record::class, $slugAttribute));
                }

                if (array_key_exists('canonical_url', $rawAttributes)) {
                    $replica->setAttribute('canonical_url', null);
                }

                if (array_key_exists('views_count', $rawAttributes)) {
                    $replica->setAttribute('views_count', 0);
                }

                foreach ($overrides as $field => $val) {
                    $replica->setAttribute($field, $val instanceof Closure ? $val($record) : $val);
                }

                $replica->save();

                $notification = Notification::make()
                    ->title('Đã tạo bản sao thành công')
                    ->body((string) ($replica->getAttribute($titleAttribute) ?? ''))
                    ->success();

                if ($editUrlResolver !== null) {
                    $url = $editUrlResolver($replica);
                    if (filled($url)) {
                        $notification->actions([
                            Action::make('edit_replica')
                                ->label('Mở bản sao để sửa')
                                ->url((string) $url),
                        ]);
                    }
                }

                $notification->send();
            });
    }

    public static function openPublicUrlAction(Closure $urlResolver, string $label = 'Xem trên web'): Action
    {
        return Action::make('open_public_url')
            ->label($label)
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (Model $record): bool => filled($urlResolver($record)))
            ->url(fn (Model $record): ?string => $urlResolver($record))
            ->openUrlInNewTab();
    }

    public static function generateUniqueSlug(string $baseSlug, string $modelClass, string $slugAttribute = 'slug'): string
    {
        $maxBaseLength = $modelClass === Course::class ? 460 : 165;
        $cleanBase = Str::limit(Str::slug($baseSlug) ?: 'ban-sao', $maxBaseLength, '');
        $cleanBase = trim($cleanBase, '-');

        $candidate = $cleanBase.'-ban-sao';
        $counter = 2;

        while (self::slugExists($candidate, $modelClass, $slugAttribute)) {
            $candidate = $cleanBase.'-ban-sao-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private static function slugExists(string $slug, string $modelClass, string $slugAttribute): bool
    {
        if (in_array($modelClass, self::FLAT_SLUG_MODELS, true)) {
            foreach (self::FLAT_SLUG_MODELS as $flatModel) {
                if ($flatModel::query()->where($slugAttribute, $slug)->exists()) {
                    return true;
                }
            }

            return false;
        }

        return $modelClass::query()->where($slugAttribute, $slug)->exists();
    }
}
