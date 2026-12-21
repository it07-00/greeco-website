<?php

namespace App\Filament\Resources\QaQuestions\Tables;

use App\Models\QaQuestion;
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
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class QaQuestionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Mã')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),
                TextColumn::make('title')
                    ->label('Câu hỏi')
                    ->searchable(['title', 'question'])
                    ->limit(45)
                    ->wrap(),
                TextColumn::make('topic')
                    ->label('Chủ đề')
                    ->formatStateUsing(fn (?string $state): string => QaQuestion::TOPICS[$state] ?? (string) $state)
                    ->badge()
                    ->color('info'),
                TextColumn::make('company_name')
                    ->label('Doanh nghiệp')
                    ->searchable(['company_name', 'industrial_park'])
                    ->description(fn (QaQuestion $record): ?string => $record->industrial_park ? 'KCN: '.$record->industrial_park : null),
                TextColumn::make('sender_name')
                    ->label('Người gửi')
                    ->searchable(['sender_name', 'phone', 'email'])
                    ->description(fn (QaQuestion $record): ?string => $record->phone),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->formatStateUsing(fn (?string $state): string => QaQuestion::STATUSES[$state] ?? (string) $state)
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'answered' => 'success',
                        'archived' => 'gray',
                        default => 'warning',
                    })
                    ->sortable(),
                ToggleColumn::make('is_public')
                    ->label('Công khai')
                    ->sortable(),
                ToggleColumn::make('is_featured')
                    ->label('Nổi bật')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(QaQuestion::STATUSES),
                SelectFilter::make('topic')
                    ->label('Chủ đề')
                    ->options(QaQuestion::TOPICS),
                TernaryFilter::make('is_public')
                    ->label('Hiển thị công khai')
                    ->trueLabel('Đang công khai')
                    ->falseLabel('Đang ẩn (riêng tư)'),
                TernaryFilter::make('is_featured')
                    ->label('Câu hỏi nổi bật'),
            ])
            ->recordActions([
                Action::make('quick_answer')
                    ->label('Trả lời')
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->color('success')
                    ->fillForm(fn (QaQuestion $record): array => [
                        'answer' => $record->answer,
                        'answered_by' => $record->answered_by ?: 'Hội đồng Chuyên gia GREECO',
                        'is_public' => $record->answer ? $record->is_public : true,
                        'is_featured' => $record->is_featured,
                        'admin_notes' => $record->admin_notes,
                    ])
                    ->form([
                        Placeholder::make('question_preview')
                            ->label('Nội dung câu hỏi từ doanh nghiệp')
                            ->content(fn (QaQuestion $record): HtmlString => new HtmlString(
                                '<div class="space-y-1 text-sm">'
                                .'<div><strong>'.e($record->title).'</strong></div>'
                                .'<div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">'.nl2br(e((string) $record->question)).'</div>'
                                .'</div>'
                            )),
                        Textarea::make('answer')
                            ->label('Nội dung giải đáp')
                            ->rows(6)
                            ->required(),
                        TextInput::make('answered_by')
                            ->label('Chuyên gia / Đơn vị trả lời')
                            ->default('Hội đồng Chuyên gia GREECO')
                            ->required(),
                        Toggle::make('is_public')
                            ->label('Hiển thị công khai trên trang /hoi-dap')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label('Ghim câu hỏi nổi bật lên đầu')
                            ->default(false),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú nội bộ (tùy chọn)')
                            ->rows(2),
                    ])
                    ->action(function (QaQuestion $record, array $data): void {
                        $record->update([
                            'answer' => $data['answer'],
                            'answered_by' => $data['answered_by'],
                            'answered_at' => $record->answered_at ?? now(),
                            'status' => 'answered',
                            'is_public' => (bool) ($data['is_public'] ?? false),
                            'is_featured' => (bool) ($data['is_featured'] ?? false),
                            'admin_notes' => $data['admin_notes'] ?? $record->admin_notes,
                        ]);

                        Notification::make()
                            ->title('Đã lưu câu trả lời')
                            ->success()
                            ->send();
                    }),
                ActionGroup::make([
                    Action::make('archive')
                        ->label('Chuyển vào Lưu trữ')
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->color('gray')
                        ->visible(fn (QaQuestion $record): bool => $record->status !== 'archived')
                        ->action(fn (QaQuestion $record) => $record->update(['status' => 'archived', 'is_public' => false])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_publish')
                        ->label('Duyệt & Công khai hàng loạt')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Công khai các câu hỏi đã chọn?')
                        ->modalDescription('Chỉ các câu hỏi đã có nội dung giải đáp mới được bật hiển thị công khai trên trang /hoi-dap.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $published = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (blank($record->answer)) {
                                    $skipped++;

                                    continue;
                                }

                                $record->update([
                                    'status' => 'answered',
                                    'is_public' => true,
                                ]);
                                $published++;
                            }

                            $notification = Notification::make()
                                ->title("Đã công khai {$published} câu hỏi")
                                ->body($skipped > 0 ? "Bỏ qua {$skipped} câu hỏi chưa có nội dung trả lời." : null);

                            if ($skipped > 0 && $published === 0) {
                                $notification->warning()->send();
                            } else {
                                $notification->success()->send();
                            }
                        }),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_hide',
                        attribute: 'is_public',
                        value: false,
                        label: 'Ẩn khỏi trang công khai hàng loạt',
                        notificationVerb: 'ẩn câu hỏi',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_feature',
                        attribute: 'is_featured',
                        value: true,
                        label: 'Ghim nổi bật hàng loạt',
                        notificationVerb: 'ghim nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'primary',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_unfeature',
                        attribute: 'is_featured',
                        value: false,
                        label: 'Bỏ ghim nổi bật hàng loạt',
                        notificationVerb: 'bỏ ghim nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'gray',
                    ),
                    AdminQuickActions::bulkAssignSelect(
                        name: 'bulk_change_topic',
                        attribute: 'topic',
                        label: 'Đổi chủ đề hàng loạt',
                        fieldLabel: 'Chủ đề mới',
                        options: QaQuestion::TOPICS,
                        notificationTitle: 'Đã đổi chủ đề',
                    ),
                    BulkAction::make('bulk_archive')
                        ->label('Lưu trữ hàng loạt')
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => 'archived',
                                    'is_public' => false,
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã lưu trữ {$count} câu hỏi")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_export_excel')
                        ->label('Xuất Excel câu hỏi đã chọn (.xlsx)')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('info')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (EloquentCollection $records) => app(ActivityStatsExcelExport::class)->downloadQaQuestions($records)),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
