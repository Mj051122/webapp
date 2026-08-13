<?php

namespace App\Http\Controllers;

use Database\Seeders\PermissionTableSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\ActivityLogger;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionManagementController extends Controller
{
    public function index()
    {
        $corePermissions = PermissionTableSeeder::PERMISSIONS;
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->map(function (Permission $permission) use ($corePermissions) {
                $permission->is_core = in_array($permission->name, $corePermissions, true);
                $permission->roles_count = DB::table(config('permission.table_names.role_has_permissions'))
                    ->where('permission_id', $permission->id)
                    ->count();
                $permission->users_count = DB::table(config('permission.table_names.model_has_permissions'))
                    ->where('permission_id', $permission->id)
                    ->where('model_type', \App\Models\User::class)
                    ->count();

                return $permission;
            });

        return view('admin.permissions.index', compact('permissions'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedPermissionData($request);

        $permission = Permission::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('permission created', $permission->name . ' permission was created.', $permission, $request);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'Permission created successfully.');
    }

    public function update(Request $request, Permission $permission)
    {
        if ($this->isCore($permission)) {
            return back()->withErrors(['permission' => 'Core permissions cannot be renamed.']);
        }

        $data = $this->validatedPermissionData($request, $permission);
        $permission->update(['name' => $data['name']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('permission updated', $permission->name . ' permission was updated.', $permission, $request);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'Permission updated successfully.');
    }

    public function destroy(Request $request, Permission $permission)
    {
        if ($this->isCore($permission)) {
            return back()->withErrors(['permission' => 'Core permissions cannot be deleted.']);
        }

        $isAssigned = DB::table(config('permission.table_names.role_has_permissions'))
            ->where('permission_id', $permission->id)
            ->exists()
            || DB::table(config('permission.table_names.model_has_permissions'))
                ->where('permission_id', $permission->id)
                ->exists();

        if ($isAssigned) {
            return back()->withErrors(['permission' => 'Remove this permission from users and roles before deleting it.']);
        }

        $permissionName = $permission->name;
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLogger::log('permission deleted', $permissionName . ' permission was deleted.', null, $request);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'Permission deleted successfully.');
    }

    private function validatedPermissionData(Request $request, ?Permission $permission = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'lowercase',
                'regex:/^[a-z]+(?: [a-z]+)*$/',
                Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($permission?->id),
            ],
        ], [
            'name.regex' => 'Permission names must be lowercase words separated by single spaces.',
        ]);
    }

    private function isCore(Permission $permission): bool
    {
        return in_array($permission->name, PermissionTableSeeder::PERMISSIONS, true);
    }
}
