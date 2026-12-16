<?php

namespace App\Filament\Widgets;

use App\Services\ActivityStatisticsService;
use App\Services\ActivityStatsExcelExport;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DetailedActivityBreakdownWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Thống kê chi tiết hoạt động theo Ngày / Tuần / Tháng / Năm')
            ->description(fn () => 'Cập nhật lúc '.$this->getDateSummary())
            ->headerActions([
                Action::make('exportExcel')->label('Xuất Excel (.xlsx)')
                    ->icon('heroicon-o-arrow-down-tray')->action(fn () => $this->exportExcel()),
            ])
            ->records(fn () => $this->getRows())
            ->paginated(false)->stackedOnMobile()
            ->recordUrl(fn (array $record) => $record['url'])
            ->columns([
                TextColumn::make('label')->label('Hạng mục')->wrap()
                    ->description(fn (array $record) => $record['group']),
                TextColumn::make('today')->label('Hôm nay')->numeric(),
                TextColumn::make('week')->label('Tuần này')->numeric(),
                TextColumn::make('month')->label('Tháng này')->numeric(),
                TextColumn::make('year')->label('Năm nay')->numeric(),
                TextColumn::make('total')->label('Tổng cộng')->numeric(),
                TextColumn::make('highlight_label')->label('Chi tiết')->badge()
                    ->color(fn (array $record) => $record['highlight_tone']),
            ]);
    }

    /**
     * @return list<array{
     *     label: string,
     *     group: string,
     *     url: string,
     *     today: int,
     *     week: int,
     *     month: int,
     *     year: int,
     *     total: int,
     *     highlight_label: string,
     *     highlight_tone: string
     * }>
     */
    public function getRows(): array
    {
        return app(ActivityStatisticsService::class)->getSummaryRows();
    }

    public function exportExcel(): StreamedResponse
    {
        return app(ActivityStatsExcelExport::class)->download();
    }

    public function getDateSummary(): string
    {
        return Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
    }
}
