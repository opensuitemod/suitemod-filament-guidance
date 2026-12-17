<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\McpServiceProvider;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Mcp\GuidanceServer;
use OpenSuiteMod\FilamentGuidance\Mcp\UseGuidancePanel;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\GuideStep;

// Loaded only by Testbench. There is no account, application database or login.
final class InventoryPanel extends PanelProvider implements DocumentationProvider
{
    public function register(): void
    {
        config(['cache.default' => 'array', 'session.driver' => 'file']);
        parent::register();

        if (! getenv('GUIDANCE_DEMO_MCP_TOKEN_FILE')) {
            return;
        }

        config(['app.debug' => false]);
        $this->app->register(McpServiceProvider::class);
        $this->app->booted(static function (): void {
            Mcp::web('/mcp/inventory', GuidanceServer::class)->middleware([
                AuthenticateDemoClient::class,
                UseGuidancePanel::class.':inventory',
            ]);
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('inventory')->path('inventory')
            ->brandName('Stockroom')
            ->topNavigation()
            ->colors(['primary' => array_replace(Color::Teal, [600 => Color::Teal[700]])])
            ->middleware(['web'])
            ->bootUsing(static function (): void {
                auth()->setUser(DemoUser::makeReader());
            })
            ->pages([CountSheet::class, StockReview::class])
            ->plugin(FilamentGuidancePlugin::make()
                ->productName('Stockroom')
                ->tours()
                ->workflows([
                    'filament.inventory.pages.stock-review' => ['Prepare the count'],
                    'filament.inventory.pages.count-sheet' => ['Record the quantity', 'If the numbers differ'],
                ])
                ->providers([$this])
                ->releases([[
                    'identifier' => 'scan', 'title' => 'Scan a label to find an item',
                    'summary' => 'Use a barcode scanner in the stock search field.',
                    'published_on' => '2026-09-01', 'content_path' => __DIR__.'/scan.md',
                ]]));
    }

    public function guides(): array
    {
        return [
            new DocumentationGuide(
                slug: 'count', title: 'Count stock', category: 'Inventory',
                summary: 'Compare a shelf count with the quantity on record.',
                audiences: ['Stockroom staff'], permissions: [],
                contextRoutes: ['filament.inventory.pages.stock-review', 'filament.inventory.pages.count-sheet'],
                actionRoute: 'filament.inventory.pages.count-sheet', actionLabel: 'Open count sheet',
                checklist: ['Check the shelf label', 'Record the count', 'Review differences'],
                contentPath: __DIR__.'/count.md', updatedOn: '2026-09-01',
                tours: [
                    'filament.inventory.pages.stock-review' => [
                        new GuideStep('tab:location', 'Find the stock', 'Select Location to find the shelf.', advanceOn: 'click'),
                        new GuideStep('action:prepare', 'Prepare the count', 'Select Prepare count to check the location.', advanceOn: 'click', deferred: true),
                        new GuideStep('entry:shelf', 'Check the label', 'Match this shelf code to the label in the stockroom.', deferred: true),
                        new GuideStep('action:next', 'Continue to the sheet', 'Select Next in the form to see the count sheet link.', advanceOn: 'click', deferred: true),
                        new GuideStep('action:sheet', 'Start counting', 'Open the count sheet to continue the tour.', deferred: true, nextRoute: 'filament.inventory.pages.count-sheet'),
                    ],
                    'filament.inventory.pages.count-sheet' => [
                        new GuideStep('element:shelf', 'Check the shelf', 'Match the stock code and shelf label before counting.'),
                        new GuideStep('field:quantity', 'Enter the count', 'Enter a whole number of units, including zero. Two packs of 12 and three loose units make 27.', advanceOn: 'valid'),
                        new GuideStep('field:note', 'Add a note', 'Record anything that might explain a difference, such as a damaged roll.', advanceOn: 'change'),
                        new GuideStep('action:review', 'Review the difference', 'Compare your count with the expected 24 units. This demo does not save inventory.'),
                    ],
                ],
            ),
            new DocumentationGuide(
                slug: 'scan', title: 'Find an item', category: 'Inventory',
                summary: 'Search by stock code or barcode.',
                audiences: ['Stockroom staff'], permissions: [], contextRoutes: [],
                actionRoute: null, actionLabel: '', checklist: [], contentPath: __DIR__.'/scan.md',
            ),
            new DocumentationGuide(
                slug: 'movements', title: 'Trace a transfer', category: 'Reconciliation',
                summary: 'Check the direction of a transfer and its effect on the balance.',
                audiences: ['Stockroom staff'], permissions: [], contextRoutes: [],
                actionRoute: 'filament.inventory.pages.count-sheet', actionLabel: 'View recent movements',
                checklist: ['Match the reference', 'Verify the balance'], contentPath: __DIR__.'/movements.md',
            ),
            new DocumentationGuide(
                slug: 'recount', title: 'Request a recount', category: 'Reconciliation',
                summary: 'Record a discrepancy and hand it to a second counter.',
                audiences: ['Stockroom staff'], permissions: [], contextRoutes: [],
                actionRoute: null, actionLabel: '', checklist: [], contentPath: __DIR__.'/recount.md',
            ),
        ];
    }
}
