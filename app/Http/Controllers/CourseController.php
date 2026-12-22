<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * Display the course catalog page.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:popular,newest,title'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $category = trim((string) ($filters['category'] ?? ''));
        $sort = (string) ($filters['sort'] ?? 'popular');

        $categories = CourseCategory::query()
            ->withCount([
                'courses' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('sort_order')
            ->get();

        $totalActiveCourses = Course::query()->where('is_active', true)->count();

        // Include names resolved through Laravel's catalog, not only stored CMS translations.
        $matchingCategoryIds = app()->getLocale() === 'en' && $search !== ''
            ? $categories->filter(fn (CourseCategory $item) => mb_stripos($item->name, $search) !== false)->modelKeys()
            : [];

        $coursesQuery = Course::query()
            ->with('category')
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search, $matchingCategoryIds) {
                $query->where(function ($query) use ($search, $matchingCategoryIds) {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('tag', 'like', "%{$search}%")
                        ->when($matchingCategoryIds !== [], fn ($q) => $q->orWhereIn('course_category_id', $matchingCategoryIds))
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', "%{$search}%")
                            ->when(app()->getLocale() === 'en', fn ($q) => $q->orWhere('translations->en->name', 'like', "%{$search}%")))
                        ->when(app()->getLocale() === 'en', function ($q) use ($search) {
                            $q->orWhere('translations->en->title', 'like', "%{$search}%")
                                ->orWhere('translations->en->description', 'like', "%{$search}%")
                                ->orWhere('translations->en->tag', 'like', "%{$search}%");
                        });
                });
            })
            ->when($category !== '', function ($query) use ($category) {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $category));
            });

        if ($sort === 'newest') {
            $coursesQuery->orderByDesc('id');
        } elseif ($sort === 'title') {
            $coursesQuery->orderBy('title');
        } else {
            $coursesQuery->orderBy('sort_order')->orderBy('id');
        }

        $courses = $coursesQuery
            ->paginate(9)
            ->withQueryString();

        $programs = $courses->through(function (Course $course) {
            $curriculum = is_array($course->curriculum) ? $course->curriculum : [];
            $chaptersCount = count($curriculum);
            $lessonsCount = collect($curriculum)->sum(function ($ch): int {
                $lessons = is_array($ch['lessons'] ?? null) ? $ch['lessons'] : [];

                return collect($lessons)
                    ->reject(fn ($l) => mb_stripos((string) ($l['title'] ?? ''), 'thời gian dự kiến') !== false)
                    ->count();
            });

            return [
                'title' => $course->title,
                'slug' => $course->slug,
                'description' => $course->description,
                'image' => $course->image ? Storage::url($course->image) : asset('assets/images/services/iso-9001-course.png'),
                'tag' => $course->tag,
                'category_name' => $course->category?->name,
                'instructor_name' => $course->instructor_name,
                'chapters_count' => $chaptersCount,
                'lessons_count' => $lessonsCount,
                'badge_color' => $course->badge_color ?? 'bg-success',
                'price' => ! empty($course->price) ? $course->price : __('Liên hệ'),
                'original_price' => $course->original_price,
                'discount' => $course->discount,
            ];
        });

        if ($request->expectsJson()) {
            $suggestionPrograms = collect($programs->items())->take(5);

            return response()->json([
                'html' => view('training.partials.course-results', compact('programs'))->render(),
                'suggestions_html' => view('training.partials.course-search-suggestions', compact(
                    'suggestionPrograms',
                    'programs',
                    'search',
                    'category'
                ))->render(),
                'count' => $programs->total(),
                'first_item' => $programs->firstItem() ?? 0,
                'last_item' => $programs->lastItem() ?? 0,
                'summary' => trans_choice('website.matching_courses', $programs->total()),
                'search' => $search,
                'category' => $category,
                'sort' => $sort,
            ]);
        }

        return view('training.index', compact(
            'categories',
            'programs',
            'search',
            'category',
            'sort',
            'totalActiveCourses',
        ));
    }

    /**
     * Display the course detail page.
     */
    public function show($slug)
    {
        $course = Course::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $chapters = $course->curriculum ?? [];
        $relatedCourses = Course::query()
            ->with('category')
            ->where('is_active', true)
            ->whereKeyNot($course->id)
            ->when($course->course_category_id, fn ($q) => $q->where('course_category_id', $course->course_category_id))
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('training.show', compact('course', 'chapters', 'relatedCourses'));
    }
}
