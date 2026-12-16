<?php

namespace OpenSuiteMod\FilamentGuidance\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use OpenSuiteMod\FilamentGuidance\Support\ReleaseNotifier;
use Symfony\Component\HttpFoundation\Response;

final class NotifyUserOfNewReleases
{
    public function __construct(private readonly ReleaseNotifier $notifier) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $routes = config('suitemod-filament-guidance.notification_routes', []);
        $user = Filament::auth()->user();

        if ($response->isSuccessful() && $request->isMethod('GET')
            && is_array($routes) && $routes !== [] && $request->routeIs($routes) && $user instanceof User) {
            $this->notifier->notify($user);
        }

        return $response;
    }
}
