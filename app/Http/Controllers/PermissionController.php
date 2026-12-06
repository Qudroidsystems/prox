<?php

namespace App\Http\Controllers;

use App\Models\Role;

/** What roles can be allowed to do (defined by the apps, in config/prox.php), and which roles have each one. */
class PermissionController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->orderBy('name')->get();
        $holders = [];
        foreach ($roles as $r) {
            foreach ($r->permissions as $p) {
                $holders[$p->name][] = $r;
            }
        }
        return view('permissions.index', ['pagetitle' => 'Permissions', 'catalog' => config('prox.permissions'), 'holders' => $holders]);
    }
}
