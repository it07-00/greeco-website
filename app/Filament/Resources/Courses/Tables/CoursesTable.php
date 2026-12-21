<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Services\CourseQrSpreadsheetExporter;
use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category')->withCount('registrations'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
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
                TextColumn::make('registrations_count')
                    ->label('Đăng ký')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray')
                    ->sortable()
                    ->url(fn (Course $record): string => CourseRegistrationResource::getUrl('index', [
                        'filters' => [
                            'course_id' => ['value' => $record->id],
                        ],
                    ])),
                ToggleColumn::make('is_indexable')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Google index')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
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
                TernaryFilter::make('is_indexable')->label('Google Index'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AdminQuickActions::openPublicUrlAction(
                        fn (Model $record): ?string => $record instanceof Course && $record->is_active && filled($record->slug)
                            ? route('slug.show', ['slug' => $record->slug])
                            : null,
                        label: 'Xem trang khóa học',
                    ),
                    Action::make('download_course_qr')
                        ->label('Tải mã QR đăng ký')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->color('info')
                        ->visible(fn (Course $record): bool => filled($record->slug))
                        ->url(fn (Course $record): string => route('course-registration.qr', [
                            'course' => $record->slug,
                            'format' => 'png',
                            'download' => 1,
                        ]))
                        ->openUrlInNewTab(),
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'title',
                        slugAttribute: 'slug',
                        overrides: ['is_active' => false],
                        editUrlResolver: fn (Model $replica): string => CourseResource::getUrl('edit', ['record' => $replica]),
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
                        label: 'Hiển thị khóa học hàng loạt',
                        notificationVerb: 'bật hiển thị khóa học',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn khóa học hàng loạt',
                        notificationVerb: 'ẩn khóa học',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    AdminQuickActions::bulkAssignSelect(
                        name: 'bulk_change_category',
                        attribute: 'course_category_id',
                        label: 'Chuyển danh mục hàng loạt',
                        fieldLabel: 'Danh mục khóa học',
                        options: fn (): array => CourseCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
                        notificationTitle: 'Đã chuyển danh mục khóa học',
                        nullable: true,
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
                    BulkAction::make('bulk_export_qr')
                        ->label('Xuất Excel QR các khóa đã chọn')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->color('info')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (EloquentCollection $records) => app(CourseQrSpreadsheetExporter::class)->download($records)),
                    ContentTranslations::bulkTranslateAction('Course'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
