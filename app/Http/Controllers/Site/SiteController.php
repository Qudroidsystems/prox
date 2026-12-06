<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Release;
use App\Support\Licensing;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home');
    }

    /** SOLEDAYO Xpro: downloads and plans. */
    public function pricing()
    {
        return view('site.pricing', [
            'plans' => Licensing::plans('xpro'),
            'mac' => Release::newest('macos'),
            'windows' => Release::newest('windows'),
        ]);
    }

    /** SOLEDAYO X, the service and event timer: what it does, downloads and its own plans. */
    public function timer()
    {
        return view('site.timer', [
            'plans' => Licensing::plans('timer'),
            'mac' => Release::newest('macos', 'timer'),
            'windows' => Release::newest('windows', 'timer'),
        ]);
    }

    /** /download/mac, /download/windows (Xpro) and /soledayo-x/download/… (the timer): the newest installer. */
    public function download(string $platform, string $product = 'xpro')
    {
        $rel = Release::newest($platform === 'mac' ? 'macos' : $platform, $product);
        $back = $product === 'timer' ? 'timer' : 'pricing';
        return $rel ? redirect()->away($rel->url) : redirect()->route($back)->with('notice', 'That download is not ready yet. Please check back soon.');
    }

    public function downloadTimer(string $platform)
    {
        return $this->download($platform, 'timer');
    }
}
