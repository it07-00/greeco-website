<?php

namespace App\Filament\Resources\JobPostings;

use App\Filament\Resources\JobPostings\Pages\CreateJobPosting;
use App\Filament\Resources\JobPostings\Pages\EditJobPosting;
use App\Filament\Resources\JobPostings\Pages\ListJobPostings;
use App\Models\JobPosting;
use App\Support\AdminQuickActions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobPostingResource extends Resource
{
    protected static ?string $model = JobPosting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Tin tuyển dụng';

    protected static ?string $modelLabel = 'Tin tuyển dụng';

    protected static ?string $pluralModelLabel = 'Tin tuyển dụng';

    protected static string|\UnitEnum|null $navigationGroup = 'Tuyển dụng';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'title_en', 'department', 'location', 'slug'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin vị trí tuyển dụng')
                    ->schema([
                        TextInput::make('title')
                            ->label('Tên vị trí (Tiếng Việt)')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, $get): void {
                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('title_en')
                            ->label('Tên vị trí (Tiếng Anh)')
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Đường dẫn (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options([
                                'open' => 'Đang tuyển',
                                'closed' => 'Hết hạn / Đã đóng',
                            ])
                            ->default('open')
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Số lượng')
                            ->placeholder('VD: 02')
                            ->maxLength(30),
                        DatePicker::make('deadline')
                            ->label('Ngày hết hạn')
                            ->displayFormat('d/m/Y'),
                        TextInput::make('salary')
                            ->label('Mức lương')
                            ->placeholder('VD: Thỏa thuận theo năng lực')
                            ->maxLength(191),
                        TextInput::make('work_type')
                            ->label('Thời gian làm việc')
                            ->placeholder('VD: Toàn thời gian cố định')
                            ->default('Toàn thời gian cố định')
                            ->maxLength(191),
                        TextInput::make('experience')
                            ->label('Kinh nghiệm')
                            ->placeholder('VD: Từ 2 năm kinh nghiệm')
                            ->maxLength(191),
                        TextInput::make('gender')
                            ->label('Giới tính')
                            ->default('Nam/Nữ')
                            ->maxLength(60),
                        TextInput::make('education')
                            ->label('Trình độ')
                            ->placeholder('VD: Đại học chuyên ngành Môi trường, Kinh tế...')
                            ->maxLength(255),
                        TextInput::make('department')
                            ->label('Phòng ban')
                            ->placeholder('VD: Phòng Tư vấn ESG')
                            ->maxLength(191),
                        TextInput::make('location')
                            ->label('Địa điểm làm việc')
                            ->default('TP. Hồ Chí Minh')
                            ->maxLength(191),
                        TextInput::make('application_form_url')
                            ->label('Link tải mẫu đơn ứng tuyển (tùy chọn)')
                            ->url()
                            ->maxLength(255),
                        TextInput::make('sort_order')
                            ->label('Thứ tự hiển thị')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Hiển thị trên website')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('Nội dung chi tiết')
                    ->schema([
                        Textarea::make('description')
                            ->label('Mô tả công việc')
                            ->rows(6)
                            ->placeholder("1. ...\n2. ...")
                            ->columnSpanFull(),
                        Textarea::make('requirements')
                            ->label('Yêu cầu công việc')
                            ->rows(6)
                            ->placeholder("• ...\n• ...")
                            ->columnSpanFull(),
                        Textarea::make('benefits')
                            ->label('Quyền lợi')
                            ->rows(5)
                            ->placeholder("• ...\n• ...")
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Vị trí tuyển dụng')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('department')
                    ->label('Phòng ban')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('quantity')
                    ->label('Số lượng')
                    ->alignCenter(),
                TextColumn::make('deadline')
                    ->label('Hạn nộp')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->formatStateUsing(fn (JobPosting $record): string => $record->isOpen() ? 'Đang tuyển' : 'Hết hạn')
                    ->badge()
                    ->color(fn (JobPosting $record): string => $record->isOpen() ? 'success' : 'gray'),
                TextColumn::make('applications_count')
                    ->counts('applications')
                    ->label('Hồ sơ')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'open' => 'Đang tuyển',
                        'closed' => 'Hết hạn / Đã đóng',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Hiển thị trên website'),
            ])
            ->recordActions([
                Action::make('toggle_status')
                    ->label(fn (JobPosting $record): string => $record->status === 'open' ? 'Đóng tuyển' : 'Mở tuyển')
                    ->icon(fn (JobPosting $record): BackedEnum => $record->status === 'open' ? Heroicon::OutlinedLockClosed : Heroicon::OutlinedLockOpen)
                    ->color(fn (JobPosting $record): string => $record->status === 'open' ? 'warning' : 'success')
                    ->action(function (JobPosting $record): void {
                        $next = $record->status === 'open' ? 'closed' : 'open';
                        $record->update(['status' => $next]);

                        Notification::make()
                            ->title($next === 'open' ? 'Đã mở lại tin tuyển dụng' : 'Đã đóng tin tuyển dụng')
                            ->success()
                            ->send();
                    }),
                ActionGroup::make([
                    Action::make('extend_deadline')
                        ->label('Gia hạn nộp hồ sơ')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('info')
                        ->fillForm(fn (JobPosting $record): array => [
                            'deadline' => ($record->deadline && $record->deadline->isFuture() ? $record->deadline : now())->copy()->addDays(30)->toDateString(),
                        ])
                        ->form([
                            DatePicker::make('deadline')
                                ->label('Hạn nộp hồ sơ mới')
                                ->displayFormat('d/m/Y')
                                ->required(),
                        ])
                        ->action(function (JobPosting $record, array $data): void {
                            $record->update([
                                'deadline' => $data['deadline'],
                                'status' => 'open',
                            ]);

                            Notification::make()
                                ->title('Đã gia hạn & mở tuyển dụng')
                                ->success()
                                ->send();
                        }),
                    AdminQuickActions::openPublicUrlAction(
                        fn (Model $record): ?string => $record instanceof JobPosting && $record->is_active
                            ? route('recruitment.show', $record->slug)
                            : null,
                    ),
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'title',
                        slugAttribute: 'slug',
                        overrides: ['is_active' => false],
                        editUrlResolver: fn (Model $replica): string => static::getUrl('edit', ['record' => $replica]),
                    ),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_open')
                        ->label('Mở tuyển dụng hàng loạt')
                        ->icon(Heroicon::OutlinedLockOpen)
                        ->color('success')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update(['status' => 'open']);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã mở {$count} tin tuyển dụng")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_close')
                        ->label('Đóng tuyển dụng hàng loạt')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update(['status' => 'closed']);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã đóng {$count} tin tuyển dụng")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_extend_deadline')
                        ->label('Gia hạn hạn nộp hàng loạt')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('info')
                        ->form([
                            DatePicker::make('deadline')
                                ->label('Hạn nộp mới')
                                ->displayFormat('d/m/Y')
                                ->default(fn (): string => now()->addDays(30)->toDateString())
                                ->required(),
                        ])
                        ->modalHeading('Gia hạn & mở tuyển dụng hàng loạt')
                        ->modalSubmitActionLabel('Cập nhật hạn nộp')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records, array $data): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'deadline' => $data['deadline'],
                                    'status' => 'open',
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã gia hạn {$count} tin tuyển dụng")
                                ->success()
                                ->send();
                        }),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_activate',
                        attribute: 'is_active',
                        value: true,
                        label: 'Hiển thị trên web hàng loạt',
                        notificationVerb: 'bật hiển thị',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn khỏi web hàng loạt',
                        notificationVerb: 'ẩn tin tuyển dụng',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'gray',
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobPostings::route('/'),
            'create' => CreateJobPosting::route('/create'),
            'edit' => EditJobPosting::route('/{record}/edit'),
        ];
    }
}
