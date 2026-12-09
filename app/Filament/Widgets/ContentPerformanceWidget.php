<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Course;
use App\Models\Post;
use App\Support\ContentTranslations;
use Filament\Widgets\Widget;

class ContentPerformanceWidget extends Widget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.content-performance-widget';

    /**
     * @return list<array{title: string, category: string, views: int, en_done: bool, url: string}>
     */
    public function getTopPosts(): array
    {
        return Post::query()
            ->with('category')
            ->orderByDesc('views_count')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Post $post): array {
                $progress = ContentTranslations::translationProgress($post, 'Post');

                return [
                    'title' => (string) $post->title,
                    'category' => (string) ($post->category?->name ?? 'Chưa phân loại'),
                    'views' => (int) ($post->views_count ?? 0),
                    'en_done' => $progress['total'] > 0 && $progress['translated'] >= $progress['total'],
                    'url' => PostResource::getUrl('edit', ['record' => $post]),
                ];
            })
            ->all();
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
