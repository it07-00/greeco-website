<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Contact;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\EduQuiz\Question;
use App\Models\EduQuiz\Quiz;
use App\Models\EduQuiz\Result;
use App\Models\EduQuiz\Room;
use App\Models\Post;
use App\Models\Project;
use App\Models\RegistrationAttendee;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Tổng quan hệ thống';

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();
        $weekStart = now()->subDays(6)->startOfDay();

        $newRegistrations = CourseRegistration::where('status', 'new')->count();
        $todayRegistrations = CourseRegistration::whereDate('created_at', today())->count();
        $totalRegistrations = CourseRegistration::count();
        $totalAttendees = RegistrationAttendee::count();
        $regTrend = $this->buildSevenDayTrend(
            CourseRegistration::where('created_at', '>=', $weekStart)->pluck('created_at'),
        );

        $unreadContacts = Contact::where('is_read', false)->count();
        $todayContacts = Contact::whereDate('created_at', today())->count();
        $totalContacts = Contact::count();
        $contactTrend = $this->buildSevenDayTrend(
            Contact::where('created_at', '>=', $weekStart)->pluck('created_at'),
        );

        $totalCourses = Course::count();
        $activeCourses = Course::where('is_active', true)->count();
        $translatedCourses = Course::whereNotNull('translations')->get()
            ->filter(fn (Course $course) => filled(data_get($course->translations, 'en.title')))
            ->count();

        $totalPosts = Post::count();
        $monthPosts = Post::where('created_at', '>=', $monthStart)->count();
        $publishedPosts = Post::published()->count();
        $totalPostViews = (int) Post::sum('views_count');

        $totalServices = Service::count();
        $totalProjects = Project::count();

        $openRooms = Room::whereNull('finished_at')->count();
        $totalRooms = Room::count();
        $totalQuizzes = Quiz::count();
        $totalQuestions = Question::count();
        $totalResults = Result::count();
        $quizTrend = $this->buildSevenDayTrend(
            Result::where('created_at', '>=', $weekStart)->pluck('created_at'),
        );

        return [
            Stat::make('Đăng ký khóa học mới', number_format($newRegistrations))
                ->description("Hôm nay: {$todayRegistrations} • Tổng: {$totalRegistrations} ({$totalAttendees} học viên)")
                ->descriptionIcon($newRegistrations > 0 ? Heroicon::OutlinedExclamationCircle : Heroicon::OutlinedCheckCircle)
                ->chart($regTrend)
                ->color($newRegistrations > 0 ? 'warning' : 'success')
                ->url(CourseRegistrationResource::getUrl('index')),

            Stat::make('Liên hệ chưa đọc', number_format($unreadContacts))
                ->description("Hôm nay: {$todayContacts} • Tổng: {$totalContacts}")
                ->descriptionIcon($unreadContacts > 0 ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedCheckCircle)
                ->chart($contactTrend)
                ->color($unreadContacts > 0 ? 'warning' : 'success')
                ->url(ContactResource::getUrl('index')),

            Stat::make('Khóa học đào tạo', number_format($activeCourses))
                ->description("Hiển thị: {$activeCourses}/{$totalCourses} • Đã dịch EN: {$translatedCourses}/{$totalCourses}")
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('info')
                ->url(CourseResource::getUrl('index')),

            Stat::make('EduQuiz - Trắc nghiệm', number_format($openRooms))
                ->description("Phòng mở: {$openRooms}/{$totalRooms} • {$totalQuizzes} bộ đề • {$totalQuestions} câu • {$totalResults} bài nộp")
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->chart($quizTrend)
                ->color($openRooms > 0 ? 'success' : 'primary')
                ->url(route('eduquiz.staff.index')),

            Stat::make('Bài viết / Tin tức', number_format($totalPosts))
                ->description('Tháng này +'.$monthPosts.' • Xuất bản: '.$publishedPosts.' • '.number_format($totalPostViews).' lượt xem')
                ->descriptionIcon(Heroicon::OutlinedNewspaper)
                ->color('primary')
                ->url(PostResource::getUrl('index')),

            Stat::make('Dịch vụ & Dự án', number_format($totalServices + $totalProjects))
                ->description("{$totalServices} dịch vụ • {$totalProjects} dự án triển khai")
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->color('primary')
                ->url(ServiceResource::getUrl('index')),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $timestamps
     * @return list<int>
     */
    private function buildSevenDayTrend(Collection $timestamps): array
    {
        $buckets = [];
        for ($i = 6; $i >= 0; $i--) {
            $buckets[now()->subDays($i)->format('Y-m-d')] = 0;
        }

        foreach ($timestamps as $timestamp) {
            if (! $timestamp) {
                continue;
            }
            $key = CarbonImmutable::parse($timestamp)->format('Y-m-d');
            if (array_key_exists($key, $buckets)) {
                $buckets[$key]++;
            }
        }

        return array_values($buckets);
    }
}
