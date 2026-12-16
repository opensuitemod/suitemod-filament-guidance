<?php

namespace OpenSuiteMod\FilamentGuidance;

use Closure;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\View\Factory;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationVisibility;
use OpenSuiteMod\FilamentGuidance\Contracts\ReleaseVisibility;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;
use OpenSuiteMod\FilamentGuidance\Pages\WhatsNew;
use OpenSuiteMod\FilamentGuidance\Support\AllowAllReleaseVisibility;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationLinkResolver;
use OpenSuiteMod\FilamentGuidance\Support\UnrestrictedGuides;

final class FilamentGuidancePlugin implements Plugin
{
    private array $guideProviders = [];

    private string $visibilityClass = UnrestrictedGuides::class;

    private ?Closure $resolveGuideActor = null;

    private string $releaseVisibilityClass = AllowAllReleaseVisibility::class;

    private array $releaseFeeds = [];

    private ?string $product = null;

    private bool $toursEnabled = false;

    private array $workflows = [];

    /** Map each exact page route to a list of expected task headings. */
    public function workflows(array $workflows): static
    {
        foreach ($workflows as $route => $headings) {
            if (! is_string($route) || ! is_array($headings) || ! $headings
                || array_any($headings, fn ($heading) => ! is_string($heading) || blank($heading))) {
                throw new \InvalidArgumentException('Each workflow needs a route and nonempty task headings.');
            }
            $this->workflows[$route] = array_values(array_unique([...($this->workflows[$route] ?? []), ...$headings]));
        }

        return $this;
    }

    /** @return array<string, list<string>> */
    public function getWorkflows(): array
    {
        return $this->workflows;
    }

    public function tours(bool $enabled = true): static
    {
        $this->toursEnabled = $enabled;

        return $this;
    }

    public function hasTours(): bool
    {
        return $this->toursEnabled;
    }

    public static function current(): ?self
    {
        if (! config('suitemod-filament-guidance.enabled', true)) {
            return null;
        }

        $panel = Filament::getCurrentPanel();

        $plugin = $panel?->hasPlugin('suitemod-filament-guidance')
            ? $panel->getPlugin('suitemod-filament-guidance') : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @param  list<class-string<DocumentationProvider>|DocumentationProvider>  $providers
     * @param  (Closure(Authenticatable): bool)|null  $when
     */
    public function providers(array $providers, ?Closure $when = null): static
    {
        $this->guideProviders[] = [$providers, $when];

        return $this;
    }

    /** Omit the actor only for the complete tooling inventory. */
    public function getProviders(?Authenticatable $actor = null): array
    {
        $providers = [];
        foreach ($this->guideProviders as [$group, $when]) {
            if ($actor === null || $when === null || $when($actor)) {
                array_push($providers, ...array_values($group));
            }
        }

        return $providers;
    }

    /**
     * @param  class-string<DocumentationVisibility>  $policy
     * @param  (Closure(Authenticatable): ?Authenticatable)|null  $resolveActor
     */
    public function visibility(string $policy, ?Closure $resolveActor = null): static
    {
        $this->visibilityClass = $policy;
        $this->resolveGuideActor = $resolveActor;

        return $this;
    }

    public function guideActor(Authenticatable $actor): ?Authenticatable
    {
        return $this->resolveGuideActor === null ? $actor : ($this->resolveGuideActor)($actor);
    }

    public function getVisibility(): DocumentationVisibility
    {
        return app($this->visibilityClass);
    }

    /** @param class-string<ReleaseVisibility>|null $visibility Additional policy for this feed. */
    public function releases(array|Closure $releases, ?string $visibility = null): static
    {
        $this->releaseFeeds[] = [$releases, $visibility];

        return $this;
    }

    public function getReleases(Authenticatable $actor): array
    {
        if ($this->releaseFeeds === [] || ! $this->getReleaseVisibility()->visible($actor)) {
            return [];
        }

        $definitions = [];
        foreach ($this->releaseFeeds as [$source, $visibility]) {
            if ($visibility === null || app($visibility)->visible($actor)) {
                array_push($definitions, ...array_values(value($source)));
            }
        }

        return $definitions;
    }

    /** @param class-string<ReleaseVisibility> $policy */
    public function releaseVisibility(string $policy): static
    {
        $this->releaseVisibilityClass = $policy;

        return $this;
    }

    public function getReleaseVisibility(): ReleaseVisibility
    {
        return app($this->releaseVisibilityClass);
    }

    public function productName(string $name): static
    {
        $this->product = $name;

        return $this;
    }

    public function getProductName(): string
    {
        return $this->product ?? (string) config('app.name');
    }

    public static function make(): static
    {
        return app(self::class);
    }

    public function getId(): string
    {
        return 'suitemod-filament-guidance';
    }

    public function register(Panel $panel): void
    {
        if (! config('suitemod-filament-guidance.enabled', true)) {
            return;
        }

        $panel->pages([HelpCenter::class, WhatsNew::class]);
        $panel->userMenuItems([
            Action::make('guidanceHelp')
                ->label(static fn (): string => __('suitemod-filament-guidance::guidance.help'))
                ->icon('heroicon-o-question-mark-circle')
                ->url(static fn (): string => HelpCenter::getUrl())
                ->visible(static fn (): bool => HelpCenter::canAccess())
                ->sort(10),
            Action::make('guidanceWhatsNew')
                ->label(static fn (): string => __('suitemod-filament-guidance::guidance.news'))
                ->icon('heroicon-o-newspaper')
                ->url(static fn (): string => WhatsNew::getUrl())
                ->visible(static fn (): bool => WhatsNew::canAccess())
                ->sort(11),
        ]);

        $panel->renderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
            static function (array $scopes): View|string {
                if (in_array(HelpCenter::class, $scopes, true)) {
                    return '';
                }

                $link = app(DocumentationLinkResolver::class)->current();

                return $link === null ? '' : app(Factory::class)->make('suitemod-filament-guidance::menu.help-trigger', $link);
            },
        );
    }

    public function boot(Panel $panel): void
    {
        // Filament calls this after registration. All hooks are already panel-scoped.
    }
}
