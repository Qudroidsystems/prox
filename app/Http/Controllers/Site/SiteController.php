<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

use App\Models\Release;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home');
    }

    public function pricing()
    {
        return view('site.pricing', [
            'plans' => config('xpro.plans'),
            'mac' => Release::newest('macos'),
            'windows' => Release::newest('windows'),
        ]);
    }

    /** /download/mac and /download/windows: the newest installer. */
    public function download(string $platform)
    {
        $rel = Release::newest($platform === 'mac' ? 'macos' : $platform);
        return $rel ? redirect()->away($rel->url) : redirect()->route('pricing')->with('notice', 'That download is not ready yet. Please check back soon.');
    }
}
