<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Widgets\ActivityChartWidget;
use App\Filament\Widgets\ContentPerformanceWidget;
use App\Filament\Widgets\CoursePerformanceWidget;
use App\Filament\Widgets\CtaClicksBreakdownWidget;
use App\Filament\Widgets\DetailedActivityBreakdownWidget;
use App\Filament\Widgets\LatestContactsWidget;
use App\Filament\Widgets\LatestCourseRegistrationsWidget;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopViewedPagesWidget;
use App\Filament\Widgets\TranslationCoverageWidget;
use App\Filament\Widgets\WebsiteTrafficChartWidget;
use App\Models\EduQuiz\Room;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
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
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<meta name="robots" content="noindex, nofollow">')
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->unsavedChangesAlerts()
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
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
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
                CoursePerformanceWidget::class,
                TranslationCoverageWidget::class,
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
        Table::configureUsing(function (Table $table): void {
            $page = $table->getLivewire();
            if (! $page instanceof ListRecords || Filament::getCurrentPanel()?->getId() !== 'admin') {
                return;
            }

            $table->stackedOnMobile($page::getResource() !== PostResource::class)
                ->paginated([10, 25, 50, 100])
                ->defaultPaginationPageOption(25)
                ->persistSortInSession()
                ->persistColumnsInSession();
        });

        TextColumn::configureUsing(function (TextColumn $column): void {
            if (Filament::getCurrentPanel()?->getId() !== 'admin') {
                return;
            }

            if (in_array($column->getName(), ['id', 'slug', 'updated_at'], true)) {
                $column->toggleable(isToggledHiddenByDefault: true);
            }
            if (in_array($column->getName(), ['title', 'name', 'course.title', 'contact_name'], true)) {
                $column->weight('medium')->wrap();
            }
        });

    }
}
