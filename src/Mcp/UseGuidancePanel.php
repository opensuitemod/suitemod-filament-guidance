<?php

namespace OpenSuiteMod\FilamentGuidance\Mcp;

use Closure;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use OpenSuiteMod\FilamentGuidance\Contracts\GuidancePanelAccess;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use Symfony\Component\HttpFoundation\Response;

/** Run after the host's authentication, token scope and tenant binding middleware. */
final class UseGuidancePanel
{
    public function __construct(private readonly ?GuidancePanelAccess $access = null) {}

    public function handle(Request $request, Closure $next, string $panelId): Response
    {
        $actor = $request->user();
        abort_unless($actor instanceof Authenticatable, 401);
        $panel = Filament::getPanels()[$panelId] ?? null;
        abort_unless($panel && ($actor instanceof FilamentUser || $this->access !== null), 403);
        if ($actor instanceof FilamentUser) {
            abort_unless($actor->canAccessPanel($panel), 403);
        }
        if ($this->access !== null) {
            abort_unless($this->access->allows($actor, $panel), 403);
        }

        $tenant = null;
        if ($model = $panel->getTenantModel()) {
            $tenant = $request->route('tenant');
            abort_unless($tenant instanceof $model && $actor instanceof HasTenants && $actor->canAccessTenant($tenant), 403);
        }

        $previousPanel = Filament::getCurrentPanel();
        $previousTenant = Filament::getTenant();
        try {
            Filament::setCurrentPanel($panel);
            Filament::setTenant($tenant, isQuiet: true);
            abort_unless(FilamentGuidancePlugin::current() !== null, 403);
            $request->attributes->set(self::class, $actor);
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } finally {
            $request->attributes->remove(self::class);
            Filament::setTenant($previousTenant, isQuiet: true);
            Filament::setCurrentPanel($previousPanel);
        }
    }

    /** A tool mounted without this middleware must never fall back to the default panel. */
    public static function actor(): Authenticatable
    {
        $actor = request()->attributes->get(self::class);
        abort_unless($actor instanceof Authenticatable, 403);

        return $actor;
    }
}
