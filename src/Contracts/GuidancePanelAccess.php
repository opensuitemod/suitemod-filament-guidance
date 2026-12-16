<?php

namespace OpenSuiteMod\FilamentGuidance\Contracts;

use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

interface GuidancePanelAccess
{
    public function allows(Authenticatable $actor, Panel $panel): bool;
}
