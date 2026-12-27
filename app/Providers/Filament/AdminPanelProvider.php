<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\DashboardWidget;
use App\Http\Middleware\SetLocale;
use App\Settings\AppSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $dateFormat = 'l, d.m.Y';
        $dateTimeFormat = $dateFormat . ' - H:i';

        Table::configureUsing(fn (Table $table) => $table
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([5, 10, 25, 50, 100])
            ->defaultDateTimeDisplayFormat($dateTimeFormat)
            ->defaultDateDisplayFormat($dateFormat)
            ->defaultCurrency(config('app.currency'))
            ->deferFilters(false));
        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateTimeDisplayFormat($dateTimeFormat)
            ->defaultDateDisplayFormat($dateFormat));
        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker->displayFormat($dateTimeFormat));

        return $panel
            ->default()
            ->id('admin')
            ->plugin(FilamentSigCalendarProvider::plugin())
            ->path('admin')
            ->colors([
                'primary' => Color::generateV3Palette("#d47f2f"),
            ])
            ->brandLogo(app(AppSettings::class)->logoUrl())
            ->favicon(asset('images/favicon.png'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->widgets([
                DashboardWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
//            ->breadcrumbs(false)
            ->userMenuItems([
                Action::make('leaveAdmin')
                        ->label(__("Leave Admin Interface"))
                        ->url(fn (): string => "/")
                        ->icon('heroicon-m-cog-8-tooth'),
            ])
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ;
    }
}
