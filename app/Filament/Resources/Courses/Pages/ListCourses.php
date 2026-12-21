<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Models\Course;
use App\Services\CourseQrSpreadsheetExporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCourses extends ListRecords
{
    protected static string $resource = CourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSharedQr')
                ->label('Tải QR chung')
                ->icon('heroicon-o-qr-code')
                ->color('gray')
                ->url(fn (): string => route('course-registration.selection-qr', [
                    'format' => 'png',
                    'download' => 1,
                ]))
                ->openUrlInNewTab(),
            Action::make('exportCourseQr')
                ->label('Xuất QR khóa học')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn () => app(CourseQrSpreadsheetExporter::class)->download()),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => Course::query()->count()),
            'active' => Tab::make('Đang hiển thị')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge(fn (): ?int => ($c = Course::query()->where('is_active', true)->count()) > 0 ? $c : null)
                ->badgeColor('success'),
            'hidden' => Tab::make('Đang ẩn')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge(fn (): ?int => ($c = Course::query()->where('is_active', false)->count()) > 0 ? $c : null)
                ->badgeColor('gray'),
        ];
    }
}
