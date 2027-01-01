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

        // Allow admin and staff accounts; Finance access is checked by department in the controller
        if (!in_array(strtolower(trim($user->Role)), ['admin', 'staff'])) {
            abort(403, 'Unauthorized. Only KTMB officers can access this page.');
        }

        return $next($request);
    }
}