<?php

namespace OpenSuiteMod\FilamentGuidance\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationLinkResolver;
use OpenSuiteMod\FilamentGuidance\Support\Release;
use OpenSuiteMod\FilamentGuidance\Support\ReleaseCatalog;

class WhatsNew extends Page
{
    protected string $view = 'suitemod-filament-guidance::pages.whats-new';

    protected static ?string $slug = 'whats-new';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    public function getTitle(): string
    {
        return __('suitemod-filament-guidance::guidance.news');
    }

    public function getSubheading(): string
    {
        return __('suitemod-filament-guidance::guidance.changes', [
            'product' => FilamentGuidancePlugin::current()?->getProductName(),
        ]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        $actor = Filament::auth()->user();

        return $actor instanceof Authenticatable
            && app(ReleaseCatalog::class)->visibleTo($actor)->isNotEmpty();
    }

    /** @return Collection<int, Release> */
    public function releases(): Collection
    {
        $actor = Filament::auth()->user();
        abort_unless($actor instanceof Authenticatable, 403);

        return app(ReleaseCatalog::class)->visibleTo($actor);
    }

    public function actionUrl(Release $release): ?string
    {
        return app(DocumentationLinkResolver::class)->actionUrl($release->actionRoute);
    }
}
