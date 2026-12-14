<?php

namespace App\Filament\Resources\JobApplications;

use App\Filament\Resources\JobApplications\Pages\EditJobApplication;
use App\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Models\JobApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ứng viên')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (JobApplication $record): string => $record->email . ' • ' . $record->phone),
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
                    }),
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
                    ->relationship('jobPosting', 'title'),
            ])
            ->recordActions([
                Action::make('download_cv')
                    ->label('Tải CV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->url(fn (JobApplication $record): string => Storage::disk('public')->url($record->cv_path))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplications::route('/'),
            'edit' => EditJobApplication::route('/{record}/edit'),
        ];
    }
}
