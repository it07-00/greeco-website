<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use App\Support\ContentTranslations;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Bài viết')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Post $record) => $record->category?->name ?? 'Chưa phân loại')
                    ->icon(fn (Post $record) => $record->is_featured ? 'heroicon-s-star' : null)
                    ->iconColor('warning')
                    ->searchable(['title', 'slug'])
                    ->sortable(),
                TextColumn::make('is_published')
                    ->label('Trạng thái')
                    ->badge()
                    ->state(fn (Post $record) => ! $record->is_published ? 'Bản nháp' : ($record->published_at?->isFuture() ? 'Hẹn giờ' : 'Đã đăng'))
                    ->color(fn (string $state) => match ($state) {
                        'Đã đăng' => 'success',
                        'Hẹn giờ' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('Xuất bản')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->visibleFrom('md')
                    ->sortable(),
                TextColumn::make('views_count')
                    ->label('Lượt xem')
                    ->numeric()
                    ->alignEnd()
                    ->visibleFrom('lg')
                    ->sortable(),
                ContentTranslations::statusColumn('Post')->label('Bản dịch EN')->visibleFrom('xl')->toggleable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slug')->label('Slug')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('id')->label('ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->label('Danh mục')->relationship('category', 'name')->searchable()->preload(),
                TernaryFilter::make('is_published')->label('Bật xuất bản'),
                TernaryFilter::make('is_featured')->label('Nổi bật'),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Chỉnh sửa'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ContentTranslations::bulkTranslateAction('Post'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
