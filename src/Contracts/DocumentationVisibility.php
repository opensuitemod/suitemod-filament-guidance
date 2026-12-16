<?php

namespace OpenSuiteMod\FilamentGuidance\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

interface DocumentationVisibility
{
    public function visible(DocumentationGuide $guide, Authenticatable $actor): bool;
}
