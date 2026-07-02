<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Please login to access this portal.');
        }

        if (Auth::user()->role !== $role) {
            abort(403, 'Access Denied: Your role does not have permission to view this panel.');
        }

        return $next($request);
    }
}
