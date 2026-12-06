<?php

namespace App\Http\Controllers;

use App\Support\Church;
use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** First visit: create the super admin (and the ready-made roles). Closed for good afterwards. */
class InstallController extends Controller
{
    public function show()
    {
        if (Church::installed()) {
            return redirect()->route('login');
        }
        return view('install', ['pagetitle' => 'Set up']);
    }

    public function store(Request $request)
    {
        if (Church::installed()) {
            return redirect()->route('login');
        }
        $data = $request->validate(Installer::rules() + ['password_confirmation' => 'required|same:password']);
        $user = Installer::install($data);
        $user->forceFill(['last_login_at' => now()])->save();
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success', 'Welcome! The church server is ready. Add people and give them roles next.');
    }
}
