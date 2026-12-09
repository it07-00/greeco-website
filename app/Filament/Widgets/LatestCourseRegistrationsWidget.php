<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\CourseRegistration;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestCourseRegistrationsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Đăng ký khóa học gần đây')
            ->description('6 lượt đăng ký mới nhất từ website & mã QR.')
            ->query(
                CourseRegistration::query()
                    ->with('course')
                    ->latest('created_at')
                    ->limit(6),
            )
            ->paginated(false)
            ->headerActions([
                Action::make('viewAllRegistrations')
                    ->label('Xem tất cả')
                    ->url(CourseRegistrationResource::getUrl('index'))
                    ->color('gray')
                    ->size('sm'),
            ])
            ->columns([
                TextColumn::make('contact_name')
                    ->label('Người đăng ký')
                    ->description(fn (CourseRegistration $record): string => $record->company_name ?: ($record->contact_phone ?: $record->code))
                    ->weight('semibold')
                    ->limit(28),
                TextColumn::make('course.title')
                    ->label('Khóa học')
                    ->placeholder('—')
                    ->limit(32)
                    ->tooltip(fn (CourseRegistration $record): ?string => $record->course?->title),
                TextColumn::make('attendee_count')
                    ->label('HV')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CourseRegistration::STATUSES[$state ?? 'new'] ?? ($state ?: 'Mới'))
                    ->color(fn (?string $state): string => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Thời gian')
                    ->since()
                    ->color('gray'),
            ])
            ->recordUrl(fn (CourseRegistration $record): string => CourseRegistrationResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Chưa có đăng ký khóa học nào')
            ->emptyStateDescription('Các lượt đăng ký mới từ website sẽ hiển thị tại đây.');
    }
}
