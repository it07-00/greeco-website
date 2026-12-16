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

    public function test_switch_is_off_by_default(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(GeminiTranslator::class)->shouldNotReceive('translateFields');

        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Không dịch',
            'slug' => 'khong-dich',
            'is_published' => true,
        ])->call('create')->assertHasNoFormErrors();

        $this->assertFalse(Post::sole()->auto_translate_en);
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
