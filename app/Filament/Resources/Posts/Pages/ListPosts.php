<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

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
                ->badge(fn (): int => Post::query()->count()),
            'published' => Tab::make('Đã đăng')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->published())
                ->badge(fn (): ?int => ($c = Post::query()->published()->count()) > 0 ? $c : null)
                ->badgeColor('success'),
            'draft' => Tab::make('Bản nháp')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', false))
                ->badge(fn (): ?int => ($c = Post::query()->where('is_published', false)->count()) > 0 ? $c : null)
                ->badgeColor('gray'),
            'scheduled' => Tab::make('Hẹn giờ')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', true)->where('published_at', '>', now()))
                ->badge(fn (): ?int => ($c = Post::query()->where('is_published', true)->where('published_at', '>', now())->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
            'featured' => Tab::make('Nổi bật')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_featured', true))
                ->badge(fn (): ?int => ($c = Post::query()->where('is_featured', true)->count()) > 0 ? $c : null)
                ->badgeColor('info'),
        ];
    }
}
