<?php

namespace App\Support;

/** The sidebar menu and the ⌘K search list, shown only where the signed-in person's role allows. */
class ProxNav
{
    public static function items(): array
    {
        return [
            ['Dashboard', 'dashboard', 'ri-dashboard-2-line', null, 'Dashboards', ['home', 'overview']],
            ['People', 'people.index', 'ri-team-line', 'users.manage', 'People & Roles', ['users', 'accounts', 'members', 'staff']],
            ['Roles', 'roles.index', 'ri-shield-user-line', 'roles.manage', 'People & Roles', ['permissions', 'access']],
            ['Permissions', 'permissions.index', 'ri-lock-2-line', 'roles.manage', 'People & Roles', ['rights', 'access']],
            ['Programmes', 'programs.index', 'ri-calendar-event-line', 'programs.manage', 'Church', ['services', 'events', 'sunday']],
            ['Xpro Sales', 'sales.overview', 'ri-shopping-bag-3-line', 'licences.manage', 'SOLEDAYO Xpro', ['licences', 'licenses', 'payments', 'trials', 'downloads', 'versions', 'paystack']],
            ['Church Settings', 'settings', 'ri-settings-3-line', 'settings.manage', 'Church', ['name', 'logo']],
            ['My Account', 'account', 'ri-user-settings-line', null, 'My Account', ['password', 'profile']],
        ];
    }

    public static function visible(): array
    {
        $u = auth()->user();
        return array_values(array_filter(self::items(), fn ($i) => $u && ($i[3] === null || $u->can($i[3]))));
    }

    public static function spotlight(): array
    {
        return array_map(fn ($i) => [
            'title' => $i[0], 'url' => route($i[1]), 'icon' => 'mdi-' . match ($i[1]) {
                'dashboard' => 'gauge', 'people.index' => 'account-group', 'roles.index' => 'shield-account',
                'permissions.index' => 'lock', 'programs.index' => 'calendar-star', 'sales.overview' => 'shopping', 'settings' => 'cog', default => 'account-circle',
            }, 'category' => $i[4], 'keywords' => $i[5],
        ], self::visible());
    }
}
