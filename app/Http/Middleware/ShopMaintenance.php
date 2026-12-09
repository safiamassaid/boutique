<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ShopMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        if (setting('maintenance') === '1' && ! $request->user()) {
            return response()->view('site.maintenance', [], 503);
        }

        return $next($request);
    }
}
