<?php

namespace OpenSuiteMod\FilamentGuidance\Console;

use Filament\Facades\Filament;
use Illuminate\Console\Command;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationAudit;
use Throwable;

final class CheckGuidance extends Command
{
    protected $signature = 'guidance:check {--panel=*} {--strict : Fail on coverage gaps and ambiguities} {--json}';

    protected $description = 'Check panel guides, route coverage, task instructions and tours';

    public function handle(DocumentationAudit $audit): int
    {
        $original = Filament::getCurrentPanel();
        $panels = Filament::getPanels();
        $ids = $this->option('panel') ?: array_keys(array_filter($panels,
            fn ($panel) => $panel->hasPlugin('suitemod-filament-guidance')));
        $reports = [];
        $failed = false;

        try {
            foreach (array_unique($ids) as $id) {
                try {
                    Filament::setCurrentPanel($panels[$id] ?? null);
                    $plugin = FilamentGuidancePlugin::current();
                    if (! $plugin) {
                        throw new \InvalidArgumentException("Guidance is unavailable on panel [{$id}].");
                    }
                    $report = $audit->inspect($panels[$id], $plugin);
                } catch (Throwable $error) {
                    $report = ['errors' => [$error->getMessage()], 'warnings' => []];
                }
                $reports[$id] = $report;
                $failed = $failed || $report['errors'] || ($this->option('strict') && $report['warnings']);
            }
        } finally {
            Filament::setCurrentPanel($original);
        }

        $this->displayReports($reports);

        return $failed || ! $reports ? self::FAILURE : self::SUCCESS;
    }

    private function displayReports(array $reports): void
    {
        if ($this->option('json')) {
            $this->line(json_encode(['panels' => (object) $reports], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        } elseif (! $reports) {
            $this->error('No panel has Guidance registered.');
        } else {
            foreach ($reports as $id => $report) {
                $this->info("Panel [{$id}]");
                if (isset($report['guides'])) {
                    $this->line(sprintf('%d guides, %d/%d pages matched, %d/%d declared tasks documented.',
                        $report['guides'], $report['matched'], count($report['pages']),
                        $report['documented'], $report['tasks']));
                }
                foreach ($report['errors'] as $message) {
                    $this->error($message);
                }
                foreach ($report['warnings'] as $message) {
                    $this->warn($message);
                }
            }
        }
    }
}
