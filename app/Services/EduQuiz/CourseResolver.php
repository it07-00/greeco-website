<?php

namespace App\Services\EduQuiz;

use App\Models\Course;
use Illuminate\Support\Str;

class CourseResolver
{
    public function findByTitle(string $title): ?Course
    {
        $normalized = mb_strtolower($title);
        $slug = Str::slug($title);

        return Course::query()
            ->where('title', $title)
            ->when($slug !== '', fn ($query) => $query->orWhere('slug', $slug))
            ->get(['id', 'title', 'slug'])
            ->first(fn (Course $course) => mb_strtolower($course->title) === $normalized || ($slug !== '' && $course->slug === $slug));
    }

    public function resolveOrCreate(string $title): Course
    {
        return $this->findByTitle($title) ?? $this->createInternal($title);
    }

    public function createInternal(string $title, ?string $description = null): Course
    {
        $base = Str::slug($title) ?: 'khoa-dao-tao';
        $slug = $base;
        $suffix = 2;
        while (Course::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return Course::create([
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
            'price' => 'Liên hệ',
            'is_active' => false,
            'is_indexable' => false,
        ]);
    }
}
