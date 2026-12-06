<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Creates the first account (the super admin) and the ready-made roles. Runs only once. */
class Installer
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', Password::min(8)],
            'church' => ['nullable', 'string', 'max:120'],
        ];
    }

    public static function install(array $data): User
    {
        if (Church::installed()) {
            throw ValidationException::withMessages(['email' => 'The server is already set up. Sign in with the super admin account.']);
        }
        return DB::transaction(function () use ($data) {
            Permissions::seedStarterRoles();
            if (! empty($data['church'])) {
                Setting::put('church_name', $data['church']);
            }
            Setting::put('installed_at', (string) now()->timestamp);
            return User::create([
                'name' => $data['name'],
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'department' => 'Media',
                'is_super' => true,
                'active' => true,
            ]);
        });
    }
}
