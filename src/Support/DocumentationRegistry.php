<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

final class DocumentationRegistry
{
    /** @return Collection<int, DocumentationGuide> */
    public function all(): Collection
    {
        return $this->fromProviders(FilamentGuidancePlugin::current()?->getProviders() ?? []);
    }

    /** Inventory for tooling only. Never use this collection for user-facing content. */
    public function allRegistered(): Collection
    {
        $original = Filament::getCurrentPanel();
        $guides = collect();
        try {
            foreach (Filament::getPanels() as $panel) {
                if (! $panel->hasPlugin('suitemod-filament-guidance')) {
                    continue;
                }
                Filament::setCurrentPanel($panel);
                $guides->push(...$this->all());
            }
        } finally {
            Filament::setCurrentPanel($original);
        }

        return $guides;
    }

    private function fromProviders(array $providers): Collection
    {
        $guides = [];
        foreach ($providers as $provider) {
            $resolved = is_string($provider) ? app($provider) : $provider;
            if (! $resolved instanceof DocumentationProvider) {
                throw new InvalidArgumentException('Every help provider must implement '.DocumentationProvider::class.'.');
            }

            foreach ($resolved->guides() as $guide) {
                $this->validateGuide($guide);
                if (isset($guides[$guide->slug])) {
                    throw new InvalidArgumentException("Duplicate documentation guide slug [{$guide->slug}].");
                }
                $guides[$guide->slug] = $guide;
            }
        }

        $categories = config('suitemod-filament-guidance.category_order', []);
        $categoryOrder = is_array($categories) ? array_values($categories) : [];

        return collect($guides)->sortBy(function (DocumentationGuide $guide) use ($categoryOrder): array {
            $position = array_search($guide->category, $categoryOrder, true);

            return [$position === false ? count($categoryOrder) : $position, $guide->sort, $guide->title];
        })->values();
    }

    private function validateGuide(mixed $guide): void
    {
        if (! $guide instanceof DocumentationGuide || ! preg_match('/^[a-z0-9][a-z0-9_-]*$/D', $guide->slug)) {
            throw new InvalidArgumentException('Providers must return guides with stable lowercase slugs.');
        }
    }

    /** @return Collection<int, DocumentationGuide> */
    public function visibleTo(Authenticatable $actor): Collection
    {
        return $this->visibleGuides($actor)->values()->collect();
    }

    /** @return Collection<int, DocumentationGuide> */
    public function search(Authenticatable $actor, string $query): Collection
    {
        $guides = $this->visibleTo($actor);
        $query = Str::lower(Str::squish(mb_substr($query, 0, 160)));
        if ($query === '') {
            return $guides;
        }

        $terms = explode(' ', $query);

        return $guides->map(fn (DocumentationGuide $guide) => [
            'guide' => $guide,
            'rank' => $guide->searchRank($terms),
        ])->whereNotNull('rank')->sortBy('rank')->pluck('guide');
    }

    public function hasVisibleGuide(Authenticatable $actor): bool
    {
        return $this->visibleGuides($actor)->isNotEmpty();
    }

    public function findVisible(string $slug, Authenticatable $actor): ?DocumentationGuide
    {
        return $this->visibleGuides($actor, fn (DocumentationGuide $guide): bool => $guide->slug === $slug)->first();
    }

    public function forRoute(?string $routeName, Authenticatable $actor): ?DocumentationGuide
    {
        return $this->visibleGuides($actor, fn (DocumentationGuide $guide): bool => $guide->matchesRoute($routeName))->first();
    }

    /** @return array{?DocumentationGuide, list<array{target: string, title: string, description: string, advanceOn: ?string, deferred: bool, nextRoute: ?string}>} */
    public function context(string $slug, ?string $route, Authenticatable $actor): array
    {
        $plugin = FilamentGuidancePlugin::current();
        $current = $plugin?->guideActor($actor);
        if ($plugin === null || $current === null) {
            return [null, []];
        }

        $guide = $this->authorizedGuides($plugin, $current, fn (DocumentationGuide $guide): bool => $guide->slug === $slug)->first();
        if (! $plugin->hasTours() || ! $guide?->matchesRoute($route)) {
            return [$guide, []];
        }

        $steps = [];
        foreach (array_keys($guide->tours) as $pattern) {
            if (! Str::is($pattern, $route)) {
                continue;
            }
            foreach ($guide->tourSteps($pattern) as $step) {
                if ($step->when === null || ($step->when)($current)) {
                    $steps[] = [
                        'target' => $step->target, 'title' => $step->title, 'description' => $step->description,
                        'advanceOn' => $step->advanceOn, 'deferred' => $step->deferred, 'nextRoute' => $step->nextRoute,
                    ];
                }
            }
            break;
        }

        return [$guide, $steps];
    }

    /** Check only matching guides and stop at the first result for header and menu links. */
    private function visibleGuides(Authenticatable $actor, ?Closure $matches = null): LazyCollection
    {
        $plugin = FilamentGuidancePlugin::current();
        if ($plugin === null || ($current = $plugin->guideActor($actor)) === null) {
            return LazyCollection::empty();
        }

        return $this->authorizedGuides($plugin, $current, $matches);
    }

    /** @return LazyCollection<int, DocumentationGuide> */
    private function authorizedGuides(FilamentGuidancePlugin $plugin, Authenticatable $current, ?Closure $matches): LazyCollection
    {
        $visibility = $plugin->getVisibility();

        return $this->fromProviders($plugin->getProviders($current))->lazy()
            ->filter(fn (DocumentationGuide $guide): bool => ($matches === null || $matches($guide))
                && $visibility->visible($guide, $current));
    }

    /** @return list<string> */
    public function invalidActionRoutes(): array
    {
        return $this->all()->pluck('actionRoute')->filter()->reject(
            fn (string $routeName): bool => Route::has($routeName),
        )->values()->all();
    }
}
