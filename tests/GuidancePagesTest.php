<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\User;
use Livewire\Livewire;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationVisibility;
use OpenSuiteMod\FilamentGuidance\Contracts\ReleaseVisibility;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\DemoUser;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\InventoryPanel;

final class GuidancePagesTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            InventoryPanel::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('inventory'));
        Filament::bootCurrentPanel();
        $this->withoutExceptionHandling();
    }

    public function test_bookmarks_search_and_header_follow_current_access(): void
    {
        $policy = new class implements DocumentationVisibility
        {
            public bool $count = true;

            public function visible(DocumentationGuide $guide, Authenticatable $actor): bool
            {
                return $guide->slug !== 'count' || $this->count;
            }
        };
        $this->app->instance($policy::class, $policy);
        FilamentGuidancePlugin::current()->visibility($policy::class);
        $this->get('/inventory')->assertOk()->assertSee('Help: Count stock');
        $this->get('/inventory/help?guide=count')->assertOk()->assertSee('Open count sheet')->assertSee('Review differences');
        $this->get('/inventory/help?guide=count&search=leading')->assertOk()->assertSee('leading zeros')->assertDontSee('Review differences');

        $policy->count = false;
        $this->get('/inventory')->assertOk()->assertDontSee('Help: Count stock')->assertSee('/inventory/help');
        $this->get('/inventory/help?guide=count')->assertOk()->assertSee('This guide is unavailable')->assertDontSee('Review differences');
        $this->get('/inventory/help?search=shelf')->assertOk()->assertSee('No guides match')->assertDontSee('Count stock');
    }

    public function test_checklist_progress_is_stable_for_one_reader_and_isolated_by_account_and_tenant(): void
    {
        $key = function (int $reader, int $tenant): string {
            $this->be(DemoUser::makeReader()->forceFill(['id' => $reader]));
            Filament::setTenant((new User)->forceFill(['id' => $tenant]), isQuiet: true);

            return Livewire::withQueryParams(['guide' => 'count'])->test(HelpCenter::class)
                ->assertSee('Review differences')->viewData('progressKey');
        };

        $first = $key(1, 10);
        self::assertNotSame($first, $key(2, 10));
        self::assertNotSame($first, $key(1, 20));
        self::assertSame($first, $key(1, 10));
    }

    public function test_revoking_the_feed_blocks_its_bookmarked_page(): void
    {
        $policy = new class implements ReleaseVisibility
        {
            public bool $allowed = true;

            public function visible(Authenticatable $actor): bool
            {
                return $this->allowed;
            }
        };
        $this->app->instance($policy::class, $policy);
        FilamentGuidancePlugin::current()->releaseVisibility($policy::class)->releases([[
            'identifier' => 'count', 'title' => 'Stock checks', 'summary' => 'Count individual units.',
            'published_on' => '2026-09-02', 'content_path' => __DIR__.'/fixtures/release.md',
            'action_route' => 'filament.inventory.pages.count-sheet', 'action_label' => 'Start counting',
        ]]);
        $this->get('/inventory/whats-new')->assertOk()->assertSee('Recent changes in Stockroom')
            ->assertSee('Start counting')->assertSee('The shared presentation is now reusable.');

        $policy->allowed = false;
        $this->withExceptionHandling()->get('/inventory/whats-new')->assertForbidden()->assertDontSee('Stock checks');
    }
}
