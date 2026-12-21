<?php

namespace App\Filament\Resources\Contacts\Tables;

use App\Models\Contact;
use App\Services\ActivityStatsExcelExport;
use App\Support\AdminQuickActions;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Đã sao chép email'),
                TextColumn::make('phone')
                    ->label('Số điện thoại')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã sao chép số điện thoại'),
                TextColumn::make('subject')
                    ->label('Tiêu đề & Nội dung')
                    ->placeholder('Không tiêu đề')
                    ->description(fn (Contact $record): string => Str::limit((string) $record->message, 65))
                    ->searchable(['subject', 'message'])
                    ->wrap(),
                ToggleColumn::make('is_read')
                    ->label('Đã đọc')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_read')
                    ->label('Trạng thái đọc')
                    ->trueLabel('Đã đọc')
                    ->falseLabel('Chưa đọc'),
            ])
            ->recordActions([
                Action::make('quick_view')
                    ->label('Xem nhanh')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->modalHeading(fn (Contact $record): string => 'Liên hệ từ '.$record->name)
                    ->fillForm(fn (): array => [
                        'is_read' => true,
                    ])
                    ->form([
                        Placeholder::make('contact_details')
                            ->label('Chi tiết liên hệ')
                            ->content(fn (Contact $record): HtmlString => new HtmlString(
                                '<div class="space-y-2 text-sm">'
                                .'<div><strong>Khách hàng:</strong> '.e($record->name).'</div>'
                                .'<div><strong>Điện thoại:</strong> '.e($record->phone ?: '—').' · <strong>Email:</strong> '.e($record->email ?: '—').'</div>'
                                .'<div><strong>Tiêu đề:</strong> '.e($record->subject ?: '—').'</div>'
                                .'<div class="pt-2"><strong>Nội dung tin nhắn:</strong><div class="mt-1 rounded-lg bg-gray-50 p-3 dark:bg-white/5">'.nl2br(e((string) $record->message)).'</div></div>'
                                .'</div>'
                            )),
                        Toggle::make('is_read')
                            ->label('Đánh dấu đã đọc')
                            ->default(true),
                    ])
                    ->modalSubmitActionLabel('Lưu trạng thái')
                    ->action(function (Contact $record, array $data): void {
                        $record->update(['is_read' => (bool) ($data['is_read'] ?? true)]);

                        Notification::make()
                            ->title('Đã cập nhật trạng thái liên hệ')
                            ->success()
                            ->send();
                    }),
                Action::make('mark_read')
                    ->label('Đã đọc')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Contact $record): bool => ! $record->is_read)
                    ->action(fn (Contact $record) => $record->update(['is_read' => true])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_mark_read',
                        attribute: 'is_read',
                        value: true,
                        label: 'Đánh dấu Đã đọc hàng loạt',
                        notificationVerb: 'đánh dấu đã đọc',
                        icon: Heroicon::OutlinedCheckCircle,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_mark_unread',
                        attribute: 'is_read',
                        value: false,
                        label: 'Đánh dấu Chưa đọc hàng loạt',
                        notificationVerb: 'đánh dấu chưa đọc',
                        icon: Heroicon::OutlinedEnvelope,
                        color: 'warning',
                    ),
                    BulkAction::make('bulk_export_excel')
                        ->label('Xuất Excel mục đã chọn (.xlsx)')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('info')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (EloquentCollection $records) => app(ActivityStatsExcelExport::class)->downloadContacts($records)),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
