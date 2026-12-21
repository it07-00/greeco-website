<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestContactsWidget extends TableWidget
{
    protected static ?int $sort = 8;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Liên hệ & Yêu cầu tư vấn gần đây')
            ->description('6 tin nhắn liên hệ mới nhất từ khách hàng.')
            ->query(
                Contact::query()
                    ->latest('created_at')
                    ->limit(6),
            )
            ->paginated(false)
            ->headerActions([
                Action::make('markAllRead')
                    ->label('Đánh dấu tất cả đã đọc')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->size('sm')
                    ->visible(fn (): bool => Contact::query()->where('is_read', false)->exists())
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $updated = Contact::query()->where('is_read', false)->update(['is_read' => true]);

                        Notification::make()
                            ->title("Đã đánh dấu đã đọc {$updated} liên hệ")
                            ->success()
                            ->send();
                    }),
                Action::make('viewAllContacts')
                    ->label('Xem tất cả')
                    ->url(ContactResource::getUrl('index'))
                    ->color('gray')
                    ->size('sm'),
            ])
            ->columns([
                TextColumn::make('name')
                    ->label('Khách hàng')
                    ->description(fn (Contact $record): string => $record->phone ?: ($record->email ?: '—'))
                    ->weight('semibold')
                    ->limit(26),
                TextColumn::make('subject')
                    ->label('Nội dung')
                    ->state(fn (Contact $record): string => $record->subject ?: (string) $record->message)
                    ->limit(36),
                TextColumn::make('is_read')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Đã đọc' : 'Chưa đọc')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'warning'),
                TextColumn::make('created_at')
                    ->label('Thời gian')
                    ->since()
                    ->color('gray'),
            ])
            ->recordActions([
                Action::make('quick_mark_read')
                    ->label('Đã đọc')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Đánh dấu đã đọc')
                    ->visible(fn (Contact $record): bool => ! $record->is_read)
                    ->action(function (Contact $record): void {
                        $record->update(['is_read' => true]);

                        Notification::make()
                            ->title('Đã đánh dấu đã đọc liên hệ từ '.$record->name)
                            ->success()
                            ->send();
                    }),
            ])
            ->recordUrl(fn (Contact $record): string => ContactResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Chưa có liên hệ nào')
            ->emptyStateDescription('Tin nhắn từ trang Liên hệ sẽ hiển thị tại đây.');
    }
}
