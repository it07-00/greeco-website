<?php

namespace App\Filament\Widgets;

use App\Models\WebsiteCtaClick;
use App\Models\WebsitePageView;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class WebsiteTrafficChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Biểu đồ Lượt xem Website, Khách truy cập & Nhấn nút CTA';

    protected ?string $description = 'Thống kê lưu lượng truy cập hằng ngày trên toàn bộ website GREECO và hiệu quả tương tác nút Call-to-Action.';

    protected ?string $maxHeight = '320px';

    public ?string $filter = 'week';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            'week' => '7 ngày gần nhất',
            'month' => '30 ngày gần nhất',
            'year' => '12 tháng năm nay',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        return match ($this->filter ?: 'week') {
            'month' => $this->getDailyTraffic(30),
            'year' => $this->getMonthlyTrafficForYear(),
            default => $this->getDailyTraffic(7),
        };
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    private function getDailyTraffic(int $days): array
    {
        $now = now('Asia/Ho_Chi_Minh');
        $startDate = $now->copy()->subDays($days - 1)->toDateString();
        $endDate = $now->toDateString();

        $labels = [];
        $views = [];
        $visitors = [];
        $ctaClicks = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $key = $day->toDateString();
            $labels[] = $day->format('d/m');
            $views[$key] = 0;
            $visitors[$key] = 0;
            $ctaClicks[$key] = 0;
        }

        $viewRows = WebsitePageView::query()
            ->selectRaw('visited_date, COUNT(*) as total_views, COUNT(DISTINCT visitor_hash) as unique_visitors')
            ->whereBetween('visited_date', [$startDate, $endDate])
            ->groupBy('visited_date')
            ->get();

        foreach ($viewRows as $row) {
            $key = CarbonImmutable::parse($row->visited_date)->toDateString();
            if (array_key_exists($key, $views)) {
                $views[$key] = (int) $row->total_views;
                $visitors[$key] = (int) $row->unique_visitors;
            }
        }

        $ctaRows = WebsiteCtaClick::query()
            ->selectRaw('clicked_date, COUNT(*) as total_clicks')
            ->whereBetween('clicked_date', [$startDate, $endDate])
            ->groupBy('clicked_date')
            ->get();

        foreach ($ctaRows as $row) {
            $key = CarbonImmutable::parse($row->clicked_date)->toDateString();
            if (array_key_exists($key, $ctaClicks)) {
                $ctaClicks[$key] = (int) $row->total_clicks;
            }
        }

        return $this->formatDatasets($labels, array_values($views), array_values($visitors), array_values($ctaClicks));
    }

    /**
     * @return array<string, mixed>
     */
    private function getMonthlyTrafficForYear(): array
    {
        $now = now('Asia/Ho_Chi_Minh');
        $startDate = $now->copy()->startOfYear()->toDateString();
        $endDate = $now->copy()->endOfYear()->toDateString();

        $labels = [];
        $views = [];
        $visitors = [];
        $ctaClicks = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = 'Tháng '.$m;
            $views[$m] = 0;
            $visitors[$m] = 0;
            $ctaClicks[$m] = 0;
        }

        $viewRows = WebsitePageView::query()
            ->whereBetween('visited_date', [$startDate, $endDate])
            ->get(['visited_date', 'visitor_hash']);

        $monthlyUnique = [];
        foreach ($viewRows as $row) {
            $month = (int) CarbonImmutable::parse($row->visited_date)->format('n');
            $views[$month]++;
            $monthlyUnique[$month][$row->visitor_hash] = true;
        }

        foreach ($monthlyUnique as $month => $hashes) {
            $visitors[$month] = count($hashes);
        }

        $ctaRows = WebsiteCtaClick::query()
            ->whereBetween('clicked_date', [$startDate, $endDate])
            ->pluck('clicked_date');

        foreach ($ctaRows as $date) {
            $month = (int) CarbonImmutable::parse($date)->format('n');
            if (array_key_exists($month, $ctaClicks)) {
                $ctaClicks[$month]++;
            }
        }

        return $this->formatDatasets($labels, array_values($views), array_values($visitors), array_values($ctaClicks));
    }

    /**
     * @param  list<string>  $labels
     * @param  list<int>  $views
     * @param  list<int>  $visitors
     * @param  list<int>  $ctaClicks
     * @return array<string, mixed>
     */
    private function formatDatasets(array $labels, array $views, array $visitors, array $ctaClicks): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Lượt xem trang (Views)',
                    'data' => $views,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Khách truy cập duy nhất',
                    'data' => $visitors,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.10)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Lượt nhấn nút CTA',
                    'data' => $ctaClicks,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
