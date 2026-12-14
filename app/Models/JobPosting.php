<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JobPosting extends Model
{
    protected $fillable = [
        'title',
        'title_en',
        'slug',
        'status',
        'quantity',
        'deadline',
        'salary',
        'work_type',
        'experience',
        'gender',
        'education',
        'department',
        'location',
        'description',
        'requirements',
        'benefits',
        'application_form_url',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobPosting $job): void {
            if (blank($job->slug)) {
                $base = Str::slug($job->title) ?: 'vi-tri-tuyen-dung';
                $slug = $base;
                $counter = 2;

                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $counter;
                    $counter++;
                }

                $job->slug = $slug;
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function isOpen(): bool
    {
        if ($this->status !== 'open') {
            return false;
        }

        if ($this->deadline && $this->deadline->endOfDay()->isPast()) {
            return false;
        }

        return true;
    }

    public function displayTitle(): string
    {
        if (app()->getLocale() === 'en' && filled($this->title_en)) {
            return $this->title_en;
        }

        return $this->title;
    }
}
