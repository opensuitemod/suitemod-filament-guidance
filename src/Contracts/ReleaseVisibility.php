<?php

namespace OpenSuiteMod\FilamentGuidance\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface ReleaseVisibility
{
    public function visible(Authenticatable $actor): bool;
}
