<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\User;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PostPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_long_titles_keep_their_meaning_and_legacy_descriptions_are_rebuilt(): void
    {
        $title = 'Kiểm kê khí nhà kính cho doanh nghiệp theo tiêu chuẩn quốc tế';
        $post = Post::create([
            'title' => $title,
            'content' => '<h2>Tổng quan</h2><p>Nội dung.</p><p>Đoạn hai.</p>',
            'meta_description' => 'Tổng quanNội dung.Đoạn hai.',
        ]);
        $this->assertSame($title, $post->meta_title);
        $post->update(['is_published' => true]);
        $this->assertSame('Nội dung. Đoạn hai.', $post->refresh()->meta_description);
    }

    public function test_admin_generates_search_and_social_metadata_and_keeps_the_public_slug(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Hướng dẫn về ESG',
            'slug' => 'huong-dan-esg',
            'content' => '<h2>Giới thiệu</h2><p>Môi trường &amp; xã hội.</p>',
            'is_published' => true,
            'auto_translate_en' => false,
        ])->call('create')->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame('Môi trường & xã hội.', $post->meta_description);
        Livewire::test(EditPost::class, ['record' => $post->slug])
            ->assertSee('Xem trước kết quả tìm kiếm')
            ->fillForm(['title' => 'Tiêu chuẩn ESG', 'excerpt' => 'Tiêu chuẩn mới.', 'tags' => ['ESG', 'ISO']])
            ->call('save')->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame('huong-dan-esg', $post->slug);
        $this->assertSame('ESG, ISO', $post->meta_keywords);
        $this->get($post->publishedUrl())->assertOk()
            ->assertSee('<title>Tiêu chuẩn ESG | GREECO</title>', false)
            ->assertSee('<meta name="description" content="Tiêu chuẩn mới.">', false)
            ->assertSee('<meta property="og:title" content="Tiêu chuẩn ESG | GREECO">', false)
            ->assertSee('<meta name="twitter:description" content="Tiêu chuẩn mới.">', false);
    }

    public function test_automatic_fields_follow_changes_while_custom_fields_are_preserved(): void
    {
        $post = Post::create([
            'title' => 'Phát triển xanh',
            'content' => '<p>Chương một.</p><p>Chương hai.</p>',
            'thumbnail' => 'one.webp',
            'meta_title' => 'Tiêu đề do biên tập viên đặt',
            'canonical_url' => 'https://example.org/source',
            'is_published' => true,
        ]);
        $post->update(['title' => 'Bài mới', 'content' => '<h1>Khí hậu</h1><p>Biến đổi khí hậu.</p>', 'thumbnail' => 'two.webp']);
        $this->assertSame('Tiêu đề do biên tập viên đặt', $post->meta_title);
        $this->assertSame('https://example.org/source', $post->canonical_url);
        $this->assertSame('Biến đổi khí hậu.', $post->meta_description);
        $this->assertSame('two.webp', $post->og_image);
        $page = $this->get($post->publishedUrl())->assertOk();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $page->getContent()));
        $page->assertSee('<h2>Khí hậu</h2>', false)
            ->assertSee('<link rel="canonical" href="https://example.org/source">', false);
        $this->get(route('sitemap'))->assertOk()->assertDontSee($post->slug);
    }

    public function test_sitemap_follows_the_publication_schedule_and_indexing_choice(): void
    {
        $post = Post::create([
            'title' => 'Lịch đăng bài ESG',
            'is_published' => true,
            'is_indexable' => true,
            'published_at' => now()->addHour(),
        ]);
        $this->get(route('sitemap'))->assertOk()->assertDontSee($post->slug);
        $this->travel(2)->hours();
        $this->get(route('sitemap'))->assertOk()->assertSee($post->slug);
        $post->update(['is_indexable' => false]);
        $this->get(route('sitemap'))->assertOk()->assertDontSee($post->slug);
        $this->get($post->publishedUrl())->assertOk()->assertSee('noindex, nofollow');
    }

    public function test_translation_failure_does_not_block_publication(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(GeminiTranslator::class)->shouldReceive('translateFields')->once()
            ->andThrow(new \RuntimeException('Translation unavailable'));

        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Bài tiếng Việt',
            'slug' => 'bai-tieng-viet',
            'is_published' => true,
            'auto_translate_en' => true,
        ])->call('create')->assertHasNoFormErrors()
            ->assertNotified('Bài đã lưu, bản tiếng Anh chưa đầy đủ');

        $this->assertSame('Bài tiếng Việt', Post::published()->sole()->title);
    }

    public function test_publish_and_auto_translate_switches_are_on_by_default(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(GeminiTranslator::class)->shouldReceive('translateFields')->once()
            ->andReturnUsing(fn (array $fields) => array_fill_keys(array_keys($fields), 'Translated'));

        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Bài viết mặc định',
            'slug' => 'bai-viet-mac-dinh',
        ])->call('create')->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertTrue($post->is_published);
        $this->assertTrue($post->auto_translate_en);
    }

    public function test_publication_fills_only_missing_english_fields_and_keeps_the_switch(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(GeminiTranslator::class)->shouldReceive('translateFields')->once()
            ->andReturnUsing(function ($fields) {
                $this->assertArrayNotHasKey('title', $fields);
                $this->assertArrayHasKey('content', $fields);

                return ['title' => 'Ignore', 'content' => '<h2>Overview</h2>'] + array_fill_keys(array_keys($fields), 'English');
            });

        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Bài mới',
            'slug' => 'bai-moi',
            'content' => '<h2>Tổng quan</h2>',
            'translations.en.title' => 'Manual title',
            'auto_translate_en' => true,
            'is_published' => false,
        ])->call('create')->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertTrue($post->auto_translate_en);
        $this->assertTrue(ContentTranslations::isRichContentEmpty($post->translations['en']['content'] ?? null));
        Livewire::test(EditPost::class, ['record' => $post->slug])
            ->fillForm(['is_published' => true])
            ->call('save')->assertHasNoFormErrors()
            ->call('save')->assertHasNoFormErrors();
        $english = $post->refresh()->translations['en'];
        $this->assertSame('Manual title', $english['title']);
        $this->assertStringContainsString('Overview', $english['content']);
    }
}
