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

        abort_unless($granted, 403);

        return $next($request);
    }
}
