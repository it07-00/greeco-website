<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['items' => []]);
        }

        $isEn = app()->getLocale() === 'en';
        $items = [];

        $courses = Course::query()
            ->where('is_active', true)
            ->where(function ($q) use ($query, $isEn): void {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->when($isEn, function ($enQ) use ($query): void {
                        $enQ->orWhere('translations->en->title', 'like', "%{$query}%")
                            ->orWhere('translations->en->description', 'like', "%{$query}%");
                    });
            })
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        foreach ($courses as $course) {
            $items[] = [
                'badge' => __('Khóa học'),
                'title' => (string) $course->title,
                'url' => website_route('slug.show', $course->slug),
            ];
        }

        $services = Service::query()
            ->where('is_active', true)
            ->where(function ($q) use ($query, $isEn): void {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('short_description', 'like', "%{$query}%")
                    ->when($isEn, function ($enQ) use ($query): void {
                        $enQ->orWhere('translations->en->name', 'like', "%{$query}%")
                            ->orWhere('translations->en->short_description', 'like', "%{$query}%");
                    });
            })
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        foreach ($services as $service) {
            $items[] = [
                'badge' => __('Dịch vụ'),
                'title' => (string) $service->name,
                'url' => website_route('slug.show', $service->slug),
            ];
        }

        $posts = Post::query()
            ->published()
            ->where(function ($q) use ($query, $isEn): void {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('excerpt', 'like', "%{$query}%")
                    ->when($isEn, function ($enQ) use ($query): void {
                        $enQ->orWhere('translations->en->title', 'like', "%{$query}%")
                            ->orWhere('translations->en->excerpt', 'like', "%{$query}%");
                    });
            })
            ->latest('published_at')
            ->limit(3)
            ->get();

        foreach ($posts as $post) {
            $items[] = [
                'badge' => __('Tin tức'),
                'title' => (string) $post->title,
                'url' => website_route('slug.show', $post->slug),
            ];
        }

        $projects = Project::query()
            ->where('is_active', true)
            ->where(function ($q) use ($query, $isEn): void {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('excerpt', 'like', "%{$query}%")
                    ->when($isEn, function ($enQ) use ($query): void {
                        $enQ->orWhere('translations->en->title', 'like', "%{$query}%")
                            ->orWhere('translations->en->excerpt', 'like', "%{$query}%");
                    });
            })
            ->orderBy('sort_order')
            ->limit(2)
            ->get();

        foreach ($projects as $project) {
            $items[] = [
                'badge' => __('Dự án'),
                'title' => (string) $project->title,
                'url' => website_route('slug.show', $project->slug),
            ];
        }

        return response()->json([
            'items' => array_slice($items, 0, 8),
        ]);
    }
}
