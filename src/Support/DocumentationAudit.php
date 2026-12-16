<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Dom\HTMLDocument;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use OpenSuiteMod\FilamentGuidance\Contracts\ProvidesWorkflows;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;
use OpenSuiteMod\FilamentGuidance\Pages\WhatsNew;
use Throwable;

/** Structural inventory only. Never use this unfiltered report to answer user requests. */
final readonly class DocumentationAudit
{
    public function __construct(private DocumentationRegistry $registry, private Router $router) {}

    public function inspect(Panel $panel, FilamentGuidancePlugin $plugin): array
    {
        $guides = $this->registry->all();
        $workflows = $this->workflows($plugin);
        $allPages = $this->pages();
        $pages = array_fill_keys(array_filter($allPages, fn ($name) => str_starts_with($name, "filament.{$panel->getId()}.")), []);
        $slugs = $guides->pluck('slug')->all();
        $errors = $sections = [];
        $routes = array_keys($pages);

        foreach ($guides as $guide) {
            $sections[$guide->slug] = $this->inspectGuide($guide, $panel, $routes, $allPages, $slugs, $errors);
            foreach ($routes as $route) {
                if ($guide->matchesRoute($route)) {
                    $pages[$route][] = $guide->slug;
                }
            }
        }

        $warnings = $this->coverageWarnings($pages, $workflows);
        $matched = count(array_filter($pages));
        [$tasks, $documented] = $this->checkTasks($workflows, $pages, $sections, $errors);

        return ['guides' => $guides->count(), ...compact('pages', 'matched', 'workflows', 'tasks', 'documented', 'errors', 'warnings')];
    }

    private function inspectGuide(DocumentationGuide $guide, Panel $panel, array $pages, array $allPages, array $slugs, array &$errors): array
    {
        $sections = [];
        $slug = $guide->slug;
        if (blank($guide->title) || blank($guide->category)) {
            $errors[] = "[{$slug}] Missing title or category.";
        }
        try {
            $sections = $this->sections($guide, $slugs, $errors);
            $guide->updatedOnLabel();
        } catch (Throwable $error) {
            $errors[] = "[{$slug}] ".$error->getMessage();
        }
        if ($guide->actionRoute !== null && ! $this->usableAction($guide->actionRoute, $panel)) {
            $errors[] = "[{$slug}] Cannot open action [{$guide->actionRoute}] without extra parameters.";
        }
        foreach ($guide->contextRoutes as $pattern) {
            // A provider shared across panels may refer to an exact page in another panel.
            if (! in_array($pattern, $allPages, true) && ! array_any($pages, fn ($route) => Str::is($pattern, $route))) {
                $errors[] = "[{$slug}] No page matches [{$pattern}].";
            }
        }
        $this->checkTours($guide, $pages, $errors);

        return $sections;
    }

    private function coverageWarnings(array $pages, array $workflows): array
    {
        $warnings = [];
        if (! $pages) {
            $warnings[] = 'No Filament pages found to check.';
        }
        if (! $workflows) {
            $warnings[] = 'No expected tasks declared. Page matches alone do not establish workflow coverage.';
        }
        foreach ($pages as $route => $owners) {
            if ($owners === []) {
                $warnings[] = "[{$route}] No contextual guide.";

                continue;
            }
            if (count($owners) > 1 && array_diff($owners, array_keys($workflows[$route] ?? []))) {
                $warnings[] = "[{$route}] Overlapping guides in selection order: ".implode(', ', $owners);
            }
            if ($workflows && empty($workflows[$route])) {
                $warnings[] = "[{$route}] No expected tasks declared.";
            }
        }

        return $warnings;
    }

    private function checkTasks(array $workflows, array $pages, array $sections, array &$errors): array
    {
        $tasks = $documented = 0;
        foreach ($workflows as $route => $expectations) {
            if (! isset($pages[$route])) {
                $errors[] = "Expected tasks reference unknown page [{$route}].";
            }
            foreach ($expectations as $slug => $headings) {
                $owners = $pages[$route] ?? [];
                if ($slug !== '' && ! in_array($slug, $owners, true)) {
                    $errors[] = "[{$route}] Expected contextual guide [{$slug}].";
                }
                $candidates = $slug === '' ? $owners : array_intersect([$slug], $owners);
                $tasks += count($headings);
                $missing = $this->missingHeadings($headings, $candidates, $sections);
                $documented += count($headings) - count($missing);
                $suffix = $slug === '' ? '.' : " in [{$slug}].";
                array_push($errors, ...array_map(
                    fn ($heading) => "[{$route}] Missing instructions for [{$heading}]".$suffix,
                    $missing,
                ));
            }
        }

        return [$tasks, $documented];
    }

    private function missingHeadings(array $headings, array $candidates, array $sections): array
    {
        return array_filter($headings, static function (string $heading) use ($candidates, $sections): bool {
            $key = Str::lower(Str::squish($heading));

            return ! array_any($candidates, fn ($owner) => isset($sections[$owner][$key]));
        });
    }

    /** @return array<string, array<string, list<string>>> Empty slug accepts any contextual guide. */
    private function workflows(FilamentGuidancePlugin $plugin): array
    {
        $tasks = [];
        foreach ($plugin->getWorkflows() as $route => $headings) {
            $tasks[$route][''] = $headings;
        }
        foreach ($plugin->getProviders() as $provider) {
            if (! is_a($provider, ProvidesWorkflows::class, true)) {
                continue;
            }
            $source = is_string($provider) ? app($provider) : $provider;
            $this->mergeExpectations($tasks, $source->workflows());
        }

        return $tasks;
    }

    private function mergeExpectations(array &$tasks, array $expectations): void
    {
        foreach ($expectations as $route => $guides) {
            if (! is_string($route) || ! is_array($guides) || ! $guides) {
                throw new \InvalidArgumentException('Each workflow needs an exact page and named guides.');
            }
            foreach ($guides as $slug => $headings) {
                if (! is_string($slug) || blank($slug) || ! is_array($headings) || ! array_is_list($headings) || ! $headings
                    || array_any($headings, fn ($heading) => ! is_string($heading) || blank($heading))) {
                    throw new \InvalidArgumentException("Invalid guide or task headings for [{$route}].");
                }
                $tasks[$route][$slug] = array_values(array_unique([...($tasks[$route][$slug] ?? []), ...$headings]));
            }
        }
    }

    /** @return list<string> */
    private function pages(): array
    {
        $pages = [];
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! str_starts_with($name, 'filament.') || ! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $class = $route->getControllerClass();
            if ($class && is_a($class, Page::class, true) && ! in_array($class, [HelpCenter::class, WhatsNew::class], true)) {
                $pages[] = $name;
            }
        }
        sort($pages);

        return $pages;
    }

    private function usableAction(string $name, Panel $panel): bool
    {
        $route = $this->router->getRoutes()->getByName($name);
        if (! $route instanceof Route || ! in_array('GET', $route->methods(), true)) {
            return false;
        }
        foreach ($route->parameterNames() as $key) {
            if (($key === 'tenant' && $panel->hasTenancy()) || isset($route->defaults[$key])
                || str_contains($route->uri(), '{'.$key.'?}')) {
                continue;
            }

            return false;
        }

        return true;
    }

    /** Match real headings with body text, ignoring code examples, comments and empty sections. */
    private function sections(DocumentationGuide $guide, array $slugs, array &$errors): array
    {
        $document = HTMLDocument::createFromString('<!doctype html><body>'.$guide->html(), LIBXML_NOERROR, 'UTF-8');
        $this->checkLinks($document, $guide, $slugs, $errors);
        $sections = [];
        $headings = [];
        $hasContent = false;
        foreach ($document->body->children as $element) {
            $text = Str::squish($element->textContent);
            if (preg_match('/^h([1-6])$/', $element->localName, $match)) {
                $level = (int) $match[1];
                $headings = array_filter($headings, fn ($key) => $key < $level, ARRAY_FILTER_USE_KEY);
                $headings[$level] = Str::lower($text);
            } elseif ($text !== '' && $element->localName !== 'pre') {
                if (str_starts_with($text, 'TODO:')) {
                    $errors[] = "[{$guide->slug}] Unfinished instructions.";

                    continue;
                }
                $hasContent = true;
                foreach ($headings as $heading) {
                    $sections[$heading] = true;
                }
            }
        }
        if (! $hasContent) {
            $errors[] = "[{$guide->slug}] No readable instructions.";
        }

        return $sections;
    }

    private function checkLinks(HTMLDocument $document, DocumentationGuide $guide, array $slugs, array &$errors): void
    {
        foreach ($document->querySelectorAll('a') as $link) {
            $href = trim($link->getAttribute('href') ?? '');
            if ($href === '' || $href === '#') {
                $errors[] = "[{$guide->slug}] Empty or unsafe link.";
            } elseif (str_starts_with($href, '?') || str_ends_with((string) parse_url($href, PHP_URL_PATH), '/help')) {
                parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
                if (isset($query['guide']) && ! in_array($query['guide'], $slugs, true)) {
                    $errors[] = "[{$guide->slug}] Unknown guide in [{$href}].";
                }
            }
        }
    }

    private function checkTours(DocumentationGuide $guide, array $pages, array &$errors): void
    {
        $seen = [];
        foreach (array_keys($guide->tours) as $pattern) {
            $routes = array_filter($pages, fn ($name) => Str::is($pattern, $name));
            if (! $routes) {
                $errors[] = "[{$guide->slug}] No page for tour [{$pattern}].";
            }
            foreach ($routes as $route) {
                if (! $guide->matchesRoute($route) || isset($seen[$route])) {
                    $errors[] = "[{$guide->slug}] Tour [{$pattern}] is unreachable on [{$route}].";
                }
                $seen[$route] = true;
            }
            $this->checkDestinations($guide, $pattern, $pages, $errors);
        }
    }

    private function checkDestinations(DocumentationGuide $guide, string $pattern, array $pages, array &$errors): void
    {
        try {
            foreach ($guide->tourSteps($pattern) as $step) {
                if ($step->nextRoute !== null && ! in_array($step->nextRoute, $pages, true)) {
                    $errors[] = "[{$guide->slug}] Missing tour destination [{$step->nextRoute}].";
                }
            }
        } catch (\InvalidArgumentException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
