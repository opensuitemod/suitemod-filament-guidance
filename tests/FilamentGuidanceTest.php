<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Resource;
use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;
use OpenSuiteMod\FilamentGuidance\Pages\WhatsNew;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationLinkResolver;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry;
use OpenSuiteMod\FilamentGuidance\Support\PermissionMatch;
use OpenSuiteMod\FilamentGuidance\Support\ReleaseCatalog;

final class FilamentGuidanceTest extends TestCase
{
    public function test_it_composes_application_guides_without_domain_dependencies(): void
    {
        $plugin = FilamentGuidancePlugin::make()->providers([new class implements DocumentationProvider
        {
            public function guides(): array
            {
                return [new DocumentationGuide(
                    'getting-started',
                    'Getting Started',
                    'Introduction',
                    'Learn the application.',
                    ['Everyone'],
                    [],
                    ['filament.app.pages.dashboard'],
                    null,
                    'Open dashboard',
                    ['Choose the correct workspace.'],
                    __DIR__.'/fixtures/guide.md',
                )];
            }
        }]);
        $panel = Panel::make()->id('school')->plugin($plugin);
        Filament::setCurrentPanel($panel);

        $registry = app(DocumentationRegistry::class);
        $actor = new GenericUser(['id' => 1]);

        self::assertSame('getting-started', $registry->visibleTo($actor)->first()?->slug);
        self::assertStringContainsString('<h1>Welcome</h1>', $registry->all()->first()->html());

        Filament::setCurrentPanel(Panel::make()->id('accounting')->plugin(FilamentGuidancePlugin::make()));
        self::assertNull($registry->findVisible('getting-started', $actor));
        self::assertNull($registry->forRoute('filament.app.pages.dashboard', $actor));
        Filament::setCurrentPanel($panel);
        self::assertSame('getting-started', $registry->findVisible('getting-started', $actor)?->slug);
        Filament::setCurrentPanel(Panel::make()->id('without-help'));
        self::assertTrue($registry->visibleTo($actor)->isEmpty());
    }

