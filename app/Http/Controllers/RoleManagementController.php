<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\ActivityLogger;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementController extends Controller
{
    public function index()
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->where('name', '!=', 'admin')
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(function (Role $role) {
                $role->users_count = DB::table(config('permission.table_names.model_has_roles'))
                    ->where('role_id', $role->id)
                    ->where('model_type', \App\Models\User::class)
                    ->count();

                return $role;
            });

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $permissionGroups = $this->permissionGroups($permissions);

        return view('admin.roles.index', compact('roles', 'permissions', 'permissionGroups'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedRoleData($request);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('role created', $role->name . ' role was created.', $role, $request);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->name === 'admin', 404);

        $data = $this->validatedRoleData($request, $role);
        $permissions = $data['permissions'] ?? [];

        if ($role->name === 'Super Admin' && (empty($permissions) || $data['name'] !== 'Super Admin')) {
            return back()->withInput()->withErrors([
                'role' => 'Super Admin must keep its name and permissions.',
            ]);
        }

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('role updated', $role->name . ' role was updated.', $role, $request);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role)
    {
        abort_if($role->name === 'admin', 404);

        if ($role->name === 'Super Admin') {
            return back()->withErrors(['role' => 'Super Admin role cannot be deleted.']);
        }

        $usersCount = DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $role->id)
            ->where('model_type', \App\Models\User::class)
            ->count();

        if ($usersCount > 0) {
            return back()->withErrors(['role' => 'Reassign users before deleting this role.']);
        }

        $roleName = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('role deleted', $roleName . ' role was deleted.', null, $request);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    private function validatedRoleData(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role?->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);
    }

    private function permissionGroups($permissions): array
    {
        $groups = [
            'Dashboard' => ['view dashboard'],
            'Users' => ['manage users', 'create users', 'edit users', 'delete users'],
            'Roles and Permissions' => ['manage roles', 'manage permissions'],
            'Orders' => ['view orders', 'update order status', 'cancel orders', 'serve orders', 'view order history', 'print receipts'],
            'Products and Inventory' => ['view products', 'manage products', 'create products', 'edit products', 'delete products', 'manage categories', 'manage stock', 'view stock movements'],
            'Reports' => ['view reports', 'view revenue', 'export reports'],
            'Settings / Logs' => ['manage settings', 'view activity logs'],
        ];

        $existing = $permissions->pluck('name')->all();

        return collect($groups)
            ->map(fn (array $names) => array_values(array_intersect($names, $existing)))
            ->filter()
            ->all();
    }
}
