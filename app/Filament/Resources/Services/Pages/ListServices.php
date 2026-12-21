<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use App\Models\Service;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => Service::query()->count()),
            'active' => Tab::make('Đang hiển thị')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badgeColor('success'),
            'featured' => Tab::make('Nổi bật')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_featured', true))
                ->badgeColor('info'),
            'hidden' => Tab::make('Đang ẩn')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badgeColor('gray'),
        ];
    }
}
