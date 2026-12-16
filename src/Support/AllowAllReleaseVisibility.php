<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use OpenSuiteMod\FilamentGuidance\Contracts\ReleaseVisibility;

final class AllowAllReleaseVisibility implements ReleaseVisibility
{
    public function visible(Authenticatable $actor): bool
    {
        return true;
    }
}
