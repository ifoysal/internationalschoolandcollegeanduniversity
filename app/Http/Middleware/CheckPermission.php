<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Usage: ->middleware('permission:students.view')
     * Multiple permissions may be passed comma-separated (any-of).
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $granted = collect($permissions)->contains(
            fn (string $key) => $user->hasPermission(trim($key))
        );

        if (! $granted) {
            \App\Models\SecurityEvent::create([
                'user_id' => $user->id,
                'event_type' => 'permission_denied',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'meta' => [
                    'permissions' => $permissions,
                    'path' => $request->path(),
                    'method' => $request->method(),
                ],
            ]);
        }

        abort_unless($granted, 403);

        return $next($request);
    }
}
