<?php

namespace App\Http\Middleware;

use App\Repositories\WorldRepository;
use Closure;
use Illuminate\Http\Request;

/**
 * Responds with 404 when the requested world isn't in the worlds table. Every
 * world is in the tw2-stats database, so the services filter by its id.
 */
class EnsureWorldExists
{
    public function __construct(private WorldRepository $worlds) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $world = $request->route('world');
        if ($world !== null && !$this->worlds->exists($world)) {
            abort(404);
        }
        return $next($request);
    }
}
