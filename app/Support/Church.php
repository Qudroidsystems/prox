<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/** The church this server belongs to (name and logo shown on every page and sent to the apps). */
class Church
{
    public static function name(): string
    {
        return self::safe(fn () => Setting::get('church_name')) ?: config('app.name', 'SOLEDAYO Xpro');
    }

    public static function logoUrl(): ?string
    {
        $logo = self::safe(fn () => Setting::get('church_logo'));
        return $logo ? asset('storage/' . $logo) : null;
    }

    /** True once the super admin exists. */
    public static function installed(): bool
    {
        return (bool) self::safe(fn () => \App\Models\User::where('is_super', true)->exists());
    }

    private static function safe(callable $f)
    {
        try {
            return Schema::hasTable('settings') ? $f() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
