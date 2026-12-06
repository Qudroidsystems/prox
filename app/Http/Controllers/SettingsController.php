<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Church;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings', ['pagetitle' => 'Church Settings', 'churchName' => Setting::get('church_name', ''), 'logo' => Church::logoUrl()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'church_name' => 'required|string|max:120',
            'logo' => 'nullable|image|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);
        Setting::put('church_name', $data['church_name']);
        if ($request->hasFile('logo')) {
            Setting::put('church_logo', $request->file('logo')->store('church', 'public'));
        } elseif ($request->boolean('remove_logo')) {
            Setting::put('church_logo', null);
        }
        return back()->with('success', 'Church settings saved.');
    }
}
