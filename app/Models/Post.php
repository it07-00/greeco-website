<?php

namespace App\Models;

use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;
    use HasTranslations;

    protected $fillable = [
        'post_category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'content_type',
        'pdf_path',
        'pdf_layout',
        'pdf_viewer_type',
        'thumbnail',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'tags',
        'canonical_url',
        'og_image',
        'is_featured',
        'is_indexable',
        'is_published',
        'auto_translate_en',
        'views_count',
        'published_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_indexable' => 'boolean',
        'is_published' => 'boolean',
        'auto_translate_en' => 'boolean',
        'views_count' => 'integer',
        'published_at' => 'datetime',
        'tags' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function publishedUrl(): ?string
    {
        if (! $this->is_published || $this->published_at?->isFuture()) {
            return null;
        }

        return route('slug.show', ['slug' => $this->slug]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function slug(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => Str::slug($value ?? ''),
        );
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (blank($post->slug) && filled($post->title)) {
                $post->slug = Str::slug($post->title);
            }

            if (blank($post->meta_title) && filled($post->title)) {
                $post->meta_title = PostForm::suggestMetaTitle($post->title);
            }

            if (blank($post->meta_description)) {
                $post->meta_description = PostForm::suggestMetaDescription($post->excerpt, $post->content);
            }

            if (blank($post->meta_keywords)) {
                $post->meta_keywords = PostForm::suggestMetaKeywords($post->tags, $post->title);
            }

            if (blank($post->og_image) && filled($post->thumbnail)) {
                $post->og_image = $post->thumbnail;
            }
        });
    }
}
