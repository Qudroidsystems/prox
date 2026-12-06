<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class DashboardController extends Controller
{
    public function index()
    {
        $me = auth()->user();
        return view('dashboard', [
            'pagetitle' => 'Dashboard',
            'me' => $me,
            'stats' => [
                'people' => User::count(),
                'active' => User::where('active', true)->count(),
                'roles' => Role::count(),
                'programs' => Program::where('active', true)->count(),
                'devices' => PersonalAccessToken::where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->where('last_used_at', '>', now()->subDay())->count(),
            ],
            'recent' => User::orderByDesc('created_at')->limit(6)->get(),
            'signedIn' => User::whereNotNull('last_login_at')->orderByDesc('last_login_at')->limit(6)->get(),
            'ending' => RoleAssignment::with(['user', 'role', 'program'])->whereNotNull('ends_at')
                ->whereBetween('ends_at', [now(), now()->addDays(14)])->orderBy('ends_at')->limit(6)->get(),
            'myRoles' => $me->roleBadges(),
            'myDevices' => $me->tokens()->orderByDesc('last_used_at')->get(),
        ]);
    }
}
