<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Livewire\GuideDrawer;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry;
use OpenSuiteMod\FilamentGuidance\Support\GuideStep;
use OpenSuiteMod\FilamentGuidance\Support\UnrestrictedGuides;

final class GuideAccessTest extends TestCase
{
    public function test_search_ranks_visible_titles_first_and_never_reads_restricted_files(): void
    {
        $provider = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                $fields = ['Setup', '', [], [], ['inventory.list'], null, '', [], __DIR__.'/fixtures/guide.md'];

                return [
                    new DocumentationGuide('basics', 'Basics', ...$fields, sort: -20),
                    new DocumentationGuide('welcome', 'Application welcome', ...$fields, sort: -1),
                    new DocumentationGuide('private', 'Private', 'Staff', '', [], ['edit'], [], null, '', [], 'not-readable.md'),
                ];
            }
        };
        Filament::setCurrentPanel(Panel::make()->id('test')->plugin(FilamentGuidancePlugin::make()->providers([$provider])));
        $registry = app(DocumentationRegistry::class);
        $actor = new GenericUser(['id' => 1]);

        self::assertSame('basics', $registry->forRoute('inventory.list', $actor)?->slug);
        self::assertSame(['welcome', 'basics'], $registry->search($actor, ' Welcome   APPLICATION ')->pluck('slug')->all());
        self::assertTrue($registry->search($actor, 'welcome missing')->isEmpty());
        self::assertNull($registry->findVisible('private', $actor));
    }

    public function test_tour_steps_are_scoped_to_the_page_and_the_current_actors_permissions(): void
    {
        $provider = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                return [new DocumentationGuide(
                    'stock', 'Stock', 'Setup', '', [], [], ['inventory.*'], null, '', [], __DIR__.'/fixtures/guide.md',
                    tours: [
                        'inventory.count' => [
                            new GuideStep('field:quantity', 'Count', 'Check the quantity.'),
                            new GuideStep('action:review', 'Review', 'Open review.', when: fn ($user) => $user->manager, nextRoute: 'inventory.review'),
                        ],
                        'inventory.review' => [
                            new GuideStep('action:approve', 'Approve', 'Approve stock.', when: fn ($user) => $user->manager),
                        ],
                    ],
                )];
            }
        };
        $actor = new GenericUser(['id' => 1, 'manager' => true]);
        $current = clone $actor;
        $plugin = FilamentGuidancePlugin::make()->providers([$provider])
            ->visibility(UnrestrictedGuides::class, fn () => $current);
        Filament::setCurrentPanel(Panel::make()->id('demo')->plugin($plugin));
        $registry = app(DocumentationRegistry::class);
        self::assertSame([], $registry->context('stock', 'inventory.count', $actor)[1]);
        $plugin->tours();
        self::assertSame([], $registry->context('stock', 'inventory.index', $actor)[1]);
        $steps = $registry->context('stock', 'inventory.count', $actor)[1];
        self::assertSame('inventory.review', $steps[1]['nextRoute']);
        self::assertSame(['action:approve'], array_column($registry->context('stock', $steps[1]['nextRoute'], $actor)[1], 'target'));
        $current->manager = false;
        self::assertSame([], $registry->context('stock', $steps[1]['nextRoute'], $actor)[1]);
        self::assertSame(['field:quantity'], array_column($registry->context('stock', 'inventory.count', $actor)[1], 'target'));
        $plugin->visibility(UnrestrictedGuides::class, fn () => null);
        self::assertSame([null, []], $registry->context('stock', 'inventory.count', $actor));
    }

    public function test_drawer_loads_only_on_open_and_rechecks_access_when_reopened(): void
    {
        $provider = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                return [new DocumentationGuide(
                    'welcome', 'Introduction', 'Setup', '', [], [], [], null, '', [], __DIR__.'/fixtures/guide.md',
                )];
            }
        };
        $actor = new GenericUser(['id' => 1, 'allowed' => true]);
        $plugin = FilamentGuidancePlugin::make()->providers([$provider], when: fn ($actor) => $actor->allowed);
        Filament::setCurrentPanel(Panel::make()->id('demo')->plugin($plugin));
        Route::get('/help', fn () => '')->name('filament.demo.pages.help');
        $this->be($actor);
        app()->setLocale('es');

        $drawer = Livewire::test(GuideDrawer::class, ['slug' => 'welcome', 'label' => 'Ayuda: Introduction'])
            ->assertSeeText('Ayuda')
            ->assertDontSeeText('Ayuda: Introduction')
            ->assertSee('aria-label="Ayuda: Introduction"', escape: false)
            ->assertDontSee('consuming application')
            ->call('open')
            ->assertDispatched('guide-opened', steps: [])
            ->assertSee('consuming application')
            ->assertSee('Abrir la guía completa');

        $actor->allowed = false;
        $drawer->call('open')
            ->assertSee('Esta guía no está disponible')
            ->assertDontSee('consuming application')
            ->assertDontSee('Abrir la guía completa');
    }
}
