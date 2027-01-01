<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class OfficerMiddleware
{
    public function handle($request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Allow admin, staff, and finance officers
        if (!in_array(strtolower(trim($user->Role)), ['admin', 'staff', 'finance'])) {
            abort(403, 'Unauthorized. Only KTMB officers can access this page.');
        }

        return $next($request);
    }
}