<?php

namespace App\Filament\Widgets;

use Filament\Actions\Action;

trait HasAnalyticsPeriod
{
    private const PERIODS = [
        'today' => 'Hôm nay',
        'week' => '7 ngày',
        'month' => '30 ngày',
        'all' => 'Tất cả',
    ];

    public string $period = 'today';

    public function setPeriod(string $period): void
    {
        if (isset(self::PERIODS[$period])) {
            $this->period = $period;
            unset($this->analytics);
        }
    }

    protected function periodActions(): array
    {
        $actions = [];
        foreach (self::PERIODS as $key => $label) {
            $actions[] = Action::make($key)->label($label)
                ->color(fn () => $this->period === $key ? 'primary' : 'gray')
                ->action(fn () => $this->setPeriod($key));
        }

        return $actions;
    }
}
