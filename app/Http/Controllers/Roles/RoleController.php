<?php

namespace App\Http\Controllers\Roles;

use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        return view('roles.index');

    }
    public function create()
    {
        return view('roles.create');

    }
    public function edit(string $id)
    {
        $role = Role::query()
            ->where('guard_name', 'web')
            ->findOrFail($id);

        return view('roles.edit', ['roleId' => $role->id]);
    }
    public function manage()
    {
        return view('roles.manage-roles');
    }
}
