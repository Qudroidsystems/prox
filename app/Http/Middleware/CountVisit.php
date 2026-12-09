<?php

namespace App\Http\Middleware;

use App\Support\SiteStats;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Counts views of the website's pages (GET pages that answered 200, not bots). */
class CountVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent())) {
            try {
                SiteStats::countVisit($request->path(), $request->ip());
            } catch (Throwable $e) {
                report($e); // counting must never break a page
            }
        }
        return $response;
    }
}
