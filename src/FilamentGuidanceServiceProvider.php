<?php

namespace OpenSuiteMod\FilamentGuidance;

use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Columns\Column;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use OpenSuiteMod\FilamentGuidance\Console\CheckGuidance;
use OpenSuiteMod\FilamentGuidance\Console\MakeGuide;
use OpenSuiteMod\FilamentGuidance\Livewire\GuideDrawer;

final class FilamentGuidanceServiceProvider extends ServiceProvider
{
    public const ASSET_PACKAGE = 'opensuitemod/suitemod-filament-guidance';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/suitemod-filament-guidance.php', 'suitemod-filament-guidance');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CheckGuidance::class, MakeGuide::class]);
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'suitemod-filament-guidance');

        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'suitemod-filament-guidance');
        Livewire::component('suitemod-guide-drawer', GuideDrawer::class);

        Field::configureUsing(static function (Field $field): void {
            if (FilamentGuidancePlugin::current()?->hasTours()) {
                $field->extraFieldWrapperAttributes(['data-guidance' => 'field:'.$field->getName()], merge: true);
            }
        });
        Column::configureUsing(static function (Column $column): void {
            if (FilamentGuidancePlugin::current()?->hasTours()) {
                $column->extraHeaderAttributes(['data-guidance' => 'column:'.$column->getName()], merge: true);
            }
        });
        Entry::configureUsing(static function (Entry $entry): void {
            if (FilamentGuidancePlugin::current()?->hasTours()) {
                $entry->extraEntryWrapperAttributes(['data-guidance' => 'entry:'.$entry->getName()], merge: true);
            }
        });
        Action::configureUsing(static function (Action $action): void {
            if (FilamentGuidancePlugin::current()?->hasTours()) {
                $action->extraAttributes(static fn (Action $action): array => ['data-guidance' => 'action:'.$action->getName()], merge: true);
            }
        });

        FilamentAsset::register([
            Css::make('filament-guidance', __DIR__.'/../resources/css/filament-guidance.css'),
            AlpineComponent::make('guidance-panel', __DIR__.'/../resources/js/guidance-panel.js'),
            Css::make('driver', __DIR__.'/../resources/driver/driver.css')->loadedOnRequest(),
            Js::make('driver', __DIR__.'/../resources/driver/driver.js')->loadedOnRequest(),
        ], self::ASSET_PACKAGE);

        $this->publishes([
            __DIR__.'/../config/suitemod-filament-guidance.php' => config_path('suitemod-filament-guidance.php'),
        ], 'suitemod-filament-guidance-config');
    }
}
