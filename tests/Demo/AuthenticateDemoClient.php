<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** For the fictional Testbench panel only. Never use this in an application. */
final class AuthenticateDemoClient
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->server('REMOTE_ADDR') !== '127.0.0.1' || $request->getHost() !== '127.0.0.1'
            || $request->headers->has('Origin') || $request->headers->has('Forwarded') || $request->headers->has('X-Forwarded-For')) {
            return response()->json(['error' => 'Local clients only.'], 403);
        }

        $path = (string) getenv('GUIDANCE_DEMO_MCP_TOKEN_FILE');
        $token = is_file($path) && is_readable($path) ? trim((string) file_get_contents($path)) : '';
        if (! preg_match('/^[a-f0-9]{64}$/D', $token) || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['error' => 'Demo token required.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $request->setUserResolver(static fn (): DemoUser => DemoUser::makeReader());

        return $next($request);
    }
}
