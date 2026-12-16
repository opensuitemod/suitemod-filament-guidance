<?php

namespace OpenSuiteMod\FilamentGuidance\Livewire;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry;

use function Filament\Support\original_request;

final class GuideDrawer extends Component
{
    #[Locked]
    public string $slug;

    #[Locked]
    public string $label;

    #[Locked]
    public ?string $pageRoute = null;

    #[Locked]
    public string $tourScope;

    // Article and steps are resolved on demand and never stored in a Livewire snapshot.
    private ?DocumentationGuide $article = null;

    private bool $hasSteps = false;

    public function mount(): void
    {
        $this->pageRoute = original_request()->route()?->getName();
        $this->tourScope = hash('sha256', json_encode([
            Filament::getCurrentPanel()?->getId(), Filament::getAuthGuard(),
            Filament::auth()->id(), Filament::getTenant()?->getKey(), $this->slug,
        ], JSON_THROW_ON_ERROR));
    }

    public function open(DocumentationRegistry $registry, ?string $target = null, bool $tour = false): void
    {
        $actor = Filament::auth()->user();
        abort_unless($actor instanceof Authenticatable, 403);

        [$this->article, $steps] = $registry->context($this->slug, $this->pageRoute, $actor);
        $this->hasSteps = $steps !== [];
        $this->dispatch('guide-opened', steps: $steps, target: $target, tour: $tour)->self();
    }

    public function render(): View
    {
        return view('suitemod-filament-guidance::menu.guide-drawer', ['article' => $this->article, 'hasSteps' => $this->hasSteps]);
    }
}
