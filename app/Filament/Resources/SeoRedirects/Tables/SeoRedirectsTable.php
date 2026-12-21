<?php

namespace App\Filament\Resources\SeoRedirects\Tables;

use App\Support\AdminQuickActions;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class SeoRedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('old_url')
                    ->label('Đường dẫn cũ')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('new_url')
                    ->label('Đường dẫn mới')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('status_code')
                    ->label('Mã HTTP')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        301 => 'success',
                        302 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Kích hoạt')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Mã HTTP')
                    ->options([
                        301 => '301 (Chuyển vĩnh viễn)',
                        302 => '302 (Chuyển tạm thời)',
                    ]),
                TernaryFilter::make('is_active')->label('Trạng thái kích hoạt'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_activate',
                        attribute: 'is_active',
                        value: true,
                        label: 'Kích hoạt hàng loạt',
                        notificationVerb: 'kích hoạt chuyển hướng',
                        icon: Heroicon::OutlinedCheckCircle,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Tạm tắt hàng loạt',
                        notificationVerb: 'tạm tắt chuyển hướng',
                        icon: Heroicon::OutlinedPauseCircle,
                        color: 'warning',
                    ),
                    BulkAction::make('bulk_set_301')
                        ->label('Chuyển sang mã 301 hàng loạt')
                        ->icon(Heroicon::OutlinedArrowRightCircle)
                        ->color('info')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update(['status_code' => 301]);
                                $count++;
                            }
                            Notification::make()->title("Đã chuyển {$count} mục sang mã 301")->success()->send();
                        }),
                    BulkAction::make('bulk_set_302')
                        ->label('Chuyển sang mã 302 hàng loạt')
                        ->icon(Heroicon::OutlinedArrowRightCircle)
                        ->color('gray')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update(['status_code' => 302]);
                                $count++;
                            }
                            Notification::make()->title("Đã chuyển {$count} mục sang mã 302")->success()->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
