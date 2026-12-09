<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Post;
use App\Models\Setting;
use App\Services\GeminiTranslator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            'services.gemini.model' => 'gemini-4-hydrogen',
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
}
