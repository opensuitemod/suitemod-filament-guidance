<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Resources\Pages\Page as ResourcePage;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;

use function Filament\Support\original_request;

final class DocumentationLinkResolver
{
    public function __construct(private readonly DocumentationRegistry $registry) {}

    public function actionUrl(?string $name): ?string
    {
        $route = $name === null ? null : Route::getRoutes()->getByName($name);
        if ($route === null || ! in_array('GET', $route->methods(), true)) {
            return null;
        }

        try {
            $parameters = in_array('tenant', $route->parameterNames(), true) && Filament::getTenant()
                ? ['tenant' => Filament::getTenant()] : [];
            $url = route($name, $parameters);
        } catch (UrlGenerationException) {
            // Never guess missing record parameters.
            return null;
        }

        $page = $route->getControllerClass();
        if ($page && is_a($page, Page::class, true)) {
            if (is_a($page, ResourcePage::class, true) && ! $page::getResource()::canAccess()) {
                return null;
            }
            if (! $page::canAccess()) {
                return null;
            }
        }

        return $url;
    }

    /** @return array{url: string, label: string, slug: ?string}|null */
    public function current(): ?array
    {
        $actor = Filament::auth()->user();
        if (! $actor instanceof Authenticatable) {
            return null;
        }
        $guide = $this->registry->forRoute(original_request()->route()?->getName(), $actor);
        if ($guide === null && ! $this->registry->hasVisibleGuide($actor)) {
            return null;
        }

        return [
            'url' => HelpCenter::getUrl($guide ? ['guide' => $guide->slug] : []),
            'slug' => $guide?->slug,
            'label' => $guide
                ? __('suitemod-filament-guidance::guidance.context', ['title' => $guide->title])
                : __('suitemod-filament-guidance::guidance.open'),
        ];
    }
}
