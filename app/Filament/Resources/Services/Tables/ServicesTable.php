<?php

namespace App\Filament\Resources\Services\Tables;

use App\Filament\Resources\Services\ServiceResource;
use App\Models\Service;
use App\Models\ServiceCategory;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Tên dịch vụ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->placeholder('Chưa phân loại')
                    ->searchable()
                    ->sortable(),
                ToggleColumn::make('is_featured')
                    ->label('Nổi bật')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
                ContentTranslations::statusColumn('Service'),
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
                SelectFilter::make('service_category_id')
                    ->label('Danh mục')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')->label('Hiển thị'),
                TernaryFilter::make('is_featured')->label('Nổi bật'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AdminQuickActions::openPublicUrlAction(
                        fn (Model $record): ?string => $record instanceof Service && $record->is_active && filled($record->slug)
                            ? route('slug.show', ['slug' => $record->slug])
                            : null,
                    ),
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'name',
                        slugAttribute: 'slug',
                        overrides: ['is_active' => false, 'is_featured' => false],
                        editUrlResolver: fn (Model $replica): string => ServiceResource::getUrl('edit', ['record' => $replica]),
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
                        notificationVerb: 'bật hiển thị dịch vụ',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn hàng loạt',
                        notificationVerb: 'ẩn dịch vụ',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_feature',
                        attribute: 'is_featured',
                        value: true,
                        label: 'Đánh dấu nổi bật hàng loạt',
                        notificationVerb: 'đánh dấu nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'primary',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_unfeature',
                        attribute: 'is_featured',
                        value: false,
                        label: 'Bỏ nổi bật hàng loạt',
                        notificationVerb: 'bỏ nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'gray',
                    ),
                    AdminQuickActions::bulkAssignSelect(
                        name: 'bulk_change_category',
                        attribute: 'service_category_id',
                        label: 'Chuyển danh mục hàng loạt',
                        fieldLabel: 'Danh mục dịch vụ',
                        options: fn (): array => ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
                        notificationTitle: 'Đã chuyển danh mục dịch vụ',
                        nullable: true,
                    ),
                    ContentTranslations::bulkTranslateAction('Service'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
