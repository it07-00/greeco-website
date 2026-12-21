<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PagesTable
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
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
                ToggleColumn::make('is_indexable')
                    ->label('Google Index')
                    ->sortable(),
                ContentTranslations::statusColumn('Page'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Hiển thị'),
                TernaryFilter::make('is_indexable')->label('Google Index'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AdminQuickActions::openPublicUrlAction(
                        fn (Model $record): ?string => $record instanceof Page && $record->is_active && filled($record->slug)
                            ? ($record->slug === 'gioi-thieu' ? route('about') : route('slug.show', ['slug' => $record->slug]))
                            : null,
                    ),
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'title',
                        slugAttribute: 'slug',
                        overrides: ['is_active' => false],
                        editUrlResolver: fn (Model $replica): string => PageResource::getUrl('edit', ['record' => $replica]),
                    ),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_activate',
                        attribute: 'is_active',
                        value: true,
                        label: 'Hiển thị hàng loạt',
                        notificationVerb: 'bật hiển thị trang',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn hàng loạt',
                        notificationVerb: 'ẩn trang',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_indexable_on',
                        attribute: 'is_indexable',
                        value: true,
                        label: 'Bật Google Index hàng loạt',
                        notificationVerb: 'bật Google Index',
                        icon: Heroicon::OutlinedGlobeAlt,
                        color: 'info',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_indexable_off',
                        attribute: 'is_indexable',
                        value: false,
                        label: 'Tắt Google Index hàng loạt',
                        notificationVerb: 'tắt Google Index',
                        icon: Heroicon::OutlinedNoSymbol,
                        color: 'gray',
                    ),
                    ContentTranslations::bulkTranslateAction('Page'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
