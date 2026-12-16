<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class DocumentationGuide
{
    /**
     * @param  list<string>  $audiences
     * @param  list<BackedEnum|string>  $permissions
     * @param  list<string>  $contextRoutes
     * @param  list<string>  $checklist
     * @param  list<BackedEnum|string>  $roleAudiences
     * @param  array<string, list<GuideStep>>  $tours  Steps by page route pattern.
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $category,
        public string $summary,
        public array $audiences,
        public array $permissions,
        public array $contextRoutes,
        public ?string $actionRoute,
        public string $actionLabel,
        public array $checklist,
        private string $contentPath,
        public int $sort = 0,
        public array $roleAudiences = [],
        public ?string $updatedOn = null,
        public BackedEnum|string|null $feature = null,
        public PermissionMatch $permissionMatch = PermissionMatch::Any,
        public array $tours = [],
    ) {}

    /** Applications supply their permission checker; no role library is required. */
    public function permissionsSatisfiedBy(callable $allows): bool
    {
        if ($this->permissions === []) {
            return true;
        }

        return $this->permissionMatch === PermissionMatch::All
            ? collect($this->permissions)->every($allows)
            : collect($this->permissions)->contains($allows);
    }

    public function markdown(): string
    {
        if (! is_file($this->contentPath) || ! is_readable($this->contentPath)) {
            throw new FileNotFoundException("Missing or unreadable documentation guide [{$this->slug}].");
        }

        $content = file_get_contents($this->contentPath);

        if ($content === false) {
            throw new FileNotFoundException("Unable to read documentation guide [{$this->slug}].");
        }

        return $content;
    }

    public function html(): string
    {
        return Str::markdown($this->markdown(), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function version(): string
    {
        return substr(sha1($this->markdown().'|'.implode('|', $this->checklist)), 0, 12);
    }

    public function updatedOnLabel(): ?string
    {
        return $this->updatedOn === null ? null : CarbonImmutable::parse($this->updatedOn)->locale(app()->getLocale())->isoFormat('LL');
    }

    public function matchesRoute(?string $routeName): bool
    {
        return $routeName !== null
            && collect($this->contextRoutes)->contains(fn (string $pattern): bool => Str::is($pattern, $routeName));
    }

    /** @return list<GuideStep> Validate every step before applying actor-specific conditions. */
    public function tourSteps(string $pattern): array
    {
        return $this->validateSteps($pattern, $this->tours[$pattern]);
    }

    private function validateSteps(string $pattern, mixed $steps): array
    {
        if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
            throw new InvalidArgumentException("Guide [{$this->slug}] needs an ordered list of steps for [{$pattern}].");
        }
        $seen = [];
        foreach ($steps as $index => $step) {
            if (! $step instanceof GuideStep || isset($seen[$step->target])) {
                throw new InvalidArgumentException("Guide [{$this->slug}] must use GuideStep instances with distinct targets.");
            }
            $seen[$step->target] = true;
            if ($step->nextRoute !== null && ($index !== array_key_last($steps)
                || ! $this->matchesRoute($step->nextRoute)
                || ! Str::is(array_keys($this->tours), $step->nextRoute))) {
                throw new InvalidArgumentException("Guide [{$this->slug}] can only continue from its last step to a page with a tour in this guide.");
            }
        }

        return $steps;
    }

    /** @param non-empty-list<string> $terms Lowercase search terms. */
    public function searchRank(array $terms): ?int
    {
        $title = Str::lower($this->title);
        if (Str::containsAll($title, $terms)) {
            return 0;
        }

        $metadata = Str::lower(implode(' ', [
            $title, $this->category, $this->summary, ...$this->audiences, ...$this->checklist,
        ]));
        if (Str::containsAll($metadata, $terms)) {
            return 1;
        }

        // Only read the body if needed. Render Markdown only for the selected guide.
        return Str::containsAll($metadata.' '.Str::lower(strip_tags($this->markdown())), $terms) ? 2 : null;
    }
}
