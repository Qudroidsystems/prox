<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** My own account: details, password, and the devices (apps) signed in. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        $me = $request->user();
        return view('account', [
            'pagetitle' => 'My Account',
            'me' => $me,
            'assignments' => $me->assignments()->get()->sortBy(fn ($a) => $a->role->name),
            'devices' => $me->tokens()->orderByDesc('last_used_at')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($me->id)],
            'phone' => 'nullable|string|max:40',
            'avatar' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = basename($request->file('avatar')->store('avatars', 'public'));
        } else {
            unset($data['avatar']);
        }
        $data['email'] = mb_strtolower(trim($data['email']));
        $me->update($data);
        return back()->with('success', 'Your details are saved.');
    }

    public function password(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'current' => 'required|string',
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);
        if (! Hash::check($data['current'], $me->password)) {
            return back()->withErrors(['current' => 'The current password is not right.']);
        }
        $me->update(['password' => $data['password']]);
        $me->tokens()->delete(); // the apps ask for the new password
        return back()->with('success', 'Password changed. Your apps will ask you to sign in again.');
    }

    public function forgetDevice(Request $request, int $token)
    {
        $request->user()->tokens()->where('id', $token)->delete();
        return back()->with('success', 'That device is signed out.');
    }
}
