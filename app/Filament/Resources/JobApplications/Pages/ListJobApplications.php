<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Models\JobApplication;
use App\Services\ActivityStatsExcelExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Xuất Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()
                        ->with('jobPosting:id,title,department')
                        ->get();

                    return app(ActivityStatsExcelExport::class)->downloadJobApplications($records);
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => JobApplication::query()->count()),
            'new' => Tab::make('Hồ sơ mới')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'new'))
                ->badge(fn (): ?int => ($c = JobApplication::query()->where('status', 'new')->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
            'reviewing' => Tab::make('Đang xem xét')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'reviewing'))
                ->badge(fn (): ?int => ($c = JobApplication::query()->where('status', 'reviewing')->count()) > 0 ? $c : null)
                ->badgeColor('primary'),
            'interviewed' => Tab::make('Đã phỏng vấn')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'interviewed'))
                ->badge(fn (): ?int => ($c = JobApplication::query()->where('status', 'interviewed')->count()) > 0 ? $c : null)
                ->badgeColor('info'),
            'hired' => Tab::make('Đã tuyển')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'hired'))
                ->badge(fn (): ?int => ($c = JobApplication::query()->where('status', 'hired')->count()) > 0 ? $c : null)
                ->badgeColor('success'),
            'rejected' => Tab::make('Chưa phù hợp')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'rejected'))
                ->badge(fn (): ?int => ($c = JobApplication::query()->where('status', 'rejected')->count()) > 0 ? $c : null)
                ->badgeColor('danger'),
        ];
    }
}
