<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** The permission catalogue in config/prox.php, kept in step with the Spatie tables. */
class Permissions
{
    /** ['live.control' => 'Put slides…', …] */
    public static function all(): array
    {
        $out = [];
        foreach (config('prox.permissions') as $items) {
            $out += $items;
        }
        return $out;
    }

    public static function exists(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    /** Keeps only permissions that exist, without repeats. */
    public static function clean($list): array
    {
        if (! is_array($list)) {
            return [];
        }
        $known = self::all();
        return array_values(array_unique(array_filter($list, fn ($p) => is_string($p) && isset($known[$p]))));
    }

    /** For the apps: [{group, permissions: [{key, label}]}]. */
    public static function groups(): array
    {
        $groups = [];
        foreach (config('prox.permissions') as $group => $items) {
            $groups[] = ['group' => $group, 'permissions' => array_map(fn ($k, $l) => ['key' => $k, 'label' => $l], array_keys($items), $items)];
        }
        return $groups;
    }

    /** Creates missing permissions, updates their group and wording, and removes ones no longer in the list. */
    public static function sync(): void
    {
        $keep = [];
        foreach (config('prox.permissions') as $group => $items) {
            foreach ($items as $key => $label) {
                Permission::updateOrCreate(['name' => $key, 'guard_name' => 'web'], ['title' => $group, 'description' => $label]);
                $keep[] = $key;
            }
        }
        Permission::whereNotIn('name', $keep)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** The ready-made roles (only the ones that are missing). */
    public static function seedStarterRoles(): void
    {
        self::sync();
        foreach (config('prox.starter_roles') as [$name, $color, $description, $perms]) {
            if (! Role::where('name', $name)->exists()) {
                Role::create(['name' => $name, 'guard_name' => 'web', 'color' => $color, 'description' => $description])
                    ->syncPermissions(self::clean($perms));
            }
        }
    }
}
