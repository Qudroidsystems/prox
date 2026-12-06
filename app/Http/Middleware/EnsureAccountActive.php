<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A switched-off account is signed out at once, on the website and in the apps. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->active) {
            if ($request->is('api/*')) {
                $user->currentAccessToken()?->delete();
                return response()->json(['error' => 'disabled', 'message' => 'This account has been switched off. Ask the administrator.'], 401);
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors(['email' => 'This account has been switched off. Ask the administrator.']);
        }
        return $next($request);
    }
}
