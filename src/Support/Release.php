<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Str;

final readonly class Release
{
    public function __construct(
        public string $identifier,
        public string $title,
        public string $summary,
        public string $publishedOn,
        private string $contentPath,
        public ?string $actionRoute = null,
        public ?string $actionLabel = null,
    ) {}

    public function html(): string
    {
        if (! is_file($this->contentPath) || ! is_readable($this->contentPath)) {
            throw new FileNotFoundException("Missing or unreadable release [{$this->identifier}].");
        }

        $content = file_get_contents($this->contentPath);

        if ($content === false) {
            throw new FileNotFoundException("Unable to read release [{$this->identifier}].");
        }

        return Str::markdown($content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function publishedOnLabel(): string
    {
        return CarbonImmutable::parse($this->publishedOn)->locale(app()->getLocale())->isoFormat('LL');
    }
}
