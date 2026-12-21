<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use App\Services\ActivityStatsExcelExport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mark_all_read')
                ->label('Đánh dấu tất cả đã đọc')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('gray')
                ->visible(fn (): bool => Contact::query()->where('is_read', false)->exists())
                ->requiresConfirmation()
                ->action(function (): void {
                    $updated = Contact::query()->where('is_read', false)->update(['is_read' => true]);

                    Notification::make()
                        ->title("Đã đánh dấu đã đọc {$updated} liên hệ")
                        ->success()
                        ->send();
                }),
            Action::make('export_excel')
                ->label('Xuất Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->get();

                    return app(ActivityStatsExcelExport::class)->downloadContacts($records);
                }),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => Contact::query()->count()),
            'unread' => Tab::make('Chưa đọc')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_read', false))
                ->badge(fn (): ?int => ($c = Contact::query()->where('is_read', false)->count()) > 0 ? $c : null)
                ->badgeColor('warning'),
            'read' => Tab::make('Đã đọc')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_read', true))
                ->badge(fn (): ?int => ($c = Contact::query()->where('is_read', true)->count()) > 0 ? $c : null)
                ->badgeColor('gray'),
        ];
    }
}
