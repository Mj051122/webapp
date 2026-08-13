<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\ActivityLogger;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', 'all');
        $statusFilter = (string) $request->query('status', 'all');

        $usersQuery = User::query()
            ->with(['roles', 'permissions'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('username', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->when($roleFilter !== 'all', fn (Builder $query) => $query->role($roleFilter))
            ->when(in_array($statusFilter, ['active', 'inactive'], true), fn (Builder $query) => $query->where('status', $statusFilter))
            ->orderBy('name');

        $users = $usersQuery->paginate(12)->withQueryString();
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->where('name', '!=', 'admin')
            ->orderBy('name')
            ->get();
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users', 'roles', 'permissions', 'search', 'roleFilter', 'statusFilter'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedUserData($request);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => $data['status'],
        ]);

        $user->syncRoles($data['roles']);
        $user->syncPermissions($data['direct_permissions'] ?? []);
        ActivityLogger::log('user created', $user->name . ' account was created.', $user, $request);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User account created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validatedUserData($request, $user);

        if ($this->isSelfDeactivation($request, $user, $data['status'])) {
            return back()->withInput()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        if ($this->wouldRemoveLastSuperAdmin($user, $data['roles'], $data['status'])) {
            return back()->withInput()->withErrors(['roles' => 'At least one active Super Admin account must remain.']);
        }

        $payload = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'status' => $data['status'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
        $user->syncRoles($data['roles']);
        $user->syncPermissions($data['direct_permissions'] ?? []);
        ActivityLogger::log('user updated', $user->name . ' account was updated.', $user, $request);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User account updated successfully.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($this->isSelfDeactivation($request, $user, $data['status'])) {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        if ($this->wouldRemoveLastSuperAdmin($user, null, $data['status'])) {
            return back()->withErrors(['status' => 'At least one active Super Admin account must remain.']);
        }

        $user->update(['status' => $data['status']]);
        ActivityLogger::log('user status changed', $user->name . ' was marked ' . $data['status'] . '.', $user, $request);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User status updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        if ($this->wouldRemoveLastSuperAdmin($user, null, 'inactive')) {
            return back()->withErrors(['user' => 'At least one active Super Admin account must remain.']);
        }

        $user->update(['status' => 'inactive']);
        ActivityLogger::log('user deactivated', $user->name . ' account was deactivated.', $user, $request);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User account deactivated successfully.');
    }

    private function validatedUserData(Request $request, ?User $user = null): array
    {
        $userId = $user?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['required', 'string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
    }

    private function isSelfDeactivation(Request $request, User $user, string $status): bool
    {
        return $request->user()->is($user) && $status === 'inactive';
    }

    private function wouldRemoveLastSuperAdmin(User $user, ?array $roles, string $status): bool
    {
        if (! $user->hasRole('Super Admin')) {
            return false;
        }

        $hasAnotherActiveSuperAdmin = User::query()
            ->whereKeyNot($user->id)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query) => $query->where('name', 'Super Admin'))
            ->exists();

        if ($hasAnotherActiveSuperAdmin) {
            return false;
        }

        if ($status !== 'active') {
            return true;
        }

        return is_array($roles) && ! in_array('Super Admin', $roles, true);
    }
}
