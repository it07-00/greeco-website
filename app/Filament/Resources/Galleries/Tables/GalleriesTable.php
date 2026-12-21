<?php

namespace App\Filament\Resources\Galleries\Tables;

use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GalleriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                ImageColumn::make('image')
                    ->label('Hình ảnh')
                    ->disk('public'),
                TextColumn::make('title')
                    ->label('Tiêu đề / Thẻ alt')
                    ->searchable()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
                ContentTranslations::statusColumn('Gallery'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự hiển thị')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Hiển thị'),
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
                        label: 'Hiển thị hàng loạt',
                        notificationVerb: 'bật hiển thị ảnh',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn hàng loạt',
                        notificationVerb: 'ẩn ảnh',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    ContentTranslations::bulkTranslateAction('Gallery'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
