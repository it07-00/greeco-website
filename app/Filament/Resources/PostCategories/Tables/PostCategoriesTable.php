<?php

namespace App\Filament\Resources\PostCategories\Tables;

use App\Support\ContentTranslations;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('Danh mục')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn ($record) => $record->slug)
                    ->searchable(['name', 'slug'])
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Hiển thị' : 'Đã ẩn')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('posts_count')
                    ->label('Số bài')
                    ->counts('posts')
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
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ContentTranslations::bulkTranslateAction('PostCategory'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
