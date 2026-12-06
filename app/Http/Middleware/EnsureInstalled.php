<?php

namespace App\Http\Middleware;

use App\Support\Church;
use Closure;
use Illuminate\Http\Request;

/** Until the super admin exists, every page goes to the setup page. */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        if (! Church::installed()) {
            return redirect()->route('install');
        }
        return $next($request);
    }
}
