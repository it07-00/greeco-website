<?php

namespace App\Filament\Resources\PostCategories\Tables;

use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('Danh mục')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn ($record) => $record->slug)
                    ->searchable(['name', 'slug'])
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
                TextColumn::make('posts_count')
                    ->label('Số bài')
                    ->counts('posts')
                    ->badge()
                    ->color('info')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->visibleFrom('md')
                    ->sortable(),
                ContentTranslations::statusColumn('PostCategory')->label('Bản dịch EN')->visibleFrom('lg')->toggleable(),
                TextColumn::make('id')->label('ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Chỉnh sửa'),
                DeleteAction::make()->iconButton()->tooltip('Xóa'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_activate',
                        attribute: 'is_active',
                        value: true,
                        label: 'Hiển thị hàng loạt',
                        notificationVerb: 'bật hiển thị danh mục',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn hàng loạt',
                        notificationVerb: 'ẩn danh mục',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    ContentTranslations::bulkTranslateAction('PostCategory'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
