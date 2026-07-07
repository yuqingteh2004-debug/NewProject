<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Please login to access this portal.');
        }

        // Check if user's role is in the allowed roles
        if (!in_array(Auth::user()->role, $roles)) {
            abort(403, 'Access Denied: Your role does not have permission for this action.');
        }

        return $next($request);
    }
}
