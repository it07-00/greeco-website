<?php

namespace App\Filament\Resources\QaQuestions\Tables;

use App\Models\QaQuestion;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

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
                    ->searchable()
                    ->limit(45)
                    ->wrap(),
                TextColumn::make('topic')
                    ->label('Chủ đề')
                    ->formatStateUsing(fn (?string $state): string => QaQuestion::TOPICS[$state] ?? (string) $state)
                    ->badge()
                    ->color('info'),
                TextColumn::make('company_name')
                    ->label('Doanh nghiệp')
                    ->searchable()
                    ->description(fn (QaQuestion $record): ?string => $record->industrial_park ? 'KCN: '.$record->industrial_park : null),
                TextColumn::make('sender_name')
                    ->label('Người gửi')
                    ->searchable()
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
                IconColumn::make('is_public')
                    ->label('Công khai')
                    ->boolean()
                    ->sortable(),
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
            ])
            ->recordActions([
                Action::make('quick_answer')
                    ->label('Trả lời')
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->color('success')
                    ->fillForm(fn (QaQuestion $record): array => [
                        'answer' => $record->answer,
                        'answered_by' => $record->answered_by ?: 'Hội đồng Chuyên gia GREECO',
                        'is_public' => $record->is_public,
                    ])
                    ->form([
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
                    ])
                    ->action(function (QaQuestion $record, array $data): void {
                        $record->update([
                            'answer' => $data['answer'],
                            'answered_by' => $data['answered_by'],
                            'answered_at' => $record->answered_at ?? now(),
                            'status' => 'answered',
                            'is_public' => (bool) ($data['is_public'] ?? false),
                        ]);

                        Notification::make()
                            ->title('Đã lưu câu trả lời')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
