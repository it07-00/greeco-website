<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTechnicalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_static_routes_render_core_seo_tags_and_one_h1(): void
    {
        Page::query()->create([
            'title' => 'Giới thiệu về Viện GREECO',
            'slug' => 'gioi-thieu',
            'excerpt' => 'Trang giới thiệu phục vụ kiểm tra SEO.',
            'content' => '<p>Nội dung giới thiệu.</p>',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        $routes = [
            'home',
            'about',
            'team',
            'gallery',
            'capability-profile',
            'library',
            'services.index',
            'services.dao-tao',
            'services.tu-van',
            'services.du-an',
            'services.nghien-cuu',
            'services.hoi-thao',
            'projects.index',
            'posts.index',
            'recruitment.index',
            'qa.index',
            'contact',
        ];

        foreach ($routes as $routeName) {
            $content = $this->get(route($routeName))
                ->assertOk()
                ->getContent();

            $expectedCanonical = preg_replace('/^http:\/\//', 'https://', route($routeName));

            $this->assertMatchesRegularExpression('/<title>[^<]+<\/title>/', $content, $routeName);
            $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]+">/', $content, $routeName);
            $this->assertStringContainsString('<link rel="canonical" href="'.$expectedCanonical.'">', $content, $routeName);
            $this->assertStringContainsString('<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">', $content, $routeName);
            $this->assertSame(1, preg_match_all('/<h1\b/i', $content), $routeName);
        }
    }

    public function test_sitemap_covers_public_static_cms_and_course_urls_without_duplicates(): void
    {
        Page::query()->create([
            'title' => 'Tầm nhìn thử nghiệm',
            'slug' => 'tam-nhin-thu-nghiem',
            'excerpt' => 'Trang tĩnh indexable.',
            'content' => '<p>Nội dung trang.</p>',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        Page::query()->create([
            'title' => 'Giới thiệu',
            'slug' => 'gioi-thieu',
            'excerpt' => 'Trang tĩnh đã có route riêng.',
            'content' => '<p>Nội dung trang.</p>',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        Page::query()->create([
            'title' => 'Không index',
            'slug' => 'khong-index',
            'excerpt' => 'Không xuất hiện trong sitemap.',
            'content' => '<p>Nội dung trang.</p>',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $course = Course::query()->create([
            'title' => 'ISO 9001:2015 cho doanh nghiệp',
            'slug' => 'iso-9001-2015-cho-doanh-nghiep',
            'description' => 'Khóa đào tạo ISO 9001.',
            'price' => 'Liên hệ',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        Course::query()->create([
            'title' => 'Khóa đào tạo nội bộ',
            'slug' => 'khoa-dao-tao-noi-bo',
            'description' => 'Không xuất hiện trong sitemap.',
            'price' => 'Liên hệ',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $post = Post::query()->create([
            'title' => 'Sitemap post updated date',
            'slug' => 'sitemap-post-updated-date',
            'excerpt' => 'Post used to verify sitemap lastmod.',
            'content' => '<p>Post content.</p>',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now()->setDate(2026, 6, 10)->setTime(8, 0),
        ]);

        $post->timestamps = false;
        $post->forceFill([
            'updated_at' => now()->setDate(2026, 6, 18)->setTime(12, 30),
        ])->save();

        $content = $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/xml; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString('<loc>'.route('team').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('services.dao-tao').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('slug.show', $course->slug).'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('slug.show', 'tam-nhin-thu-nghiem').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('slug.show', $post->slug).'</loc>', $content);
        $this->assertStringContainsString('<lastmod>'.$post->updated_at->toAtomString().'</lastmod>', $content);
        $this->assertStringNotContainsString('khong-index', $content);
        $this->assertStringNotContainsString('khoa-dao-tao-noi-bo', $content);
        $this->assertSame(1, substr_count($content, '<loc>'.route('about').'</loc>'));
    }

    public function test_course_detail_uses_admin_seo_fields(): void
    {
        $course = Course::query()->create([
            'title' => 'ISO 14001 nội bộ',
            'slug' => 'iso-14001-noi-bo',
            'description' => 'Mô tả mặc định.',
            'meta_title' => 'Meta khóa ISO 14001',
            'meta_description' => 'Mô tả SEO từ admin cho khóa ISO 14001.',
            'canonical_url' => 'https://greeco.vn/khoa-hoc-iso-14001',
            'og_image' => 'seo/og-images/iso-14001.jpg',
            'price' => 'Liên hệ',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $this->get(route('slug.show', $course->slug))
            ->assertOk()
            ->assertSee('<title>Meta khóa ISO 14001</title>', false)
            ->assertSee('<meta name="description" content="Mô tả SEO từ admin cho khóa ISO 14001.">', false)
            ->assertSee('<link rel="canonical" href="https://greeco.vn/khoa-hoc-iso-14001">', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/seo/og-images/iso-14001.jpg').'">', false);
    }

    public function test_cms_page_route_renders_canonical_and_noindex_when_configured(): void
    {
        $page = Page::query()->create([
            'title' => 'Chính sách thử nghiệm',
            'slug' => 'chinh-sach-thu-nghiem',
            'excerpt' => 'Trang pháp lý nội bộ.',
            'content' => '<p>Nội dung trang.</p>',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $response = $this->get(route('slug.show', $page->slug));
        $expectedCanonical = preg_replace('/^http:\/\//', 'https://', url(route('slug.show', $page->slug, false)));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.$expectedCanonical.'">', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_article_json_ld_is_valid_when_content_contains_quotes(): void
    {
        $post = Post::query()->create([
            'title' => 'Net Zero "A" & ESG',
            'slug' => 'net-zero-a-esg',
            'excerpt' => 'Góc nhìn về "Net Zero" và ESG.',
            'content' => '<p>Nội dung bài viết.</p>',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now(),
        ]);

        $content = $this->get(route('slug.show', $post->slug))
            ->assertOk()
            ->getContent();

        preg_match_all('#<script type="application/ld\+json">\s*(.*?)\s*</script>#s', $content, $matches);

        $this->assertNotEmpty($matches[1]);

        $schemas = collect($matches[1])->map(function (string $json): array {
            $decoded = json_decode($json, true);

            $this->assertIsArray($decoded, json_last_error_msg());

            return $decoded;
        });

        $article = $schemas->firstWhere('@type', 'Article');

        $this->assertSame($post->title, $article['headline']);
    }

    public function test_posts_index_renders_collection_page_item_list_json_ld(): void
    {
        $post = Post::query()->create([
            'title' => 'SEO item list post',
            'slug' => 'seo-item-list-post',
            'excerpt' => 'Excerpt for item list schema.',
            'content' => '<p>Post content.</p>',
            'thumbnail' => 'posts/item-list.jpg',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now()->setDate(2026, 6, 12),
        ]);

        $content = $this->get(route('posts.index'))
            ->assertOk()
            ->getContent();

        preg_match_all('#<script type="application/ld\+json">\s*(.*?)\s*</script>#s', $content, $matches);

        $schemas = collect($matches[1])->map(fn (string $json): array => json_decode($json, true));
        $collectionPage = $schemas->firstWhere('@type', 'CollectionPage');

        $this->assertIsArray($collectionPage);
        $this->assertSame('vi-VN', $collectionPage['inLanguage']);
        $this->assertSame('ItemList', $collectionPage['mainEntity']['@type']);
        $this->assertSame(1, $collectionPage['mainEntity']['numberOfItems']);
        $this->assertSame($post->title, $collectionPage['mainEntity']['itemListElement'][0]['item']['headline']);
        $this->assertSame(route('slug.show', $post->slug), $collectionPage['mainEntity']['itemListElement'][0]['url']);
    }

    public function test_post_detail_renders_complete_article_seo_metadata(): void
    {
        $category = PostCategory::query()->create([
            'name' => 'ESG',
            'slug' => 'esg',
            'is_active' => true,
        ]);

        $post = Post::query()->create([
            'post_category_id' => $category->id,
            'title' => 'Complete article SEO',
            'slug' => 'complete-article-seo',
            'excerpt' => 'Default article excerpt.',
            'content' => '<p>Post content.</p>',
            'meta_title' => 'Complete article SEO title',
            'meta_description' => 'Complete article SEO description.',
            'tags' => ['ESG', 'Net Zero'],
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now()->setDate(2026, 6, 12)->setTime(9, 0),
        ]);

        $content = $this->get(route('slug.show', $post->slug))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="article:published_time" content="'.$post->published_at->toIso8601String().'">', false)
            ->assertSee('<meta property="article:modified_time" content="'.$post->updated_at->toIso8601String().'">', false)
            ->assertSee('<meta property="article:section" content="ESG">', false)
            ->assertSee('<meta property="article:tag" content="ESG">', false)
            ->assertSee('<meta property="article:tag" content="Net Zero">', false)
            ->getContent();

        preg_match_all('#<script type="application/ld\+json">\s*(.*?)\s*</script>#s', $content, $matches);

        $schemas = collect($matches[1])->map(fn (string $json): array => json_decode($json, true));
        $article = $schemas->firstWhere('@type', 'Article');

        $this->assertSame(route('slug.show', $post->slug).'#article', $article['@id']);
        $this->assertSame('vi-VN', $article['inLanguage']);
        $this->assertSame('ESG', $article['articleSection']);
        $this->assertSame('ESG, Net Zero', $article['keywords']);
    }

    public function test_post_detail_has_single_h1(): void
    {
        $category = PostCategory::query()->create([
            'name' => 'Góc nhìn chuyên gia',
            'slug' => 'goc-nhin-chuyen-gia',
            'is_active' => true,
        ]);

        $post = Post::query()->create([
            'post_category_id' => $category->id,
            'title' => 'Một tiêu đề bài viết chuẩn SEO',
            'slug' => 'mot-tieu-de-bai-viet-chuan-seo',
            'excerpt' => 'Tóm tắt bài viết.',
            'content' => '<p>Nội dung bài viết.</p>',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now(),
        ]);

        $content = $this->get(route('slug.show', $post->slug))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, preg_match_all('/<h1\b/i', $content));
        $this->assertStringContainsString('<h1 class="greeco-bc-title">'.e($post->title).'</h1>', $content);
        $this->assertStringContainsString('href="'.e(website_route('posts.index', ['category' => $category->slug])).'" class="greeco-bc-cat-pill"', $content);
        $this->assertMatchesRegularExpression('~class="greeco-bc-cat-pill">\s*'.preg_quote(e($category->name), '~').'\s*</a>~u', $content);
    }

    public function test_post_detail_meta_uses_compact_items_without_pipe_separator(): void
    {
        $category = PostCategory::query()->create([
            'name' => 'Tin tức & Sự kiện',
            'slug' => 'tin-tuc-su-kien',
            'is_active' => true,
        ]);

        $post = Post::query()->create([
            'post_category_id' => $category->id,
            'title' => 'Bài viết có meta gọn',
            'slug' => 'bai-viet-co-meta-gon',
            'excerpt' => 'Tóm tắt bài viết.',
            'content' => '<p>Nội dung bài viết.</p>',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now()->setDate(2026, 6, 15),
        ]);

        $content = $this->get(route('slug.show', $post->slug))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('class="greeco-bc-meta-bar"', $content);
        $this->assertSame(2, substr_count($content, 'class="greeco-bc-meta-item"'));
        $this->assertStringContainsString('datetime="2026-06-15"', $content);
        $this->assertStringNotContainsString('<span class="mx-2">|</span>', $content);
    }

    public function test_default_route_renders_default_site_og_image(): void
    {
        $content = $this->get(route('home'))
            ->assertOk()
            ->getContent();

        $expectedOgImage = setting('og_image')
            ? asset('storage/'.setting('og_image'))
            : asset('assets/images/og-default.jpg');

        $this->assertStringContainsString('<meta property="og:image" content="'.$expectedOgImage.'">', $content);
        $this->assertStringNotContainsString('<meta property="og:image" content="'.asset('assets/images/logo-greeco.png').'">', $content);
    }

    public function test_custom_site_og_image_setting_is_rendered(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'og_image'],
            ['value' => 'settings/custom-og.jpg', 'type' => 'image', 'group' => 'seo']
        );
        Setting::clearCache();

        $content = $this->get(route('home'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<meta property="og:image" content="'.asset('storage/settings/custom-og.jpg').'">', $content);
    }
}
