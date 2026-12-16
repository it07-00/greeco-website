<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\Action;

class Dashboard extends \Filament\Pages\Dashboard
{
    public function getSubheading(): string
    {
        return 'Xin chào, '.auth()->user()->name.' · '.now('Asia/Ho_Chi_Minh')->format('d/m/Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('website')->label('Xem website')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(route('home'))->openUrlInNewTab()->color('gray'),
            Action::make('course')->label('Thêm khóa học')->icon('heroicon-o-academic-cap')
                ->visible(fn () => CourseResource::canCreate())->url(CourseResource::getUrl('create'))->color('gray'),
            Action::make('post')->label('Viết bài')->icon('heroicon-o-pencil-square')
                ->visible(fn () => PostResource::canCreate())->url(PostResource::getUrl('create')),
        ];
    }
}
