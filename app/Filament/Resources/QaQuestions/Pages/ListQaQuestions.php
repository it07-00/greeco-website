<?php

namespace App\Filament\Resources\QaQuestions\Pages;

use App\Filament\Resources\QaQuestions\QaQuestionResource;
use App\Models\QaQuestion;
use App\Services\ActivityStatsExcelExport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListQaQuestions extends ListRecords
{
    protected static string $resource = QaQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Xuất Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->get();

                    return app(ActivityStatsExcelExport::class)->downloadQaQuestions($records);
                }),
            Action::make('share_kcn_link')
                ->label('Tạo link gửi KCN')
                ->icon(Heroicon::OutlinedLink)
                ->color('info')
                ->modalHeading('Tạo đường link Hỏi đáp gửi cho Khu công nghiệp')
                ->modalDescription('Nhập tên KCN (không bắt buộc) để tạo link điền sẵn tên KCN khi doanh nghiệp truy cập website GREECO.')
                ->form([
                    TextInput::make('kcn_name')
                        ->label('Tên Khu công nghiệp (tùy chọn)')
                        ->placeholder('Nhập tên Khu công nghiệp / Cụm công nghiệp...'),
                ])
                ->modalSubmitActionLabel('Tạo link')
                ->action(function (array $data): void {
                    $kcn = trim((string) ($data['kcn_name'] ?? ''));
                    $url = route('qa.index', array_filter(['kcn' => $kcn !== '' ? $kcn : null]));

                    Notification::make()
                        ->title('Đường link gửi KCN đã sẵn sàng')
                        ->body($url)
                        ->success()
                        ->persistent()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => QaQuestion::query()->count()),
            'pending' => Tab::make('Chờ trả lời')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'pending'))
                ->badge(fn (): ?int => ($c = QaQuestion::query()->where('status', 'pending')->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
            'answered' => Tab::make('Đã trả lời')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'answered'))
                ->badge(fn (): ?int => ($c = QaQuestion::query()->where('status', 'answered')->count()) > 0 ? $c : null)
                ->badgeColor('success'),
            'public' => Tab::make('Đang công khai')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->published())
                ->badgeColor('info'),
            'archived' => Tab::make('Lưu trữ')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'archived'))
                ->badgeColor('gray'),
        ];
    }
}
