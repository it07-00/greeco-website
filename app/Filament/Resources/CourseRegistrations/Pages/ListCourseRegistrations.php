<?php

namespace App\Filament\Resources\CourseRegistrations\Pages;

use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\CourseRegistration;
use App\Services\ActivityStatsExcelExport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCourseRegistrations extends ListRecords
{
    protected static string $resource = CourseRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm_all_new')
                ->label('Xác nhận tất cả đơn mới')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('primary')
                ->visible(fn (): bool => CourseRegistration::query()->where('status', 'new')->exists())
                ->requiresConfirmation()
                ->modalHeading('Xác nhận toàn bộ đăng ký mới?')
                ->modalDescription(fn (): string => 'Hệ thống sẽ chuyển tất cả '.CourseRegistration::query()->where('status', 'new')->count().' đơn đang ở trạng thái "Mới đăng ký" sang "Đã xác nhận" và đánh dấu đã xem.')
                ->modalSubmitActionLabel('Xác nhận tất cả')
                ->action(function (): void {
                    $updated = CourseRegistration::query()
                        ->where('status', 'new')
                        ->update([
                            'status' => 'confirmed',
                            'is_read' => true,
                        ]);

                    Notification::make()
                        ->title("Đã xác nhận {$updated} đăng ký mới")
                        ->success()
                        ->send();
                }),
            Action::make('mark_all_read')
                ->label('Đánh dấu tất cả đã xem')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->visible(fn (): bool => CourseRegistration::query()->where('is_read', false)->exists())
                ->requiresConfirmation()
                ->action(function (): void {
                    $updated = CourseRegistration::query()
                        ->where('is_read', false)
                        ->update(['is_read' => true]);

                    Notification::make()
                        ->title("Đã đánh dấu đã xem {$updated} đăng ký")
                        ->success()
                        ->send();
                }),
            Action::make('export_excel')
                ->label('Xuất Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()
                        ->with(['course:id,title', 'attendees'])
                        ->get();

                    return app(ActivityStatsExcelExport::class)->downloadCourseRegistrations($records);
                }),
            CreateAction::make()->label('Tạo đăng ký mới'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => CourseRegistration::query()->count()),
            'new' => Tab::make('Mới đăng ký')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'new'))
                ->badge(fn (): ?int => ($c = CourseRegistration::query()->where('status', 'new')->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
            'contacted' => Tab::make('Đã liên hệ')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'contacted'))
                ->badge(fn (): ?int => ($c = CourseRegistration::query()->where('status', 'contacted')->count()) > 0 ? $c : null)
                ->badgeColor('info'),
            'confirmed' => Tab::make('Đã xác nhận')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'confirmed'))
                ->badge(fn (): ?int => ($c = CourseRegistration::query()->where('status', 'confirmed')->count()) > 0 ? $c : null)
                ->badgeColor('success'),
            'cancelled' => Tab::make('Đã hủy')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'cancelled'))
                ->badge(fn (): ?int => ($c = CourseRegistration::query()->where('status', 'cancelled')->count()) > 0 ? $c : null)
                ->badgeColor('danger'),
            'unread' => Tab::make('Chưa xem')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_read', false))
                ->badge(fn (): ?int => ($c = CourseRegistration::query()->where('is_read', false)->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
        ];
    }
}