    public function test_provider_access_and_restricted_metadata_are_checked_on_each_lookup(): void
    {
        $provider = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                $fields = ['Setup', 'Learn setup', [], [], [], null, '', [], __DIR__.'/fixtures/guide.md'];

                return [
                    new DocumentationGuide('intro', 'Intro', ...$fields),
                    new DocumentationGuide('staff', 'Staff', ...$fields, roleAudiences: ['staff']),
                    new DocumentationGuide('billing', 'Billing', ...$fields, feature: 'billing'),
                    new DocumentationGuide('edit', 'Edit', 'Setup', 'Edit', [], ['edit'], [], null, '', [], __DIR__.'/fixtures/guide.md'),
                ];
            }
        };
        $plugin = FilamentGuidancePlugin::make()->providers([$provider], when: fn ($actor): bool => $actor->id === 1);
        Filament::setCurrentPanel(Panel::make()->id('inventory')->plugin($plugin));
        $registry = app(DocumentationRegistry::class);

        self::assertCount(4, $registry->all());
        self::assertSame(['intro'], $registry->visibleTo(new GenericUser(['id' => 1]))->pluck('slug')->all());
        self::assertNull($registry->findVisible('intro', new GenericUser(['id' => 2])));
    }

    public function test_it_registers_help_and_release_pages_as_a_filament_plugin(): void
    {
        $panel = Panel::make()->id('test');
        FilamentGuidancePlugin::make()->register($panel);
        Filament::setCurrentPanel($panel);
        $this->be((new class extends User {})->forceFill([
            'id' => 1,
            'name' => 'Test User',
        ]));
        Route::get('/logout', static fn (): string => '')->name('filament.test.auth.logout');

        self::assertContains(HelpCenter::class, $panel->getPages());
        self::assertContains(WhatsNew::class, $panel->getPages());
        self::assertContains('guidanceHelp', array_keys($panel->getUserMenuItemGroups()[0]));
        self::assertContains('guidanceWhatsNew', array_keys($panel->getUserMenuItemGroups()[0]));
        self::assertFalse(HelpCenter::shouldRegisterNavigation());
        self::assertFalse(WhatsNew::shouldRegisterNavigation());
    }

    public function test_inventory_allows_shared_slugs_across_panels_but_rejects_duplicates_within_a_panel(): void
    {
        $provider = static fn (string $title): DocumentationProvider => new class($title) implements DocumentationProvider
        {
            public function __construct(private string $title) {}

            public function guides(): array
            {
                return [new DocumentationGuide(
                    'getting-started', $this->title, 'Setup', '', [], [], [Filament::getCurrentPanel()->getId().'.home'], null, '', [], __DIR__.'/fixtures/guide.md',
                )];
            }
        };
        $school = $provider('School Setup');
        $accounting = $provider('Accounting Setup');
        $schoolPanel = Panel::make()->id('school')->plugin(FilamentGuidancePlugin::make()->providers([$school]));
        $accountingPlugin = FilamentGuidancePlugin::make()->providers([$accounting]);
        $accountingPanel = Panel::make()->id('accounting')->plugin($accountingPlugin);
        app(PanelRegistry::class)->register($schoolPanel);
        app(PanelRegistry::class)->register($accountingPanel);

        $registry = app(DocumentationRegistry::class);
        Filament::setCurrentPanel($schoolPanel);
        $inventory = $registry->allRegistered();
        self::assertSame(['School Setup', 'Accounting Setup'], $inventory->pluck('title')->all());
        self::assertSame([['school.home'], ['accounting.home']], $inventory->pluck('contextRoutes')->all());
        self::assertSame($schoolPanel, Filament::getCurrentPanel());
        self::assertSame('School Setup', $registry->all()->first()->title);
        Filament::setCurrentPanel($accountingPanel);
        self::assertSame('Accounting Setup', $registry->all()->first()->title);

        $accountingPlugin->providers([$school]);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate documentation guide slug [getting-started].');
        $registry->allRegistered();
    }

    public function test_action_links_require_a_navigable_route_and_page_access(): void
    {
        Route::get('/items', fn () => 'Items')->name('items.list');
        Route::post('/items', fn () => 'Create')->name('items.create');
        Route::get('/items/{record}', fn () => 'Detail')->name('items.detail');
        Route::get('/tenants/{tenant}/items', fn () => 'Tenant items')->name('tenant.items');
        Route::get('/restricted', RestrictedItemsPage::class)->name('items.restricted');
        Route::get('/updates', WhatsNew::class)->name('items.updates');
        Filament::setCurrentPanel(Panel::make()->id('items')->plugin(FilamentGuidancePlugin::make()));
        $links = app(DocumentationLinkResolver::class);

        self::assertSame(route('items.list'), $links->actionUrl('items.list'));
        self::assertNull($links->actionUrl('items.create'));
        self::assertNull($links->actionUrl('items.detail'));
        self::assertNull($links->actionUrl('items.updates'));
        self::assertNull($links->actionUrl('items.restricted'));
        self::assertNull($links->actionUrl('tenant.items'));
        Filament::setTenant((new class extends User {})->forceFill(['id' => 42]), isQuiet: true);
        self::assertSame(url('/tenants/42/items'), $links->actionUrl('tenant.items'));
    }

    public function test_its_stylesheet_preserves_the_application_layer_order(): void
    {
        $path = __DIR__.'/../resources/css/filament-guidance.css';
        $css = file_get_contents($path);

        self::assertIsString($css);
        self::assertStringStartsWith('@layer theme, base, components, utilities;', $css);
    }

    public function test_it_builds_release_notes_from_application_configuration(): void
    {
        $plugin = FilamentGuidancePlugin::make()->releases([[
            'identifier' => '2026-09-help',
            'title' => 'Help extraction',
            'summary' => 'Reusable help is available.',
            'published_on' => '2026-09-20',
            'content_path' => __DIR__.'/fixtures/release.md',
        ]]);
        Filament::setCurrentPanel(Panel::make()->id('school')->plugin($plugin));
        $this->be(new GenericUser(['id' => 1]));

        $release = app(ReleaseCatalog::class)->latest(auth()->user());

        self::assertSame('2026-09-help', $release?->identifier);
        self::assertStringContainsString('<h1>Help extraction</h1>', $release?->html() ?? '');
        self::assertTrue(WhatsNew::canAccess());
        config(['suitemod-filament-guidance.enabled' => false]);
        self::assertFalse(WhatsNew::canAccess());
        self::assertNull(app(ReleaseCatalog::class)->latest(auth()->user()));
        config(['suitemod-filament-guidance.enabled' => true]);
        Filament::setCurrentPanel(Panel::make()->id('accounting')->plugin(FilamentGuidancePlugin::make()));
        self::assertNull(app(ReleaseCatalog::class)->latest(auth()->user()));
        self::assertFalse(WhatsNew::canAccess());
    }

    public function test_permission_requirements_support_explicit_any_and_all_matching(): void
    {
        foreach ([PermissionMatch::Any, PermissionMatch::All] as $match) {
            $guide = new DocumentationGuide(
                'restricted', 'Restricted', 'Setup', 'A restricted workflow', [],
                ['view', 'edit'], [], null, '', [], __DIR__.'/fixtures/guide.md',
                permissionMatch: $match,
            );

            self::assertFalse($guide->permissionsSatisfiedBy(fn (string $permission): bool => false));
            self::assertTrue($guide->permissionsSatisfiedBy(fn (string $permission): bool => true));
            self::assertSame(
                $match === PermissionMatch::Any,
                $guide->permissionsSatisfiedBy(fn (string $permission): bool => $permission === 'view'),
            );
        }
    }
}

final class RestrictedItemsPage extends ResourcePage
{
    protected static string $resource = RestrictedItems::class;
}

final class RestrictedItems extends Resource
{
    public static function canAccess(): bool
    {
        return false;
    }
}
