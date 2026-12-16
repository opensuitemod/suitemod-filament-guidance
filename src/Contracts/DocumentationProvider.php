<?php

namespace OpenSuiteMod\FilamentGuidance\Contracts;

use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

interface DocumentationProvider
{
    /** @return list<DocumentationGuide> */
    public function guides(): array;
}
