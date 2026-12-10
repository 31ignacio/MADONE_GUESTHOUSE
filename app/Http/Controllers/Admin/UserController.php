<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::with('role')->orderBy('name')->get(), 'roles' => Role::orderBy('id')->get()]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email', 'phone' => 'nullable|string|max:30',
            'role_id' => 'required|exists:roles,id', 'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        $u = User::create($v + ['is_active' => true]);
        AuditLog::record('user.created', $u, ['role' => $u->role?->name]);
        return back()->with('success', 'Utilisateur créé.');
    }

    public function update(Request $r, User $user)
    {
        $v = $r->validate([
            'name' => 'required|string|max:120', 'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:30', 'role_id' => 'required|exists:roles,id',
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);
        $active = $r->boolean('is_active');
        if ($user->id === $r->user()->id && (!$active || (int) $v['role_id'] !== $user->role_id)) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte ni changer votre propre rôle.');
        }
        if (empty($v['password'])) unset($v['password']);
        $user->update($v + ['is_active' => $active]);
        AuditLog::record('user.updated', $user, ['active' => $active, 'role' => $user->role?->name]);
        return back()->with('success', 'Utilisateur mis à jour.');
    }

    public function roles()
    {
        return view('admin.users.roles', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('group')->orderBy('id')->get()->groupBy('group'),
        ]);
    }

    public function roleUpdate(Request $r, Role $role)
    {
        if ($role->name === 'admin') return back()->with('error', 'Le rôle Administrateur conserve toutes les permissions.');
        $ids = Permission::whereIn('name', (array) $r->input('permissions', []))->pluck('id');
        $role->permissions()->sync($ids);
        AuditLog::record('role.updated', $role, ['permissions' => $ids->count()]);
        return back()->with('success', 'Permissions du rôle « ' . $role->label . ' » enregistrées.');
    }
}
