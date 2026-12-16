<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Support\ContentTranslations;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ContentPerformanceWidget extends TableWidget
{
    protected static ?int $sort = 9;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top 5 Bài viết xem nhiều nhất')
            ->headerActions([
                Action::make('viewAllPosts')
                    ->label('Xem tất cả')
                    ->url(PostResource::getUrl('index'))
                    ->color('gray')
                    ->size('sm'),
            ])
            ->records(fn () => $this->getTopPosts())
            ->paginated(false)
            ->stackedOnMobile()
            ->recordUrl(fn (array $record) => $record['url'])
            ->emptyStateHeading('Chưa có bài viết nào')
            ->columns([
                TextColumn::make('title')->label('Bài viết')->wrap()
                    ->description(fn (array $record) => $record['category']),
                TextColumn::make('views')->label('Lượt xem')
                    ->formatStateUsing(fn ($state) => number_format($state).' xem'),
                IconColumn::make('en_done')->label('Đủ EN')->boolean(),
            ]);
    }

    /**
     * @return list<array{title: string, category: string, views: int, en_done: bool, url: string}>
     */
    public function getTopPosts(): array
    {
        return Post::query()
            ->with('category')
            ->orderByDesc('views_count')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Post $post): array {
                $progress = ContentTranslations::translationProgress($post, 'Post');

                return [
                    'title' => (string) $post->title,
                    'category' => (string) ($post->category?->name ?? 'Chưa phân loại'),
                    'views' => (int) ($post->views_count ?? 0),
                    'en_done' => $progress['total'] > 0 && $progress['translated'] >= $progress['total'],
                    'url' => PostResource::getUrl('edit', ['record' => $post]),
                ];
            })
            ->all();
    }
}
