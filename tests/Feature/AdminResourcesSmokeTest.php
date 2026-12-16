<?php

namespace Tests\Feature;

use App\Filament\Widgets\ContentPerformanceWidget;
use App\Filament\Widgets\CoursePerformanceWidget;
use App\Filament\Widgets\LatestContactsWidget;
use App\Filament\Widgets\LatestCourseRegistrationsWidget;
use App\Filament\Widgets\TranslationCoverageWidget;
use App\Models\Contact;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminResourcesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_filament_admin_pages_render_without_errors(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $adminRoutes = [];

        foreach (app('router')->getRoutes() as $route) {
            $uri = '/'.ltrim($route->uri(), '/');

            if (str_starts_with($uri, '/admin')
                && in_array('GET', $route->methods(), true)
                && ! str_contains($uri, '{')
                && ! str_contains($uri, 'logout')
                && ! str_contains($uri, 'login')
                && ! str_contains($uri, 'export')) {
                $adminRoutes[] = $uri;
            }
        }

        $adminRoutes = array_values(array_unique($adminRoutes));
        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $uri) {
            $response = $this->get($uri);
            $this->assertSame(
                200,
                $response->getStatusCode(),
                "Admin route [{$uri}] returned HTTP {$response->getStatusCode()} instead of 200.",
            );
        }
    }

    public function test_upgraded_dashboard_widgets_render_with_real_data(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $course = Course::create([
            'title' => 'Đào tạo Kiểm kê Khí nhà kính ISO 14064',
            'slug' => 'dao-tao-kiem-ke-khi-nha-kinh-dashboard',
            'price' => 'Liên hệ',
            'is_active' => true,
        ]);

        CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-DASH-001',
            'company_name' => 'Công ty Xanh',
            'company_address' => 'TP. Hồ Chí Minh',
            'tax_code' => '0312345678',
            'contact_name' => 'Nguyễn Văn A',
            'contact_email' => 'a@example.com',
            'contact_phone' => '0901234567',
            'invoice_email' => 'invoice@example.com',
            'attendee_count' => 3,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        Contact::create([
            'name' => 'Trần Thị B',
            'email' => 'b@example.com',
            'phone' => '0912345678',
            'subject' => 'Tư vấn ESG doanh nghiệp',
            'message' => 'Cần tư vấn báo cáo ESG.',
            'is_read' => false,
        ]);

        Post::create([
            'title' => 'Xu hướng Tín chỉ Carbon 2026',
            'slug' => 'xu-huong-tin-chi-carbon-2026',
            'views_count' => 420,
            'is_published' => true,
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Đăng ký khóa học gần đây')
            ->assertSee('Liên hệ &amp; Yêu cầu tư vấn gần đây', false)
            ->assertSee('Top 5 Bài viết xem nhiều nhất')
            ->assertSee('Top 5 Khóa học đăng ký nhiều nhất')
            ->assertSee('Tiến độ Song ngữ Việt / Anh (AI Gemini)');

        Livewire::test(LatestCourseRegistrationsWidget::class)
            ->assertSuccessful()
            ->assertSee('Nguyễn Văn A');

        Livewire::test(LatestContactsWidget::class)
            ->assertSuccessful()
            ->assertSee('Trần Thị B');

        Livewire::test(ContentPerformanceWidget::class)
            ->assertSuccessful()
            ->assertSee('Xu hướng Tín chỉ Carbon 2026')
            ->assertSee('420 xem');

        Livewire::test(CoursePerformanceWidget::class)
            ->assertSuccessful()
            ->assertSee('Đào tạo Kiểm kê Khí nhà kính ISO 14064');

        Livewire::test(TranslationCoverageWidget::class)
            ->assertSuccessful()
            ->assertSee('Khóa học')
            ->assertSee('Bài viết');
    }
}
