<?php

namespace App\Filament\Widgets;

use App\Models\WebsiteCtaClick;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class CtaClicksBreakdownWidget extends Widget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.cta-clicks-breakdown-widget';

    public string $period = 'today';

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['today', 'week', 'month', 'all'], true)) {
            $this->period = $period;
        }
    }

    /**
     * @return array{
     *     total_clicks: int,
     *     by_type: list<array{type: string, label: string, count: int, percent: int}>,
     *     top_sources: list<array{path: string, count: int}>,
     *     recent: list<array{label: string, type_label: string, source_path: string, device: string, time: string}>
     * }
     */
    public function getCtaStats(): array
    {
        $baseQuery = $this->applyPeriodFilter(WebsiteCtaClick::query());
        $totalClicks = (clone $baseQuery)->count();

        $countsByType = (clone $baseQuery)
            ->selectRaw('cta_type, COUNT(*) as total')
            ->groupBy('cta_type')
            ->pluck('total', 'cta_type')
            ->all();

        $byType = [];
        foreach (WebsiteCtaClick::TYPES as $type => $label) {
            $count = (int) ($countsByType[$type] ?? 0);
            $byType[] = [
                'type' => $type,
                'label' => $label,
                'count' => $count,
                'percent' => $totalClicks > 0 ? (int) round(($count / $totalClicks) * 100) : 0,
            ];
        }

        usort($byType, fn (array $a, array $b) => $b['count'] <=> $a['count']);

        $topSources = (clone $baseQuery)
            ->selectRaw('source_path, COUNT(*) as total')
            ->groupBy('source_path')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row): array => [
                'path' => (string) $row->source_path,
                'count' => (int) $row->total,
            ])
            ->all();

        $recent = (clone $baseQuery)
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn (WebsiteCtaClick $click): array => [
                'label' => $click->cta_label,
                'type_label' => WebsiteCtaClick::labelForType($click->cta_type),
                'source_path' => $click->source_path,
                'device' => $click->device_type,
                'time' => $click->created_at?->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m') ?? '',
            ])
            ->all();

        return [
            'total_clicks' => $totalClicks,
            'by_type' => $byType,
            'top_sources' => $topSources,
            'recent' => $recent,
        ];
    }

    private function applyPeriodFilter(Builder $query): Builder
    {
        $today = now('Asia/Ho_Chi_Minh');

        return match ($this->period) {
            'today' => $query->where('clicked_date', $today->toDateString()),
            'week' => $query->where('clicked_date', '>=', $today->copy()->subDays(6)->toDateString()),
            'month' => $query->where('clicked_date', '>=', $today->copy()->subDays(29)->toDateString()),
            default => $query,
        };
    }
}
