<?php

namespace App\Filament\Resources\CourseRegistrations\Tables;

use App\Models\CourseRegistration;
use App\Services\ActivityStatsExcelExport;
use App\Support\AdminQuickActions;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\HtmlString;

class CourseRegistrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['course:id,title', 'attendees']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Mã đăng ký')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Đã sao chép mã đăng ký'),
                TextColumn::make('course.title')
                    ->label('Khóa học')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                TextColumn::make('registration_type')
                    ->label('Hình thức')
                    ->formatStateUsing(fn (?string $state): string => CourseRegistration::TYPES[$state] ?? CourseRegistration::TYPES['company'])
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'individual' ? 'info' : 'success')
                    ->sortable(),
                TextColumn::make('company_name')
                    ->label('Đơn vị / Doanh nghiệp')
                    ->placeholder('Cá nhân')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label('Người đại diện / Liên hệ')
                    ->description(fn (CourseRegistration $record): ?string => implode(' · ', array_filter([
                        $record->contact_job_title,
                        $record->contact_email,
                    ])) ?: null)
                    ->searchable(['contact_name', 'contact_job_title', 'contact_email', 'tax_code']),
                TextColumn::make('contact_phone')
                    ->label('Điện thoại')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã sao chép số điện thoại'),
                TextColumn::make('attendee_count')
                    ->label('Học viên')
                    ->numeric()
                    ->badge()
                    ->description(fn (CourseRegistration $record): ?string => $record->registration_type === 'company'
                        ? ($record->attendees->isNotEmpty() ? 'Đã chốt DS' : 'Dự kiến')
                        : null)
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Nguồn')
                    ->formatStateUsing(fn (?string $state): string => $state === 'qr' ? 'QR' : 'Website')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'qr' ? 'info' : 'gray'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->formatStateUsing(
                        fn (?string $state): string => CourseRegistration::STATUSES[$state] ?? (string) $state
                    )
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'contacted' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                ToggleColumn::make('is_read')
                    ->label('Đã xem')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày đăng ký')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('course_id')
                    ->label('Khóa học')
                    ->relationship('course', 'title')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('registration_type')
                    ->label('Hình thức')
                    ->options(CourseRegistration::TYPES),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(CourseRegistration::STATUSES),
                SelectFilter::make('source')
                    ->label('Nguồn')
                    ->options([
                        'website' => 'Website',
                        'qr' => 'QR',
                    ]),
                TernaryFilter::make('is_read')
                    ->label('Trạng thái xem')
                    ->trueLabel('Đã xem')
                    ->falseLabel('Chưa xem'),
            ])
            ->recordActions([
                Action::make('quick_process')
                    ->label('Xử lý nhanh')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('info')
                    ->modalHeading(fn (CourseRegistration $record): string => 'Xử lý đăng ký '.$record->code)
                    ->fillForm(fn (CourseRegistration $record): array => [
                        'status' => $record->status ?: 'new',
                        'is_read' => true,
                        'admin_notes' => $record->admin_notes,
                    ])
                    ->form([
                        Placeholder::make('summary')
                            ->label('Thông tin đăng ký')
                            ->content(function (CourseRegistration $record): HtmlString {
                                $attendeeLines = $record->attendees
                                    ->map(fn ($a, int $idx): string => ($idx + 1).'. '.e($a->full_name)
                                        .($a->job_title ? ' ('.e($a->job_title).')' : '')
                                        .($a->phone ? ' · '.e($a->phone) : '')
                                        .($a->email ? ' · '.e($a->email) : ''))
                                    ->implode('<br>');

                                $repTitle = $record->contact_job_title ? ' ('.e($record->contact_job_title).')' : '';
                                $rosterHtml = $attendeeLines !== ''
                                    ? '<div class="pt-2"><strong>Danh sách học viên đã chốt ('.$record->attendees->count().'):</strong><br>'.$attendeeLines.'</div>'
                                    : '<div class="pt-1 text-gray-600"><strong>Quy mô tham dự:</strong> '.(int) $record->attendee_count.' học viên dự kiến (chốt danh sách sau báo giá)</div>';

                                $html = '<div class="space-y-1 text-sm">'
                                    .'<div><strong>Khóa học:</strong> '.e($record->course?->title ?? '—').'</div>'
                                    .'<div><strong>Đơn vị:</strong> '.e($record->company_name ?: 'Cá nhân').($record->tax_code ? ' (MST: '.e($record->tax_code).')' : '').'</div>'
                                    .'<div><strong>Người đại diện:</strong> '.e($record->contact_name).$repTitle.' · '.e($record->contact_phone).' · '.e($record->contact_email).'</div>'
                                    .$rosterHtml
                                    .($record->consultation_question ? '<div><strong>Câu hỏi tư vấn:</strong> '.nl2br(e($record->consultation_question)).'</div>' : '')
                                    .'</div>';

                                return new HtmlString($html);
                            }),
                        Select::make('status')
                            ->label('Trạng thái xử lý')
                            ->options(CourseRegistration::STATUSES)
                            ->required(),
                        Toggle::make('is_read')
                            ->label('Đánh dấu đã xem')
                            ->default(true),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú nội bộ')
                            ->placeholder('Ghi chú lịch hẹn, xuất hóa đơn, thông tin thanh toán...')
                            ->rows(3),
                    ])
                    ->modalSubmitActionLabel('Lưu cập nhật')
                    ->action(function (CourseRegistration $record, array $data): void {
                        $record->update([
                            'status' => $data['status'],
                            'is_read' => (bool) ($data['is_read'] ?? true),
                            'admin_notes' => $data['admin_notes'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Đã cập nhật đăng ký '.$record->code)
                            ->success()
                            ->send();
                    }),
                Action::make('confirm')
                    ->label('Xác nhận')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (CourseRegistration $record): bool => $record->status !== 'confirmed')
                    ->requiresConfirmation()
                    ->action(function (CourseRegistration $record): void {
                        $record->update(['status' => 'confirmed', 'is_read' => true]);

                        Notification::make()
                            ->title('Đã xác nhận đăng ký '.$record->code)
                            ->success()
                            ->send();
                    }),
                ActionGroup::make([
                    Action::make('mark_contacted')
                        ->label('Đánh dấu Đã liên hệ')
                        ->icon(Heroicon::OutlinedPhoneArrowUpRight)
                        ->color('info')
                        ->visible(fn (CourseRegistration $record): bool => ! in_array($record->status, ['contacted', 'confirmed'], true))
                        ->action(function (CourseRegistration $record): void {
                            $record->update(['status' => 'contacted', 'is_read' => true]);

                            Notification::make()
                                ->title('Đã chuyển trạng thái Đã liên hệ')
                                ->success()
                                ->send();
                        }),
                    Action::make('mark_read')
                        ->label('Đánh dấu Đã xem')
                        ->icon(Heroicon::OutlinedEye)
                        ->color('gray')
                        ->visible(fn (CourseRegistration $record): bool => ! $record->is_read)
                        ->action(fn (CourseRegistration $record) => $record->update(['is_read' => true])),
                    Action::make('cancel')
                        ->label('Hủy đăng ký')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (CourseRegistration $record): bool => $record->status !== 'cancelled')
                        ->requiresConfirmation()
                        ->action(function (CourseRegistration $record): void {
                            $record->update(['status' => 'cancelled', 'is_read' => true]);

                            Notification::make()
                                ->title('Đã hủy đăng ký '.$record->code)
                                ->warning()
                                ->send();
                        }),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_confirm')
                        ->label('Xác nhận hàng loạt')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Xác nhận các đăng ký khóa học đã chọn?')
                        ->modalDescription('Tất cả đơn đã chọn sẽ được chuyển sang trạng thái "Đã xác nhận" và đánh dấu đã xem.')
                        ->form([
                            Textarea::make('admin_notes')
                                ->label('Ghi chú xác nhận chung (tùy chọn)')
                                ->placeholder('Để trống nếu giữ nguyên ghi chú hiện tại của từng đơn...')
                                ->rows(2),
                        ])
                        ->modalSubmitActionLabel('Xác nhận hàng loạt')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records, array $data): void {
                            $note = trim((string) ($data['admin_notes'] ?? ''));
                            $count = 0;

                            foreach ($records as $record) {
                                $payload = [
                                    'status' => 'confirmed',
                                    'is_read' => true,
                                ];
                                if ($note !== '') {
                                    $payload['admin_notes'] = filled($record->admin_notes)
                                        ? $record->admin_notes."\n".$note
                                        : $note;
                                }
                                $record->update($payload);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã xác nhận {$count} đăng ký khóa học")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_contacted')
                        ->label('Đánh dấu Đã liên hệ hàng loạt')
                        ->icon(Heroicon::OutlinedPhoneArrowUpRight)
                        ->color('info')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => 'contacted',
                                    'is_read' => true,
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã cập nhật {$count} đăng ký sang Đã liên hệ")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_update_status')
                        ->label('Đổi trạng thái & Ghi chú hàng loạt')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->color('primary')
                        ->form([
                            Select::make('status')
                                ->label('Trạng thái mới')
                                ->options(CourseRegistration::STATUSES)
                                ->required(),
                            Textarea::make('admin_notes')
                                ->label('Ghi chú bổ sung (tùy chọn)')
                                ->rows(3),
                        ])
                        ->modalHeading('Cập nhật trạng thái hàng loạt')
                        ->modalSubmitActionLabel('Áp dụng')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records, array $data): void {
                            $note = trim((string) ($data['admin_notes'] ?? ''));
                            $count = 0;

                            foreach ($records as $record) {
                                $payload = [
                                    'status' => $data['status'],
                                    'is_read' => true,
                                ];
                                if ($note !== '') {
                                    $payload['admin_notes'] = filled($record->admin_notes)
                                        ? $record->admin_notes."\n".$note
                                        : $note;
                                }
                                $record->update($payload);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã cập nhật trạng thái {$count} đăng ký")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_cancel')
                        ->label('Hủy đăng ký hàng loạt')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => 'cancelled',
                                    'is_read' => true,
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã hủy {$count} đăng ký khóa học")
                                ->warning()
                                ->send();
                        }),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_mark_read',
                        attribute: 'is_read',
                        value: true,
                        label: 'Đánh dấu Đã xem hàng loạt',
                        notificationVerb: 'đánh dấu đã xem',
                        icon: Heroicon::OutlinedEye,
                        color: 'gray',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_mark_unread',
                        attribute: 'is_read',
                        value: false,
                        label: 'Đánh dấu Chưa xem hàng loạt',
                        notificationVerb: 'đánh dấu chưa xem',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    BulkAction::make('bulk_export_excel')
                        ->label('Xuất Excel các đơn đã chọn (.xlsx)')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('success')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records) {
                            $records->loadMissing(['course:id,title', 'attendees']);

                            return app(ActivityStatsExcelExport::class)->downloadCourseRegistrations($records);
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
