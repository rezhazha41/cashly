<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Outlet;

class EnsureOutletSetup
{
    /**
     * If no outlet exists, force redirect to setup.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip check for setup route itself and logout
        if ($request->routeIs('setup.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        // Skip for non-authenticated users
        if (!$request->user()) {
            return $next($request);
        }

        // Only super-admin/owner should be forced to setup
        if ($request->user()->hasRole(['super-admin', 'owner'])) {
            if (Outlet::count() === 0) {
                return redirect()->route('setup.index');
            }
        }

        return $next($request);
    }
}
