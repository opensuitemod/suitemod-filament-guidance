<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\Contracts\ProvidesWorkflows;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\GuideStep;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\CountSheet;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\StockReview;

final class GuideToolingTest extends TestCase
{
    public function test_generated_guide_must_have_real_instructions_and_cannot_overwrite_an_article(): void
    {
        $root = sys_get_temp_dir().'/guide-'.bin2hex(random_bytes(8));
        $namespace = $this->app->getNamespace();
        $this->app->setBasePath($root)->useAppPath($root.'/app');
        $route = 'filament.inventory.pages.count-sheet';
        Route::get('/count', CountSheet::class)->name($route);
        $options = ['slug' => 'check-stock', '--route' => [$route], '--title' => "Clerk's count"];

        try {
            $this->artisan('make:guide', $options)->assertSuccessful();
            require $root.'/app/Help/CheckStockGuide.php';
            $plugin = FilamentGuidancePlugin::make()->providers([$namespace.'Help\\CheckStockGuide'])
                ->workflows([$route => ['Count units']])->workflows([$route => ['Review the result']]);
            app(PanelRegistry::class)->register(Panel::make()->id('inventory')->plugin($plugin));
            $this->artisan('guidance:check')->expectsOutputToContain('Unfinished instructions')->assertFailed();

            $path = $root.'/resources/documentation/check-stock.md';
            file_put_contents($path, "## Count units\n\nEnter the total.\n\n## Review the result\n\n[Check](?guide=missing)");
            $this->artisan('guidance:check')->expectsOutputToContain('Unknown guide')->assertFailed();
            file_put_contents($path, "## Count units\n\nEnter the total.\n\n## Review the result\n\nCompare the totals.");
            $this->artisan('make:guide', $options)->assertFailed();
            $this->artisan('guidance:check --strict')->expectsOutputToContain('2/2 declared tasks')->assertSuccessful();
            self::assertNull(Filament::getCurrentPanel());
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_shared_page_requires_the_right_instructions_in_each_audiences_guide(): void
    {
        $provider = new class implements ProvidesWorkflows
        {
            public array $expected = ['staff' => ['Welcome']];

            public function workflows(): array
            {
                return ['filament.inventory.pages.count-sheet' => $this->expected];
            }

            public function guides(): array
            {
                return array_map(fn ($slug) => new DocumentationGuide($slug, $slug, 'Stock', '', [], [],
                    ['filament.inventory.pages.count-sheet'], null, '', [],
                    $slug === 'staff' ? __DIR__.'/fixtures/guide.md' : __DIR__.'/Demo/scan.md'), ['staff', 'manager']);
            }
        };
        $plugin = FilamentGuidancePlugin::make()->providers([$provider]);
        app(PanelRegistry::class)->register(Panel::make()->id('inventory')->plugin($plugin));
        Route::get('/count', CountSheet::class)->name('filament.inventory.pages.count-sheet');

        $this->artisan('guidance:check --strict')->expectsOutputToContain('Overlapping guides')->assertFailed();
        $provider->expected['manager'] = ['Welcome'];
        $this->artisan('guidance:check')->expectsOutputToContain('Missing instructions for [Welcome] in [manager]')->assertFailed();
        $provider->expected['manager'] = ['Search for a label'];
        $this->artisan('guidance:check --strict')->expectsOutputToContain('2/2 declared tasks')->assertSuccessful();
        $provider->expected['removed'] = ['Welcome'];
        $this->artisan('guidance:check')->expectsOutputToContain('Expected contextual guide [removed]')->assertFailed();
    }

    public function test_invalid_tour_in_one_panel_does_not_hide_the_next_panels_report(): void
    {
        $invalid = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                $step = new GuideStep('action:save', 'Save', 'Save the form.', advanceOn: 'valid');

                return [new DocumentationGuide('save', 'Save', 'Stock', '', [], [], ['filament.invalid.*'],
                    null, '', [], __DIR__.'/fixtures/guide.md', tours: ['filament.invalid.*' => [$step]])];
            }
        };
        $panels = app(PanelRegistry::class);
        $panels->register(Panel::make()->id('invalid')->plugin(FilamentGuidancePlugin::make()->providers([$invalid])));
        $panels->register(Panel::make()->id('inventory')->plugin(FilamentGuidancePlugin::make()));
        Route::get('/count', CountSheet::class)->name('filament.inventory.pages.count-sheet');

        self::assertSame(1, Artisan::call('guidance:check', ['--panel' => ['invalid', 'inventory'], '--json' => true]));
        $reports = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['panels'];
        self::assertStringContainsString('Only a field', $reports['invalid']['errors'][0]);
        self::assertSame([], $reports['inventory']['pages']['filament.inventory.pages.count-sheet']);
        self::assertNull(Filament::getCurrentPanel());
    }

    public function test_scanner_reports_multiple_gaps_in_one_pass_and_checks_hidden_steps_without_an_actor(): void
    {
        $provider = new class implements DocumentationProvider
        {
            public function guides(): array
            {
                $route = 'filament.inventory.pages.count-sheet';
                $step = new GuideStep('field:units', 'Count units', 'Enter the total.', when: fn () => false);

                return [
                    new DocumentationGuide('count', 'Count', 'Stock', '', [], [], [$route], 'absent', '', [], __DIR__.'/fixtures/guide.md',
                        tours: [
                            $route => [$step, $step],
                            'filament.inventory.pages.removed' => [new GuideStep('action:next', 'Continue', 'Open review.', nextRoute: 'filament.inventory.pages.stock-review')],
                        ]),
                    new DocumentationGuide('review', 'Review', 'Stock', '', [], [], [$route], null, '', [], __DIR__.'/fixtures/absent.md'),
                ];
            }
        };
        $plugin = FilamentGuidancePlugin::make()->providers([$provider], when: fn () => false)
            ->workflows(['filament.inventory.pages.count-sheet' => ['Missing instructions']]);
        app(PanelRegistry::class)->register(Panel::make()->id('inventory')->plugin($plugin));
        Route::get('/count', CountSheet::class)->name('filament.inventory.pages.count-sheet');
        Route::get('/review', StockReview::class)->name('filament.inventory.pages.stock-review');

        self::assertSame(1, Artisan::call('guidance:check', ['--json' => true]));
        $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['panels']['inventory'];
        self::assertSame(1, $report['matched']);
        self::assertSame(0, $report['documented']);
        $errors = implode("\n", $report['errors']);
        self::assertStringContainsString('distinct targets', $errors);
        self::assertStringContainsString('No page for tour', $errors);
        self::assertStringContainsString('only continue from its last step', $errors);
        self::assertStringContainsString('Missing or unreadable', $errors);
        self::assertStringContainsString('Cannot open action', $errors);
        self::assertStringContainsString('Missing instructions for', $errors);
        self::assertStringContainsString('Overlapping guides', implode("\n", $report['warnings']));
        self::assertSame([], $report['pages']['filament.inventory.pages.stock-review']);
    }
}
