<?php

namespace OpenSuiteMod\FilamentGuidance\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

final class MakeGuide extends Command
{
    protected $signature = 'make:guide {slug} {--route=* : Named page or route pattern} {--title=}';

    protected $description = 'Create a Markdown guide and an application provider without registering it';

    public function handle(): int
    {
        $slug = $this->argument('slug');
        if (! preg_match('/^[a-z][a-z0-9]*(?:[-_][a-z0-9]+)*$/D', $slug)) {
            $this->error('Start with a lowercase letter and separate words with hyphens or underscores.');

            return self::INVALID;
        }

        $class = Str::studly($slug).'Guide';
        $namespace = $this->laravel->getNamespace().'Help';
        $provider = app_path("Help/{$class}.php");
        $article = resource_path("documentation/{$slug}.md");
        if (file_exists($provider) || is_link($provider) || file_exists($article) || is_link($article)) {
            $this->error('The provider or guide already exists. No files changed.');

            return self::FAILURE;
        }

        $title = var_export($this->option('title') ?? Str::headline($slug), true);
        $routes = implode(', ', array_map(static fn (string $route) => var_export($route, true), $this->option('route')));
        $source = <<<PHP
        <?php

        namespace {$namespace};

        use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
        use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

        final class {$class} implements DocumentationProvider
        {
            public function guides(): array
            {
                return [new DocumentationGuide(
                    slug: '{$slug}',
                    title: {$title},
                    category: 'General',
                    summary: '',
                    audiences: [],
                    permissions: [],
                    contextRoutes: [{$routes}],
                    actionRoute: null,
                    actionLabel: '',
                    checklist: [],
                    contentPath: resource_path('documentation/{$slug}.md'),
                )];
            }
        }

        PHP;

        File::ensureDirectoryExists(dirname($provider));
        File::ensureDirectoryExists(dirname($article));
        $this->create([
            $article => "## Steps\n\nTODO: Describe the task, expected result and recovery steps.\n",
            $provider => $source,
        ]);
        $this->info("Edit {$article} and {$provider}.");
        $this->line("Review visibility before registering ->providers([\\{$namespace}\\{$class}::class]).");

        return self::SUCCESS;
    }

    /** @param array<string, string> $files */
    private function create(array $files): void
    {
        $created = [];
        try {
            foreach ($files as $path => $contents) {
                $file = fopen($path, 'xb');
                if ($file === false) {
                    $this->fail("Could not create {$path}.");
                }
                $created[] = $path;
                try {
                    if (fwrite($file, $contents) !== strlen($contents)) {
                        $this->fail("Could not write {$path}.");
                    }
                } finally {
                    fclose($file);
                }
            }
        } catch (Throwable $error) {
            // A concurrent generator may own the other file. Only remove files we created.
            File::delete($created);
            $this->fail($error->getMessage());
        }
    }
}
