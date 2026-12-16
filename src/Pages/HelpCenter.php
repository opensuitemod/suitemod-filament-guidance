<?php

namespace OpenSuiteMod\FilamentGuidance\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Contracts\Auth\Authenticatable;
use Livewire\Attributes\Url;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationLinkResolver;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry;

class HelpCenter extends Page
{
    protected string $view = 'suitemod-filament-guidance::pages.help-center';

    protected static ?string $slug = 'help';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: null)]
    public ?string $guide = null;

    public function getTitle(): string
    {
        return __('suitemod-filament-guidance::guidance.help');
    }

    public function mount(): void
    {
        abort_unless(Filament::auth()->user() instanceof Authenticatable, 403);

        $search = request()->query('search', $this->search);
        $this->search = is_string($search) ? trim($search) : '';
        $requestedGuide = request()->query('guide', $this->guide);
        $this->guide = is_string($requestedGuide) && $requestedGuide !== '' ? $requestedGuide : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        $actor = Filament::auth()->user();

        return $actor instanceof Authenticatable
            && app(DocumentationRegistry::class)->hasVisibleGuide($actor);
    }

    protected function getViewData(): array
    {
        $actor = $this->actor();
        $query = trim($this->search);
        $guides = $this->registry()->search($actor, $query);

        $selected = $this->guide === null ? null : $guides->first(fn (DocumentationGuide $item): bool => $item->slug === $this->guide);
        if ($this->guide === null || $query !== '') {
            $selected ??= $guides->first();
        }

        $tenant = Filament::getTenant();
        $tenantScope = $tenant ? [$tenant->getKey()] : [];

        return [
            ...parent::getViewData(),
            'article' => $selected,
            'categories' => $guides->groupBy('category'),
            'progressKey' => $selected && $selected->checklist !== [] ? 'suitemod-help:'.json_encode([
                Filament::getCurrentPanel()->getId(), Filament::getAuthGuard(), $actor->getAuthIdentifier(),
                $selected->slug, $selected->version(),
                ...$tenantScope,
            ], JSON_THROW_ON_ERROR) : null,
        ];
    }

    public function actionUrl(DocumentationGuide $guide): ?string
    {
        return app(DocumentationLinkResolver::class)->actionUrl($guide->actionRoute);
    }

    private function registry(): DocumentationRegistry
    {
        return app(DocumentationRegistry::class);
    }

    private function actor(): Authenticatable
    {
        $actor = Filament::auth()->user();
        abort_unless($actor instanceof Authenticatable, 403);

        return $actor;
    }
}
