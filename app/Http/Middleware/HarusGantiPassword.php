<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HarusGantiPassword
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->harus_ganti_password) {
            if (! $request->routeIs('ganti-password*') && ! $request->routeIs('logout')) {
                return redirect()->route('ganti-password');
            }
        }

        return $next($request);
    }
}
