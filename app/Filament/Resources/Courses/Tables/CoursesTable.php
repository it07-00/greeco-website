<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Support\ContentTranslations;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Khóa học')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->wrap()
                    ->sortable()
                    ->placeholder('Chưa phân loại'),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make('image')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Ảnh'),
                TextColumn::make('tag')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Nhãn')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Giá bán')
                    ->searchable(),
                TextColumn::make('original_price')
                    ->label('Giá gốc')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount')
                    ->label('Giảm giá')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('instructor_name')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Giảng viên')
                    ->searchable(),
                TextColumn::make('instructor_role')
                    ->label('Chức danh')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_indexable')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Google index')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Hiển thị')
                    ->boolean()
                    ->sortable(),
                ContentTranslations::statusColumn('Course'),
                TextColumn::make('sort_order')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Thứ tự')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Cập nhật lúc')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->relationship('category', 'name')->label('Danh mục')->searchable()->preload(),
                TernaryFilter::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ContentTranslations::bulkTranslateAction('Course'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
