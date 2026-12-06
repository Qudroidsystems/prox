<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Hands out the files in public/ (stylesheets, scripts, fonts, pictures) at /assets/… .
 *
 * For hosting where the web server will not serve those files itself, for example nginx in front of
 * Apache refusing files reached through a linked public_html. Turn it on in .env:
 *     ASSET_URL=https://your-domain/assets
 * Then every asset('css/site.css') becomes /assets/css/site.css, which Laravel answers.
 */
class AssetController extends Controller
{
    private const TYPES = [
        'css' => 'text/css; charset=UTF-8', 'js' => 'application/javascript; charset=UTF-8', 'mjs' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json', 'map' => 'application/json', 'txt' => 'text/plain; charset=UTF-8',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'ico' => 'image/x-icon', 'avif' => 'image/avif',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'eot' => 'application/vnd.ms-fontobject',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'pdf' => 'application/pdf',
    ];

    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        $type = self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        $file = realpath(public_path($path));
        // Only files of the kinds above, and only inside public/ or the uploads (storage/app/public).
        $allowed = array_filter([realpath(public_path()), realpath(storage_path('app/public'))]);
        $inside = $file && collect($allowed)->contains(fn ($dir) => str_starts_with($file, $dir . DIRECTORY_SEPARATOR));
        abort_unless($type && $inside && is_file($file), 404);

        $response = new BinaryFileResponse($file, 200, [
            'Content-Type' => $type,
            // Pages add ?v=… to files that change, so they can be kept for a week.
            'Cache-Control' => 'public, max-age=604800',
        ], true, null, false, true);
        $response->isNotModified($request);
        return $response;
    }
}
