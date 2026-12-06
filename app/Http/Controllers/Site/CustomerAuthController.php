<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        return view('site.auth.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::guard('customer')->attempt($d, $r->boolean('remember'))) {
            return back()->withErrors(['email' => 'That email and password do not match an account.'])->onlyInput('email');
        }
        $r->session()->regenerate();
        return redirect()->intended(route('site.account'));
    }

    public function showRegister()
    {
        return view('site.auth.register');
    }

    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'church' => 'nullable|string|max:160',
            'email' => 'required|email|max:190|unique:customers,email',
            'country' => 'nullable|string|max:60',
            'phone' => 'nullable|string|max:40',
            'password' => 'required|string|min:8|confirmed',
        ], ['email.unique' => 'An account with that email already exists. Sign in instead.']);
        $u = Customer::create($d);
        Auth::guard('customer')->login($u);
        $r->session()->regenerate();
        return redirect()->intended(route('site.account'));
    }

    public function logout(Request $r)
    {
        Auth::guard('customer')->logout();
        $r->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('site.auth.forgot');
    }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::broker('customers')->sendResetLink($r->only('email'));
        // Same answer either way, so the form does not tell who has an account.
        return back()->with('notice', 'If that email has an account, a link to choose a new password is on its way.');
    }

    public function showReset(Request $r, string $token)
    {
        return view('site.auth.reset', ['token' => $token, 'email' => $r->query('email', '')]);
    }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed']);
        $status = Password::broker('customers')->reset($r->only('email', 'password', 'password_confirmation', 'token'), function (Customer $u, string $password) {
            $u->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($u));
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('site.login')->with('notice', 'Your password is changed. Sign in with the new one.')
            : back()->withErrors(['email' => 'That link has expired or is not right. Ask for a new one.']);
    }
}
