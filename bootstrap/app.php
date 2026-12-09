<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Stylesheets, scripts and pictures through Laravel (see AssetController), without sessions or cookies.
        then: function () {
            \Illuminate\Support\Facades\Route::get('/assets/{path}', \App\Http\Controllers\AssetController::class)
                ->where('path', '.*')->name('assets');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureAccountActive::class,
            'installed' => \App\Http\Middleware\EnsureInstalled::class,
            'count' => \App\Http\Middleware\CountVisit::class,
        ]);
        // Website customers sign in at /login; church staff at /console/login.
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('console*') ? route('login') : route('site.login'));
        $middleware->redirectUsersTo(fn (Request $r) => $r->is('console*') ? route('dashboard') : route('site.account'));
        // Paystack's server posts payment news here (checked by its signature instead).
        $middleware->validateCsrfTokens(except: ['paystack/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The apps always get JSON: {"error": code, "message": words to show}.
        $api = fn (Request $r) => $r->is('api/*');
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $api($r) || $r->expectsJson());

        $out = fn (int $status, string $code, string $message) => response()->json(['error' => $code, 'message' => $message], $status);

        $exceptions->render(function (Throwable $e, Request $r) use ($api, $out) {
            if (! $api($r)) {
                return null;
            }
            return match (true) {
                $e instanceof ValidationException => $out(422, 'invalid', collect($e->errors())->flatten()->first() ?? 'Something is missing.'),
                $e instanceof AuthenticationException => $out(401, 'not_signed_in', 'Please sign in again.'),
                $e instanceof AuthorizationException => $out(403, 'not_allowed', $e->getMessage() ?: 'Your role does not allow this.'),
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => $out(404, 'not_found', 'No such address or record on this server.'),
                $e instanceof ThrottleRequestsException => $out(429, 'too_many_attempts', 'Too many tries. Wait a little and try again.'),
                $e instanceof QueryException && (str_contains($e->getMessage(), 'UNIQUE') || str_contains($e->getMessage(), 'Duplicate'))
                    => $out(409, 'exists', 'That already exists (the email or name is taken).'),
                $e instanceof HttpExceptionInterface => $out($e->getStatusCode(), 'error', $e->getMessage() ?: 'The server said no.'),
                default => config('app.debug') ? null : $out(500, 'server', 'Something went wrong on the server.'),
            };
        });
    })->create();
