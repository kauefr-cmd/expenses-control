<?php

namespace App\Providers\Filament;

use App\Filament\Expenses\NavigationGroup;
use App\Filament\Expenses\Pages\Auth\Register;
use App\Filament\Expenses\Pages\Dashboard;
use App\Filament\Expenses\Widgets\BudgetUsage;
use App\Filament\Expenses\Widgets\ExpensesByCategory;
use App\Filament\Expenses\Widgets\MonthlyEvolution;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Http\Controllers\ShowReceiptController;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class ExpensesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('expenses')
            ->path('expenses')
            ->brandName('Finance Control')
            ->login()
            ->registration(Register::isEnabled() ? Register::class : null)
            ->passwordReset()
            ->profile(isSimple: false)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): View => view('filament.expenses.mobile-tables'))
            ->discoverResources(in: app_path('Filament/Expenses/Resources'), for: 'App\Filament\Expenses\Resources')
            ->discoverPages(in: app_path('Filament/Expenses/Pages'), for: 'App\Filament\Expenses\Pages')
            ->navigationGroups(NavigationGroup::class)
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Expenses/Widgets'), for: 'App\Filament\Expenses\Widgets')
            ->widgets([
                StatsOverview::class,
                BudgetUsage::class,
                UpcomingExpenses::class,
                ExpensesByCategory::class,
                MonthlyEvolution::class,
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('receipts/{type}/{expense}/comprovante', ShowReceiptController::class)
                    ->whereIn('type', array_keys(ShowReceiptController::MODELS))
                    ->whereNumber('expense')
                    ->name('receipts.show');
            })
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
}
