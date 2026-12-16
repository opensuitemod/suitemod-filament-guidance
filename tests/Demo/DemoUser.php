<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;

final class DemoUser extends User implements FilamentUser
{
    public static function makeReader(): self
    {
        return (new self)->forceFill(['id' => 1, 'name' => 'Alex Ruiz']);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'inventory';
    }
}
