<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * Usage : role:admin  ou  role:producteur,acheteur
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (auth()->check() && in_array(auth()->user()->role, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Accès non autorisé.');
    }
}