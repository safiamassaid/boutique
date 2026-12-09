<?php

namespace App\Http\Middleware;

use App\Support\Cart;
use Closure;
use Illuminate\Http\Request;

/** Le panier et la commande en ligne peuvent être coupés depuis le tableau de bord. */
class CartEnabled
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Cart::enabled(), 404);

        return $next($request);
    }
}
