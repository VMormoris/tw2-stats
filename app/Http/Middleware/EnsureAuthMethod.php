<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Responds with 404 when the route belongs to a way of signing in that isn't the
 * one in AUTH_METHOD
 */
class EnsureAuthMethod
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $method
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $method)
    {
        abort_unless(config('auth.method') === $method, 404);
        return $next($request);
    }
}
