<?php

namespace App\Filament\Widgets;

use App\Models\WebsitePageView;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;

class TopViewedPagesWidget extends TableWidget
{
    use HasAnalyticsPeriod;

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top trang nhiều lượt xem nhất')
            ->description(function (): string {
                $stats = $this->analytics;

                return number_format($stats['total_views']).' lượt xem · '.number_format($stats['unique_visitors'])." khách duy nhất · Máy tính {$stats['desktop_percent']}% · Di động {$stats['mobile_percent']}% · Tiếng Anh {$stats['en_views']} lượt";
            })
            ->headerActions($this->periodActions())
            ->records(fn () => $this->analytics['pages'])
            ->paginated(false)->stackedOnMobile()
            ->emptyStateHeading('Chưa có lượt xem trong khoảng thời gian này')
            ->columns([
                TextColumn::make('rank')->label('#')->rowIndex(),
                TextColumn::make('title')->label('Trang')->wrap()
                    ->description(fn (array $record) => $record['path'])
                    ->url(fn (array $record) => $record['url'])->openUrlInNewTab(),
                TextColumn::make('views')->label('Lượt xem')->numeric(),
                TextColumn::make('visitors')->label('Khách duy nhất')->numeric(),
                TextColumn::make('en_views')->label('Bản EN')->numeric(),
                TextColumn::make('percent')->label('Tỷ trọng')->suffix('%')->badge(),
            ]);
    }

    /**
     * @return array{
     *     total_views: int,
     *     unique_visitors: int,
     *     mobile_percent: int,
     *     desktop_percent: int,
     *     en_views: int,
     *     pages: list<array{path: string, title: string, views: int, visitors: int, percent: int, en_views: int, url: string}>
     * }
     */
    #[Computed]
    public function analytics(): array
    {
        $baseQuery = $this->applyPeriodFilter(WebsitePageView::query());

        $totalViews = (clone $baseQuery)->count();
        $uniqueVisitors = (clone $baseQuery)->distinct('visitor_hash')->count('visitor_hash');
        $mobileCount = (clone $baseQuery)->whereIn('device_type', ['mobile', 'tablet'])->count();
        $enViews = (clone $baseQuery)->where('locale', 'en')->count();

        $mobilePercent = $totalViews > 0 ? (int) round(($mobileCount / $totalViews) * 100) : 0;
        $desktopPercent = $totalViews > 0 ? max(0, 100 - $mobilePercent) : 0;

        $rows = (clone $baseQuery)
            ->selectRaw('path, MAX(page_title) as page_title, COUNT(*) as total_views, COUNT(DISTINCT visitor_hash) as unique_visitors, SUM(CASE WHEN locale = ? THEN 1 ELSE 0 END) as en_views', ['en'])
            ->groupBy('path')
            ->orderByDesc('total_views')
            ->limit(10)
            ->get();

        $pages = $rows->map(function ($row) use ($totalViews): array {
            $views = (int) $row->total_views;
            $path = (string) $row->path;

            return [
                'path' => $path,
                'title' => filled($row->page_title) ? (string) $row->page_title : ($path === '/' ? 'Trang chủ' : $path),
                'views' => $views,
                'visitors' => (int) $row->unique_visitors,
                'percent' => $totalViews > 0 ? (int) round(($views / $totalViews) * 100) : 0,
                'en_views' => (int) $row->en_views,
                'url' => url($path),
            ];
        })->all();

        return [
            'total_views' => $totalViews,
            'unique_visitors' => $uniqueVisitors,
            'mobile_percent' => $mobilePercent,
            'desktop_percent' => $desktopPercent,
            'en_views' => $enViews,
            'pages' => $pages,
        ];
    }

    private function applyPeriodFilter(Builder $query): Builder
    {
        $today = now('Asia/Ho_Chi_Minh');

        return match ($this->period) {
            'today' => $query->where('visited_date', $today->toDateString()),
            'week' => $query->where('visited_date', '>=', $today->copy()->subDays(6)->toDateString()),
            'month' => $query->where('visited_date', '>=', $today->copy()->subDays(29)->toDateString()),
            default => $query,
        };
    }
}
