<?php

namespace App\Filament\Resources\QaQuestions\Pages;

use App\Filament\Resources\QaQuestions\QaQuestionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListQaQuestions extends ListRecords
{
    protected static string $resource = QaQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('share_kcn_link')
                ->label('Tạo link gửi KCN')
                ->icon(Heroicon::OutlinedLink)
                ->color('info')
                ->modalHeading('Tạo đường link Hỏi đáp gửi cho Khu công nghiệp')
                ->modalDescription('Nhập tên KCN (không bắt buộc) để tạo link điền sẵn tên KCN khi doanh nghiệp truy cập website GREECO.')
                ->form([
                    TextInput::make('kcn_name')
                        ->label('Tên Khu công nghiệp (tùy chọn)')
                        ->placeholder('VD: KCN VSIP 1, KCN Amata, KCN Cát Lái...'),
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
}
