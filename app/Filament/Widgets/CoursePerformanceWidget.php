<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Courses\CourseResource;
use App\Models\Course;
use App\Support\ContentTranslations;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CoursePerformanceWidget extends TableWidget
{
    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top 5 Khóa học đăng ký nhiều nhất')
            ->headerActions([
                Action::make('viewAllCourses')
                    ->label('Xem tất cả')
                    ->url(CourseResource::getUrl('index'))
                    ->color('gray')
                    ->size('sm'),
            ])
            ->records(fn () => $this->getTopCourses())
            ->paginated(false)
            ->stackedOnMobile()
            ->recordUrl(fn (array $record) => $record['url'])
            ->emptyStateHeading('Chưa có khóa học nào')
            ->columns([
                TextColumn::make('title')->label('Khóa học')->wrap()
                    ->description(fn (array $record) => number_format($record['attendees']).' học viên'),
                TextColumn::make('registrations')->label('Đơn đăng ký')->numeric(),
                IconColumn::make('en_done')->label('Đủ EN')->boolean(),
            ]);
    }

    /**
     * @return list<array{title: string, registrations: int, attendees: int, en_done: bool, url: string}>
     */
    public function getTopCourses(): array
    {
        return Course::query()
            ->withCount('registrations')
            ->withSum('registrations', 'attendee_count')
            ->orderByDesc('registrations_count')
            ->orderBy('sort_order')
            ->limit(5)
            ->get()
            ->map(function (Course $course): array {
                $progress = ContentTranslations::translationProgress($course, 'Course');

                return [
                    'title' => (string) $course->title,
                    'registrations' => (int) ($course->registrations_count ?? 0),
                    'attendees' => (int) ($course->registrations_sum_attendee_count ?? 0),
                    'en_done' => $progress['total'] > 0 && $progress['translated'] >= $progress['total'],
                    'url' => CourseResource::getUrl('edit', ['record' => $course]),
                ];
            })
            ->all();
    }
}
