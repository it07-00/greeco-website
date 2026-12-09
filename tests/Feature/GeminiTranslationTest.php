<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Models\Course;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class GeminiTranslationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.api_keys' => [],
            'services.gemini.model' => 'gemini-4-hydrogen',
            'services.gemini.fallback_models' => [],
            'services.gemini.timeout' => 30,
        ]);
    }

    public function test_translates_plain_html_tags_and_curriculum_fields(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'title' => 'ESG & Carbon Inventory Training',
                                        'content' => '<h2>Overview</h2><p>GREECO provides <strong>ISO 14064</strong> training.</p>',
                                        'tags' => ['ESG', 'Carbon'],
                                        'curriculum' => [
                                            [
                                                'title' => 'Chapter 1: Introduction',
                                                'lessons' => [
                                                    ['title' => 'Lesson 1: GHG Scope 1-2-3', 'duration' => '45 mins'],
                                                ],
                                            ],
                                        ],
                                    ], JSON_UNESCAPED_UNICODE),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $translator = app(GeminiTranslator::class);

        $result = $translator->translateFields([
            'title' => 'Đào tạo ESG & Kiểm kê khí nhà kính',
            'content' => '<h2>Tổng quan</h2><p>GREECO cung cấp đào tạo <strong>ISO 14064</strong>.</p>',
            'tags' => ['ESG', 'Carbon'],
            'curriculum' => [
                'uuid-chapter-1' => [
                    'title' => 'Chương 1: Tổng quan',
                    'lessons' => [
                        'uuid-lesson-1' => ['title' => 'Bài 1: Phạm vi 1-2-3', 'duration' => '45 phút'],
                    ],
                ],
            ],
            'empty_field' => '',
        ], 'vi', 'en', 'Course');

        Http::assertSent(function ($request) {
            return $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && str_contains($request->url(), 'gemini-4-hydrogen:generateContent');
        });

        $this->assertSame('ESG & Carbon Inventory Training', $result['title']);
        $this->assertSame('<h2>Overview</h2><p>GREECO provides <strong>ISO 14064</strong> training.</p>', $result['content']);
        $this->assertSame(['ESG', 'Carbon'], $result['tags']);
        $this->assertSame('Chapter 1: Introduction', $result['curriculum'][0]['title']);
        $this->assertSame('45 mins', $result['curriculum'][0]['lessons'][0]['duration']);
        $this->assertArrayNotHasKey('empty_field', $result);
    }

    public function test_throws_clear_error_when_api_key_missing(): void
    {
        config(['services.gemini.api_key' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('GEMINI_API_KEY');

        app(GeminiTranslator::class)->translateText('Xin chào');
    }

    public function test_throws_clear_error_on_rate_limit(): void
    {
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Resource exhausted']], 429),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('429');

        app(GeminiTranslator::class)->translateText('Xin chào');
    }

    public function test_bulk_translate_command_translates_missing_fields_and_respects_existing(): void
    {
        Post::query()->delete();
        Course::query()->delete();
        Setting::query()->delete();

        $post = Post::create([
            'title' => 'Hội thảo Kinh tế Xanh',
            'slug' => 'hoi-thao-kinh-te-xanh',
            'excerpt' => 'Sự kiện thường niên của GREECO.',
            'translations' => [
                'en' => [
                    'title' => 'Existing English Title',
                ],
            ],
        ]);

        $course = Course::create([
            'title' => 'Khóa học Kiểm kê Carbon',
            'slug' => 'khoa-hoc-kiem-ke-carbon',
            'description' => 'Hướng dẫn thực hành theo ISO 14064.',
            'price' => 'Liên hệ',
        ]);

        $setting = Setting::create([
            'key' => 'site_name',
            'value' => 'Viện Nghiên cứu và Phát triển Kinh tế Xanh',
            'type' => 'text',
            'group' => 'general',
        ]);

        $phoneSetting = Setting::create([
            'key' => 'phone',
            'value' => '0901234567',
            'type' => 'text',
            'group' => 'contact',
        ]);

        Http::fake([
            '*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'excerpt' => 'Annual event by GREECO.',
                        ])]]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'title' => 'Carbon Inventory Course',
                            'description' => 'Practical guide based on ISO 14064.',
                            'price' => 'Contact us',
                        ])]]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'text' => 'Institute for Green Economy Research and Development',
                        ])]]],
                    ]],
                ], 200),
        ]);

        $this->artisan('content:translate', ['--model' => ['Post', 'Course', 'Setting']])
            ->assertExitCode(0);

        $post->refresh();
        $course->refresh();
        $setting->refresh();
        $phoneSetting->refresh();

        // Existing title was preserved, missing excerpt was translated
        $this->assertSame('Existing English Title', $post->translations['en']['title']);
        $this->assertSame('Annual event by GREECO.', $post->translations['en']['excerpt']);

        // Course translated cleanly
        $this->assertSame('Carbon Inventory Course', $course->translations['en']['title']);
        $this->assertSame('Contact us', $course->translations['en']['price']);

        // Translatable setting translated, phone skipped
        $this->assertSame('Institute for Green Economy Research and Development', $setting->value_en);
        $this->assertNull($phoneSetting->value_en);
    }

    public function test_bulk_translate_command_dry_run_makes_no_http_calls(): void
    {
        Post::create([
            'title' => 'Bài viết thử nghiệm',
            'slug' => 'bai-viet-thu-nghiem',
        ]);

        Http::fake();

        $this->artisan('content:translate', ['--model' => ['Post'], '--dry-run' => true])
            ->assertExitCode(0);

        Http::assertNothingSent();
    }

    public function test_translation_progress_and_translatable_setting_helpers(): void
    {
        $service = Service::create([
            'name' => 'Tư vấn ESG',
            'slug' => 'tu-van-esg',
            'short_description' => 'Mô tả ngắn về dịch vụ ESG',
            'translations' => [
                'en' => [
                    'name' => 'ESG Consulting',
                ],
            ],
        ]);

        $progress = ContentTranslations::translationProgress($service, 'Service');
        $this->assertSame(['translated' => 1, 'total' => 2], $progress);

        $service->translations = [
            'en' => [
                'name' => 'ESG Consulting',
                'short_description' => 'Short description about ESG service',
            ],
        ];
        $this->assertSame(['translated' => 2, 'total' => 2], ContentTranslations::translationProgress($service, 'Service'));

        $textSetting = new Setting(['key' => 'site_name', 'type' => 'text', 'value' => 'Viện Kinh tế Xanh']);
        $phoneSetting = new Setting(['key' => 'phone', 'type' => 'text', 'value' => '0901234567']);
        $urlSetting = new Setting(['key' => 'custom_link', 'type' => 'text', 'value' => 'https://greeco.vn']);
        $countSetting = new Setting(['key' => 'journey_box2_count', 'type' => 'text', 'value' => '500+']);
        $imageSetting = new Setting(['key' => 'logo_dark', 'type' => 'image', 'value' => 'settings/logo.png']);

        $this->assertTrue(ContentTranslations::isTranslatableSetting($textSetting));
        $this->assertFalse(ContentTranslations::isTranslatableSetting($phoneSetting));
        $this->assertFalse(ContentTranslations::isTranslatableSetting($urlSetting));
        $this->assertFalse(ContentTranslations::isTranslatableSetting($countSetting));
        $this->assertFalse(ContentTranslations::isTranslatableSetting($imageSetting));
    }

    public function test_filament_admin_tables_and_forms_render_translation_controls(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $post = Post::create([
            'title' => 'Tin tức kinh tế xanh',
            'slug' => 'tin-tuc-kinh-te-xanh',
            'excerpt' => 'Tóm tắt tin tức',
        ]);

        $service = Service::create([
            'name' => 'Dịch vụ kiểm kê carbon',
            'slug' => 'dich-vu-kiem-ke-carbon',
            'short_description' => 'Mô tả ngắn dịch vụ',
        ]);

        $setting = Setting::create([
            'key' => 'site_name',
            'value' => 'Viện Kinh tế Xanh',
            'type' => 'text',
            'group' => 'general',
        ]);

        Livewire::test(ListPosts::class)
            ->assertSuccessful()
            ->assertSee('Tiếng Anh (EN)')
            ->assertSee('Chưa dịch');

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Dịch tự động AI (VI → EN)');

        Livewire::test(ListServices::class)
            ->assertSuccessful()
            ->assertSee('Tiếng Anh (EN)');

        Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Dịch tự động AI (VI → EN)');

        Livewire::test(ListSettings::class)
            ->assertSuccessful()
            ->assertSee('Tiếng Anh (EN)');

        Livewire::test(EditSetting::class, ['record' => $setting->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Dịch tự động AI (VI → EN)');
    }

    public function test_edit_post_ai_translate_action_translates_content_and_saves(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $post = Post::create([
            'title' => 'Tin tức kinh tế xanh',
            'slug' => 'tin-tuc-kinh-te-xanh-ai',
            'excerpt' => 'Tóm tắt tin tức',
            'content' => '<h2>Giới thiệu</h2><p>Nội dung bài viết về <strong>GREECO</strong>.</p>',
            'content_type' => 'text',
            'is_published' => true,
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'title' => 'Green Economy News',
                        'excerpt' => 'News summary',
                        'content' => '<h2>Introduction</h2><p>Article content about <strong>GREECO</strong>.</p>',
                        'meta_title' => 'Green Economy News | GREECO',
                        'meta_description' => 'News summary',
                        'meta_keywords' => 'Green Economy, GREECO',
                    ])]]],
                ]],
            ], 200),
        ]);

        $component = Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->callAction(TestAction::make('translate_en_missing')->schemaComponent('translations_en_section', schema: 'form'))
            ->assertNotified();

        $data = $component->get('data');
        $this->assertSame('Green Economy News', data_get($data, 'translations.en.title'));
        $this->assertStringContainsString(
            'Article content about <strong>GREECO</strong>.',
            ContentTranslations::richContentToHtml(data_get($data, 'translations.en.content')),
        );

        $component->call('save')->assertHasNoFormErrors();

        $post->refresh();
        $this->assertStringContainsString('<h2>Introduction</h2>', $post->translations['en']['content']);
        $this->assertStringContainsString('Article content about <strong>GREECO</strong>.', $post->translations['en']['content']);

        // Verify frontend renders the translated post content at ?lang=en
        $this->get('/tin-tuc-kinh-te-xanh-ai?lang=en')
            ->assertOk()
            ->assertSee('Green Economy News')
            ->assertSee('Article content about', false);
    }

    public function test_rotates_and_fails_over_across_multiple_api_keys_on_429(): void
    {
        config([
            'services.gemini.api_key' => 'key-primary, key-extra',
            'services.gemini.api_keys' => ['key-1', 'key-2', 'key-primary'],
        ]);

        $translator = app(GeminiTranslator::class);
        $this->assertSame(['key-1', 'key-2', 'key-primary', 'key-extra'], $translator->getApiKeys());

        Http::fake([
            '*' => Http::sequence()
                ->push(['error' => ['message' => 'Quota exceeded']], 429)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode(['text' => 'Green Economy'])]]],
                    ]],
                ], 200),
        ]);

        $translated = $translator->translateText('Kinh tế xanh');

        $this->assertSame('Green Economy', $translated);
        Http::assertSentCount(2);
    }

    public function test_falls_back_to_next_model_when_all_keys_hit_429_on_primary_model(): void
    {
        config([
            'services.gemini.api_key' => 'key-1,key-2',
            'services.gemini.api_keys' => [],
            'services.gemini.model' => 'gemini-4-hydrogen',
            'services.gemini.fallback_models' => ['gemini-3.5-flash-lite', 'gemini-3.5-flash'],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent' => Http::response(
                ['error' => ['message' => 'Quota exceeded']],
                429,
            ),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['text' => 'Sustainable Development'])]]],
                ]],
            ], 200),
        ]);

        $translated = app(GeminiTranslator::class)->translateText('Phát triển bền vững');

        $this->assertSame('Sustainable Development', $translated);
        Http::assertSentCount(3); // 2 keys on gemini-4-hydrogen + 1 key on gemini-3.5-flash-lite
    }
}
