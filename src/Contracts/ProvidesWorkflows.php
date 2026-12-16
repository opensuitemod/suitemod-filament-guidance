<?php

namespace OpenSuiteMod\FilamentGuidance\Contracts;

/** Independent expectations for guidance:check. Only loaded during an audit. */
interface ProvidesWorkflows extends DocumentationProvider
{
    /** @return array<string, array<string, list<string>>> Exact page route => guide slug => required headings. */
    public function workflows(): array;
}
