<?php

namespace App\Filament\Resources\Settings\Tables;

use App\Models\Setting;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;

class SettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('key', ['phone_name', 'phone_2_name']))
            ->groups([
                Group::make('group')
                    ->label('Nhóm cấu hình')
                    ->getTitleFromRecordUsing(fn ($record): string => match ($record->group) {
                        'general' => 'Logo & nhận diện',
                        'contact' => 'Liên hệ',
                        'social' => 'Mạng xã hội',
                        'seo' => 'SEO',
                        default => 'Khác',
                    })
                    ->collapsible(),
            ])
            ->defaultGroup('group')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('key')
                    ->label('Tên cấu hình')
                    ->state(fn ($record) => $record->label)
                    ->description(fn ($record) => $record->key)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Mô tả ý nghĩa')
                    ->state(fn ($record) => $record->description)
                    ->wrap(),
                TextColumn::make('group')
                    ->label('Nhóm')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'general' => 'gray',
                        'contact' => 'info',
                        'social' => 'warning',
                        'seo' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'general' => 'Logo & nhận diện',
                        'contact' => 'Liên hệ',
                        'social' => 'Mạng xã hội',
                        'seo' => 'SEO',
                        default => $state,
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('value')
                    ->label('Giá trị')
                    ->limit(50)
                    ->searchable()
                    ->state(fn (Setting $record) => $record->type === 'image' ? null : $record->value),
                ImageColumn::make('preview')
                    ->label('Ảnh')
                    ->disk('public')
                    ->state(fn (Setting $record) => $record->type === 'image' ? $record->value : null),
                TextColumn::make('type')
                    ->label('Kiểu')
                    ->searchable(),
                TextColumn::make('en_translation_status')
                    ->label('Tiếng Anh (EN)')
                    ->badge()
                    ->state(function (Setting $record): string {
                        if (! ContentTranslations::isTranslatableSetting($record)) {
                            return '—';
                        }

                        return filled($record->value_en) ? 'Đã dịch' : 'Chưa dịch';
                    })
                    ->color(function (Setting $record): string {
                        if (! ContentTranslations::isTranslatableSetting($record)) {
                            return 'gray';
                        }

                        return filled($record->value_en) ? 'success' : 'warning';
                    }),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label('Nhóm cấu hình')
                    ->options([
                        'general' => 'Logo & nhận diện',
                        'contact' => 'Liên hệ',
                        'social' => 'Mạng xã hội',
                        'seo' => 'SEO',
                    ]),
            ])
            ->recordActions([
                Action::make('quick_edit_value')
                    ->label('Sửa nhanh')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('info')
                    ->visible(fn (Setting $record): bool => in_array($record->type, ['text', 'textarea'], true))
                    ->modalHeading(fn (Setting $record): string => 'Cập nhật nhanh: '.($record->label ?: $record->key))
                    ->fillForm(fn (Setting $record): array => [
                        'value' => $record->value,
                        'value_en' => $record->value_en,
                    ])
                    ->form(fn (Setting $record): array => [
                        $record->type === 'textarea'
                            ? Textarea::make('value')->label('Giá trị (Tiếng Việt)')->rows(4)
                            : TextInput::make('value')->label('Giá trị (Tiếng Việt)')->maxLength(1000),
                        ...(ContentTranslations::isTranslatableSetting($record)
                            ? [
                                $record->type === 'textarea'
                                    ? Textarea::make('value_en')->label('Giá trị (Tiếng Anh - EN)')->rows(4)
                                    : TextInput::make('value_en')->label('Giá trị (Tiếng Anh - EN)')->maxLength(1000),
                            ]
                            : []),
                    ])
                    ->modalSubmitActionLabel('Lưu ngay')
                    ->action(function (Setting $record, array $data): void {
                        $payload = ['value' => $data['value'] ?? null];
                        if (array_key_exists('value_en', $data)) {
                            $payload['value_en'] = $data['value_en'];
                        }
                        $record->update($payload);

                        Notification::make()
                            ->title('Đã cập nhật cấu hình '.($record->label ?: $record->key))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_translate_settings_en')
                        ->label('Dịch tự động AI (VI → EN)')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Dịch các cấu hình đã chọn sang tiếng Anh?')
                        ->modalDescription('Hệ thống sẽ dùng Gemini AI dịch các cấu hình văn bản chưa có Giá trị (EN). Các cấu hình ảnh, tệp, số điện thoại hoặc URL sẽ được bỏ qua.')
                        ->modalSubmitActionLabel('Bắt đầu dịch')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $translator = app(GeminiTranslator::class);
                            $translatedCount = 0;
                            $skippedCount = 0;
                            $failedCount = 0;
                            $lastError = null;

                            foreach ($records as $record) {
                                if (! $record instanceof Setting || ! ContentTranslations::isTranslatableSetting($record) || filled($record->value_en)) {
                                    $skippedCount++;

                                    continue;
                                }

                                try {
                                    $translated = $translator->translateText(
                                        trim((string) $record->value),
                                        'vi',
                                        'en',
                                        $record->type === 'editor',
                                        'Website Setting ('.$record->key.')',
                                    );

                                    if (blank($translated)) {
                                        $skippedCount++;

                                        continue;
                                    }

                                    $record->value_en = $translated;
                                    $record->save();
                                    $translatedCount++;
                                } catch (Throwable $e) {
                                    $failedCount++;
                                    $lastError = $e->getMessage();
                                }
                            }

                            $notification = Notification::make()
                                ->title("Đã dịch {$translatedCount} cấu hình sang tiếng Anh")
                                ->body("Bỏ qua: {$skippedCount}. Lỗi: {$failedCount}.".($lastError ? " Chi tiết lỗi: {$lastError}" : ''));

                            if ($failedCount > 0 && $translatedCount === 0) {
                                $notification->danger()->send();
                            } elseif ($failedCount > 0) {
                                $notification->warning()->send();
                            } else {
                                $notification->success()->send();
                            }
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
