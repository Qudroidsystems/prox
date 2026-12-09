<?php

use App\Http\Controllers\Api\AiApiController as Ai;
use App\Http\Controllers\Api\ConnectApiController as Connect;
use App\Http\Controllers\Api\FeedbackApiController as Feedback;
use App\Http\Controllers\Api\LicenseApiController as Licences;
use App\Http\Controllers\Api\ProxApiController as Api;
use App\Http\Controllers\Api\UpdatesApiController as Updates;
use Illuminate\Support\Facades\Route;

// SOLEDAYO apps:  https://<site>/api/prox/...   (answers are JSON: errors are {"error", "message"})
Route::prefix('prox')->group(function () {
    Route::get('/', [Api::class, 'health']);
    Route::get('health', [Api::class, 'health']);
    Route::post('setup', [Api::class, 'setup'])->middleware('throttle:10,1');
    Route::post('auth/login', [Api::class, 'login']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('auth/logout', [Api::class, 'logout']);
        Route::get('me', [Api::class, 'me']);
        Route::post('me/password', [Api::class, 'changePassword']);
        Route::get('permissions', [Api::class, 'permissions']);

        Route::get('users', [Api::class, 'users']);
        Route::post('users', [Api::class, 'createUser']);
        Route::patch('users/{user}', [Api::class, 'updateUser']);
        Route::delete('users/{user}', [Api::class, 'deleteUser']);
        Route::post('users/{user}/password', [Api::class, 'resetPassword']);
        Route::get('users/{user}/roles', [Api::class, 'userRoles']);
        Route::post('users/{user}/roles', [Api::class, 'assignRole']);
        Route::delete('assignments/{assignment}', [Api::class, 'removeAssignment']);

        Route::get('roles', [Api::class, 'roles']);
        Route::post('roles', [Api::class, 'saveRole']);
        Route::patch('roles/{role}', [Api::class, 'saveRole']);
        Route::delete('roles/{role}', [Api::class, 'deleteRole']);

        Route::get('programs', [Api::class, 'programs']);
        Route::post('programs', [Api::class, 'saveProgram']);
        Route::patch('programs/{program}', [Api::class, 'saveProgram']);
        Route::delete('programs/{program}', [Api::class, 'deleteProgram']);

        // SOLEDAYO Connect (phones) and the SoleXpro inbox
        Route::prefix('connect')->group(function () {
            Route::get('home', [Connect::class, 'home']);
            Route::get('live', [Connect::class, 'live']);
            Route::post('live', [Connect::class, 'setLive'])->middleware('throttle:120,1');
            Route::get('songs', [Connect::class, 'songs']);
            Route::post('songs', [Connect::class, 'shareSongs']);
            Route::post('requests', [Connect::class, 'send'])->middleware('throttle:30,1');
            Route::get('requests', [Connect::class, 'mine']);
            Route::delete('requests/{request}', [Connect::class, 'withdraw']);
            Route::get('requests/{request}/picture', [Connect::class, 'picture']);
            Route::get('inbox', [Connect::class, 'inbox']);
            Route::post('requests/{request}/review', [Connect::class, 'review']);
            Route::get('messages', [Connect::class, 'messages']);
            Route::post('messages', [Connect::class, 'say'])->middleware('throttle:60,1');
        });

        // AI help (Claude, with the church's key kept on this server)
        Route::prefix('ai')->group(function () {
            Route::get('status', [Ai::class, 'status']);
            Route::middleware('throttle:30,1')->group(function () {
                Route::post('passages', [Ai::class, 'passages']);
                Route::post('slides', [Ai::class, 'slides']);
                Route::post('summary', [Ai::class, 'summary']);
                Route::post('outline', [Ai::class, 'outline']);
                Route::post('translate', [Ai::class, 'translate']);
                Route::post('word', [Ai::class, 'word']);
                Route::post('songs', [Ai::class, 'songs']);
            });
        });
    });
});

// SoleXpro licences:  https://<site>/api/v1/...  (the trial, activating a key, checking in, new versions)
Route::prefix('v1')->middleware('throttle:30,1')->group(function () {
    Route::post('trial', [Licences::class, 'trial']);
    Route::post('activate', [Licences::class, 'activate']);
    Route::post('deactivate', [Licences::class, 'deactivate']);
    Route::post('check', [Licences::class, 'check']);
    Route::get('releases/latest', [Licences::class, 'latest']);

    // New versions (with notes since the installed one) and the content library.
    Route::get('updates', [Updates::class, 'updates']);
    Route::get('library', [Updates::class, 'library']);
    Route::get('library/{slug}/download', [Updates::class, 'download'])->name('library.download');

    // Crash reports, bug reports and ideas sent from inside the apps.
    Route::post('feedback', [Feedback::class, 'store'])->middleware('throttle:10,1');
});
