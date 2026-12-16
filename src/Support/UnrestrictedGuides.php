<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationVisibility;

final class UnrestrictedGuides implements DocumentationVisibility
{
    public function visible(DocumentationGuide $guide, Authenticatable $actor): bool
    {
        return $guide->permissions === [] && $guide->roleAudiences === [] && $guide->feature === null;
    }
}
