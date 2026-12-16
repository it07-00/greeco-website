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

    public static function automaticSeo(array $data): array
    {
        $title = $data['title'] ?? null;
        $content = ($data['content_type'] ?? 'text') === 'pdf' ? null : ($data['content'] ?? null);

        return [
            'meta_title' => PostForm::suggestMetaTitle($title),
            'meta_description' => PostForm::suggestMetaDescription($data['excerpt'] ?? null, $content) ?: $title,
            'meta_keywords' => PostForm::suggestMetaKeywords($data['tags'] ?? [], $title),
            'og_image' => $data['thumbnail'] ?? null,
        ];
    }

    public static function usesGeneratedSeo(array $data, string $field, ?string $suggestion): bool
    {
        $value = $data[$field] ?? null;
        if (blank($value) || $value === $suggestion) {
            return true;
        }

        // Older posts joined adjacent HTML blocks before shortening the text.
        if ($field === 'meta_description' && blank($data['excerpt'] ?? null)) {
            $legacy = strip_tags((string) ($data['content'] ?? ''));
            $legacy = trim(preg_replace('/\s+/u', ' ', html_entity_decode($legacy, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            return $value === rtrim(mb_substr($legacy, 0, 155));
        }

        if ($field === 'meta_title') {
            return $value === rtrim(mb_substr((string) ($data['title'] ?? ''), 0, 51)).' | GREECO';
        }

        return false;
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (blank($post->slug) && filled($post->title)) {
                $post->slug = Str::slug($post->title);
            }

            $original = $post->getOriginal();
            $previous = self::automaticSeo($original);
            foreach (self::automaticSeo($post->attributesToArray()) as $field => $value) {
                // A value matching the previous suggestion still follows its source.
                if (blank($post->$field) || (! $post->isDirty($field) && self::usesGeneratedSeo($original, $field, $previous[$field]))) {
                    $post->$field = $value;
                }
            }

            if ($post->exists && $post->isDirty('slug') && ! $post->isDirty('canonical_url')
                && $post->canonical_url === PostForm::suggestCanonicalUrl($original['slug'] ?? null)) {
                $post->canonical_url = null;
            }
        });
    }
}
