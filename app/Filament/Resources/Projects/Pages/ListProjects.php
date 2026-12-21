<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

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
                ->badge(fn (): int => Project::query()->count()),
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
