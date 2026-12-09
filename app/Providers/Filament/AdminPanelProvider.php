<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\ActivityChartWidget;
use App\Filament\Widgets\ContentPerformanceWidget;
use App\Filament\Widgets\CtaClicksBreakdownWidget;
use App\Filament\Widgets\DetailedActivityBreakdownWidget;
use App\Filament\Widgets\LatestContactsWidget;
use App\Filament\Widgets\LatestCourseRegistrationsWidget;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopViewedPagesWidget;
use App\Filament\Widgets\TranslationCoverageWidget;
use App\Filament\Widgets\WebsiteTrafficChartWidget;
use App\Models\EduQuiz\Room;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->brandName('GREECO Admin')
            ->favicon(asset('assets/images/logo-emblem-cropped.png'))
            ->font('Outfit')
            ->sidebarCollapsibleOnDesktop()
            ->navigationItems([
                NavigationItem::make('Quản lý trắc nghiệm')
                    ->url(fn () => route('eduquiz.staff.index'))
                    ->icon('heroicon-o-academic-cap')
                    ->badge(function (): ?string {
                        $open = Room::whereNull('finished_at')->count();

                        return $open > 0 ? (string) $open : null;
                    }, color: 'success'),
            ])
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                StatsOverview::class,
                WebsiteTrafficChartWidget::class,
                TopViewedPagesWidget::class,
                CtaClicksBreakdownWidget::class,
                DetailedActivityBreakdownWidget::class,
                ActivityChartWidget::class,
                LatestCourseRegistrationsWidget::class,
                LatestContactsWidget::class,
                ContentPerformanceWidget::class,
                TranslationCoverageWidget::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::HEAD_END,
            fn (): string => '<link rel="stylesheet" href="' . asset('assets/fonts/fontawesome6/css/all.min.css') . '">',
        );
    }
}
