<?php

namespace App\Filament\Resources\JobPostings\Pages;

use App\Filament\Resources\JobPostings\JobPostingResource;
use App\Models\JobPosting;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListJobPostings extends ListRecords
{
    protected static string $resource = JobPostingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Thêm tin tuyển dụng'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => JobPosting::query()->count()),
            'open' => Tab::make('Đang tuyển')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', 'open')
                    ->where(fn (Builder $q): Builder => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today())))
                ->badgeColor('success'),
            'closed' => Tab::make('Đã đóng / Hết hạn')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where(
                    fn (Builder $q): Builder => $q->where('status', 'closed')
                        ->orWhere(fn (Builder $sub): Builder => $sub->whereNotNull('deadline')->whereDate('deadline', '<', today()))
                ))
                ->badgeColor('gray'),
            'hidden' => Tab::make('Đang ẩn')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badgeColor('warning'),
        ];
    }
}
