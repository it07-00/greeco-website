<?php

namespace Tests\Feature;

use App\Filament\Widgets\CtaClicksBreakdownWidget;
use App\Filament\Widgets\TopViewedPagesWidget;
use App\Filament\Widgets\WebsiteTrafficChartWidget;
use App\Models\User;
use App\Models\WebsiteCtaClick;
use App\Models\WebsitePageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_visits_are_tracked_while_bots_and_admin_are_ignored(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36')
            ->get('/')
            ->assertOk();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')
            ->get('/dao-tao-va-boi-duong?lang=en')
            ->assertOk();

        // Bot should be ignored
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')
            ->get('/lien-he')
            ->assertOk();

        // Admin should be ignored
        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
            ->get('/admin')
            ->assertOk();

        $this->assertSame(2, WebsitePageView::count());

        $homeView = WebsitePageView::where('path', '/')->first();
        $this->assertNotNull($homeView);
        $this->assertSame('vi', $homeView->locale);
        $this->assertSame('desktop', $homeView->device_type);
        $this->assertNotEmpty($homeView->page_title);

        $courseView = WebsitePageView::where('path', '/dao-tao-va-boi-duong')->first();
        $this->assertNotNull($courseView);
        $this->assertSame('en', $courseView->locale);
        $this->assertSame('mobile', $courseView->device_type);
    }

    public function test_cta_click_endpoint_records_clicks_and_dashboard_widgets_display_them(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
            ->get('/')
            ->assertOk();

        $this->post('/analytics/cta', [
            'cta_type' => 'zalo',
            'cta_label' => 'Chat Zalo',
            'target_url' => 'https://zalo.me/0936996390',
            'source_path' => '/dao-tao-va-boi-duong',
            'locale' => 'vi',
        ])->assertNoContent();

        $this->post('/analytics/cta', [
            'cta_type' => 'phone',
            'cta_label' => 'Gọi Hotline',
            'target_url' => 'tel:0936996390',
            'source_path' => '/',
            'locale' => 'vi',
        ])->assertNoContent();

        $this->assertSame(2, WebsiteCtaClick::count());

        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(WebsiteTrafficChartWidget::class)
            ->assertSuccessful();

        Livewire::test(TopViewedPagesWidget::class)
            ->assertSuccessful()
            ->assertSee('Top trang nhiều lượt xem nhất')
            ->call('setPeriod', 'week')
            ->assertSet('period', 'week')
            ->call('setPeriod', 'all')
            ->assertSet('period', 'all');

        Livewire::test(CtaClicksBreakdownWidget::class)
            ->assertSuccessful()
            ->assertSee('Chat Zalo')
            ->assertSee('Gọi Hotline')
            ->assertSee('/dao-tao-va-boi-duong')
            ->call('setPeriod', 'month')
            ->assertSet('period', 'month');
    }
}
