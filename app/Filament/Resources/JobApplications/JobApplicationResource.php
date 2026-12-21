<?php

namespace App\Filament\Resources\JobApplications;

use App\Filament\Resources\JobApplications\Pages\EditJobApplication;
use App\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Models\JobApplication;
use App\Services\ActivityStatsExcelExport;
use BackedEnum;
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
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Hồ sơ ứng tuyển';

    protected static ?string $modelLabel = 'Hồ sơ ứng tuyển';

    protected static ?string $pluralModelLabel = 'Hồ sơ ứng tuyển';

    protected static string|\UnitEnum|null $navigationGroup = 'Tuyển dụng';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['full_name', 'email', 'phone', 'jobPosting.title'];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin ứng viên')
                    ->schema([
                        Select::make('job_posting_id')
                            ->label('Vị trí ứng tuyển')
                            ->relationship('jobPosting', 'title')
                            ->required()
                            ->disabled(),
                        TextInput::make('full_name')
                            ->label('Họ tên đầy đủ')
                            ->required()
                            ->disabled(),
                        TextInput::make('birth_date')
                            ->label('Ngày tháng năm sinh')
                            ->disabled(),
                        TextInput::make('gender')
                            ->label('Giới tính')
                            ->disabled(),
                        TextInput::make('email')
                            ->label('Email')
                            ->disabled(),
                        TextInput::make('phone')
                            ->label('Số điện thoại')
                            ->disabled(),
                        TextInput::make('address')
                            ->label('Địa chỉ')
                            ->columnSpanFull()
                            ->disabled(),
                    ])
                    ->columns(2),

                Section::make('Đánh giá & Xử lý hồ sơ')
                    ->schema([
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(JobApplication::STATUS_LABELS)
                            ->default('new')
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú nội bộ')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('jobPosting:id,title,department'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ứng viên')
                    ->searchable(['full_name', 'email', 'phone'])
                    ->weight('bold')
                    ->description(fn (JobApplication $record): string => $record->email.' • '.$record->phone),
                TextColumn::make('jobPosting.title')
                    ->label('Vị trí ứng tuyển')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->formatStateUsing(fn (?string $state): string => JobApplication::STATUS_LABELS[$state] ?? (string) $state)
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'hired' => 'success',
                        'interviewed' => 'info',
                        'reviewing' => 'primary',
                        'rejected' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày nộp')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(JobApplication::STATUS_LABELS),
                SelectFilter::make('job_posting_id')
                    ->label('Vị trí')
                    ->relationship('jobPosting', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('quick_review')
                    ->label('Duyệt nhanh')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('info')
                    ->modalHeading(fn (JobApplication $record): string => 'Xử lý hồ sơ: '.$record->full_name)
                    ->fillForm(fn (JobApplication $record): array => [
                        'status' => $record->status ?: 'new',
                        'admin_notes' => $record->admin_notes,
                    ])
                    ->form([
                        Placeholder::make('candidate_summary')
                            ->label('Thông tin ứng viên')
                            ->content(fn (JobApplication $record): HtmlString => new HtmlString(
                                '<div class="space-y-1 text-sm">'
                                .'<div><strong>Vị trí:</strong> '.e($record->jobPosting?->title ?? '—').'</div>'
                                .'<div><strong>Email:</strong> '.e($record->email).' · <strong>SĐT:</strong> '.e($record->phone).'</div>'
                                .($record->birth_date || $record->gender ? '<div><strong>Ngày sinh:</strong> '.e($record->birth_date ?: '—').' · <strong>Giới tính:</strong> '.e($record->gender ?: '—').'</div>' : '')
                                .($record->address ? '<div><strong>Địa chỉ:</strong> '.e($record->address).'</div>' : '')
                                .'</div>'
                            )),
                        Select::make('status')
                            ->label('Trạng thái hồ sơ')
                            ->options(JobApplication::STATUS_LABELS)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú đánh giá / lịch phỏng vấn')
                            ->rows(3),
                    ])
                    ->modalSubmitActionLabel('Lưu đánh giá')
                    ->action(function (JobApplication $record, array $data): void {
                        $record->update([
                            'status' => $data['status'],
                            'admin_notes' => $data['admin_notes'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Đã cập nhật hồ sơ '.$record->full_name)
                            ->success()
                            ->send();
                    }),
                Action::make('download_cv')
                    ->label('Tải CV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (JobApplication $record): bool => filled($record->cv_path))
                    ->url(fn (JobApplication $record): string => Storage::disk('public')->url((string) $record->cv_path))
                    ->openUrlInNewTab(),
                ActionGroup::make([
                    Action::make('mark_reviewing')
                        ->label('Chuyển Đang xem xét')
                        ->icon(Heroicon::OutlinedMagnifyingGlass)
                        ->color('primary')
                        ->visible(fn (JobApplication $record): bool => $record->status !== 'reviewing')
                        ->action(fn (JobApplication $record) => $record->update(['status' => 'reviewing'])),
                    Action::make('mark_interviewed')
                        ->label('Chuyển Đã phỏng vấn')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->color('info')
                        ->visible(fn (JobApplication $record): bool => $record->status !== 'interviewed')
                        ->action(fn (JobApplication $record) => $record->update(['status' => 'interviewed'])),
                    Action::make('mark_hired')
                        ->label('Xác nhận Đã tuyển')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (JobApplication $record): bool => $record->status !== 'hired')
                        ->requiresConfirmation()
                        ->action(fn (JobApplication $record) => $record->update(['status' => 'hired'])),
                    Action::make('mark_rejected')
                        ->label('Đánh dấu Chưa phù hợp')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (JobApplication $record): bool => $record->status !== 'rejected')
                        ->requiresConfirmation()
                        ->action(fn (JobApplication $record) => $record->update(['status' => 'rejected'])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::makeBulkStatusAction('bulk_reviewing', 'reviewing', 'Duyệt Đang xem xét hàng loạt', Heroicon::OutlinedMagnifyingGlass, 'primary'),
                    self::makeBulkStatusAction('bulk_interviewed', 'interviewed', 'Chuyển Đã phỏng vấn hàng loạt', Heroicon::OutlinedChatBubbleLeftRight, 'info'),
                    self::makeBulkStatusAction('bulk_hired', 'hired', 'Xác nhận Tuyển dụng hàng loạt', Heroicon::OutlinedCheckCircle, 'success'),
                    self::makeBulkStatusAction('bulk_rejected', 'rejected', 'Đánh dấu Chưa phù hợp hàng loạt', Heroicon::OutlinedXCircle, 'danger'),
                    BulkAction::make('bulk_update_status')
                        ->label('Đổi trạng thái & Ghi chú hàng loạt')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->color('gray')
                        ->form([
                            Select::make('status')
                                ->label('Trạng thái')
                                ->options(JobApplication::STATUS_LABELS)
                                ->required(),
                            Textarea::make('admin_notes')
                                ->label('Ghi chú bổ sung (tùy chọn)')
                                ->rows(3),
                        ])
                        ->modalHeading('Cập nhật hồ sơ hàng loạt')
                        ->modalSubmitActionLabel('Áp dụng')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records, array $data): void {
                            $note = trim((string) ($data['admin_notes'] ?? ''));
                            $count = 0;

                            foreach ($records as $record) {
                                $payload = ['status' => $data['status']];
                                if ($note !== '') {
                                    $payload['admin_notes'] = filled($record->admin_notes)
                                        ? $record->admin_notes."\n".$note
                                        : $note;
                                }
                                $record->update($payload);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã cập nhật {$count} hồ sơ ứng tuyển")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_export_excel')
                        ->label('Xuất Excel hồ sơ đã chọn (.xlsx)')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('success')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records) {
                            $records->loadMissing('jobPosting:id,title,department');

                            return app(ActivityStatsExcelExport::class)->downloadJobApplications($records);
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplications::route('/'),
            'edit' => EditJobApplication::route('/{record}/edit'),
        ];
    }

    private static function makeBulkStatusAction(
        string $name,
        string $status,
        string $label,
        BackedEnum $icon,
        string $color,
    ): BulkAction {
        return BulkAction::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (EloquentCollection $records) use ($status): void {
                $count = 0;
                foreach ($records as $record) {
                    $record->update(['status' => $status]);
                    $count++;
                }

                $statusLabel = JobApplication::STATUS_LABELS[$status] ?? $status;
                Notification::make()
                    ->title("Đã chuyển {$count} hồ sơ sang \"{$statusLabel}\"")
                    ->success()
                    ->send();
            });
    }
}
