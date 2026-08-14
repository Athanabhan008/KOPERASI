<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Usage in routes: ->middleware('role:Super Admin,Teller / Kasir')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! Auth::check() || ! in_array(Auth::user()->role, $roles)) {
            abort(403, 'Anda tidak memiliki akses ke modul ini.');
        }

        return $next($request);
    }
}
