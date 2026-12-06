<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/console/dashboard';

    protected $maxAttempts = 8;

    protected $decayMinutes = 15;

    public function showLoginForm()
    {
        return view('auth.login');
    }

    protected function credentials(Request $request)
    {
        return ['email' => mb_strtolower(trim((string) $request->input('email'))), 'password' => $request->input('password')];
    }

    protected function authenticated(Request $request, $user)
    {
        if (! $user->active) {
            $this->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'This account has been switched off. Ask the administrator.']);
        }
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        return redirect()->intended($this->redirectPath());
    }

    protected function loggedOut(Request $request)
    {
        return redirect()->route('login');
    }
}
