<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        if (Auth::user()->status !== 'Aktif') {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Akun anda tidak aktif. Hubungi Super Admin.');
        }

        return $next($request);
    }
}
