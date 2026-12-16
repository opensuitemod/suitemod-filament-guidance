<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

final class ReleaseCatalog
{
    /** @return Collection<int, Release> */
    public function visibleTo(Authenticatable $actor): Collection
    {
        $releases = collect(FilamentGuidancePlugin::current()?->getReleases($actor) ?? [])
            ->map(function (mixed $release): Release {
                if (! is_array($release)) {
                    throw new InvalidArgumentException('Each release must be an array.');
                }

                foreach (['identifier', 'title', 'summary', 'published_on', 'content_path'] as $key) {
                    if (! isset($release[$key]) || ! is_string($release[$key]) || trim($release[$key]) === '') {
                        throw new InvalidArgumentException("Release field [{$key}] is required.");
                    }
                }

                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $release['published_on']);
                if (! $date || $date->format('Y-m-d') !== $release['published_on']) {
                    throw new InvalidArgumentException('Release dates must use YYYY-MM-DD.');
                }

                return new Release(
                    identifier: $release['identifier'],
                    title: $release['title'],
                    summary: $release['summary'],
                    publishedOn: $release['published_on'],
                    contentPath: $release['content_path'],
                    actionRoute: $release['action_route'] ?? null,
                    actionLabel: $release['action_label'] ?? null,
                );
            })->sortByDesc('publishedOn')->values();

        if ($releases->pluck('identifier')->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Release identifiers must be unique.');
        }

        return $releases;
    }

    public function latest(Authenticatable $actor): ?Release
    {
        return $this->visibleTo($actor)->first();
    }
}
