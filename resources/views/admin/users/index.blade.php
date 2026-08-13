@extends('admin.layout')
@section('page-title', 'User Management')

@php
  $oldUserForm = old('_user_form');
  $openUserModal = null;

  if ($oldUserForm === 'add') {
      $openUserModal = 'addUserModal';
  } elseif (is_string($oldUserForm) && str_starts_with($oldUserForm, 'edit-')) {
      $openUserModal = 'editUserModal-' . substr($oldUserForm, 5);
  }

  $isOldAddForm = $oldUserForm === 'add';
  $roleOptions = $roles->pluck('name')->all();
  $permissionOptions = $permissions->pluck('name')->all();
@endphp

@section('content')

<div class="panel-header">
  <div>
    <h3><i class="fas fa-users-gear"></i> User Management</h3>
    <p style="color:#999;font-size:.82rem">Manage staff accounts, roles, and direct permissions</p>
  </div>
  @can('create users')
    <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')">
      <i class="fas fa-user-plus"></i> Add User
    </button>
  @endcan
</div>

@if (session('success'))
  <div class="admin-alert admin-alert-success">
    <i class="fas fa-check-circle"></i>
    <span>{{ session('success') }}</span>
  </div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check the user details.</strong>
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif

<div class="product-filter-panel">
  <form method="GET" action="{{ route('admin.users.index') }}" class="product-filter-form">
    <label class="product-filter-field">
      <span>Search</span>
      <input type="search" name="q" value="{{ $search }}" placeholder="Name, username, or email">
    </label>
    <label class="product-filter-field">
      <span>Role</span>
      <select name="role">
        <option value="all" @selected($roleFilter === 'all')>All Roles</option>
        @foreach($roles as $role)
          <option value="{{ $role->name }}" @selected($roleFilter === $role->name)>{{ $role->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="product-filter-field">
      <span>Status</span>
      <select name="status">
        <option value="all" @selected($statusFilter === 'all')>All Status</option>
        <option value="active" @selected($statusFilter === 'active')>Active</option>
        <option value="inactive" @selected($statusFilter === 'inactive')>Inactive</option>
      </select>
    </label>
    <button type="submit" class="btn btn-primary btn-sm">
      <i class="fas fa-filter"></i> Apply
    </button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">Reset</a>
  </form>
</div>

<div class="products-table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>User</th>
        <th>Username</th>
        <th>Roles</th>
        <th>Direct Permissions</th>
        <th>Status</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($users as $user)
        @php
          $userRoleNames = $user->roles->pluck('name')->all();
          $userPermissionNames = $user->permissions->pluck('name')->all();
          $status = $user->status ?? 'active';
          $isCurrentUser = auth()->id() === $user->id;
        @endphp
        <tr>
          <td>
            <div style="font-weight:700">{{ $user->name }}</div>
            <div style="font-size:.75rem;color:#999">{{ $user->email }}</div>
          </td>
          <td>{{ $user->username }}</td>
          <td>
            @forelse($userRoleNames as $roleName)
              <span class="badge badge-blue">{{ $roleName }}</span>
            @empty
              <span style="color:#bbb">No role</span>
            @endforelse
          </td>
          <td>
            @if(count($userPermissionNames) > 0)
              <span class="badge badge-gray">{{ count($userPermissionNames) }} direct</span>
            @else
              <span style="color:#bbb">Role-based only</span>
            @endif
          </td>
          <td>
            @if($status === 'active')
              <span class="badge" style="background:#dcfce7;color:#16a34a">ACTIVE</span>
            @else
              <span class="badge" style="background:#fee2e2;color:#dc2626">INACTIVE</span>
            @endif
          </td>
          <td>{{ $user->created_at?->format('M j, Y') }}</td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              @can('edit users')
                <button type="button" class="btn btn-outline btn-sm" title="Edit user" onclick="openModal('editUserModal-{{ $user->id }}')">
                  <i class="fas fa-edit"></i>
                </button>
              @endcan

              @if($status === 'inactive')
                @can('edit users')
                  <form method="POST" action="{{ route('admin.users.status', $user) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-sm" style="background:#dcfce7;color:#16a34a;border:none" title="Activate user">
                      <i class="fas fa-user-check"></i>
                    </button>
                  </form>
                @endcan
              @else
                @can('delete users')
                  <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Deactivate this user account?')" @if($isCurrentUser) style="display:none" @endif>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none" title="Deactivate user">
                      <i class="fas fa-user-slash"></i>
                    </button>
                  </form>
                @endcan
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" style="text-align:center;padding:40px;color:#bbb">No users match your filters.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="history-pagination">
  {{ $users->links() }}
</div>

@can('create users')
  <div id="addUserModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="addUserTitle">
    <div class="modal-box">
      <div class="modal-head">
        <h2 id="addUserTitle">Add User</h2>
        <button type="button" class="modal-close" onclick="closeModal('addUserModal')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <input type="hidden" name="_user_form" value="add">
        @include('admin.users._form', [
            'formUser' => null,
            'roles' => $roles,
            'permissions' => $permissions,
            'selectedRoles' => $isOldAddForm ? old('roles', []) : [],
            'selectedPermissions' => $isOldAddForm ? old('direct_permissions', []) : [],
            'statusValue' => $isOldAddForm ? old('status', 'active') : 'active',
            'requirePassword' => true,
        ])
        <div class="modal-actions mt-3">
          <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save User</button>
        </div>
      </form>
    </div>
  </div>
@endcan

@can('edit users')
  @foreach($users as $user)
    @php
      $editFormKey = 'edit-' . $user->id;
      $isOldEditForm = $oldUserForm === $editFormKey;
      $selectedRoles = $isOldEditForm ? old('roles', []) : $user->roles->pluck('name')->all();
      $selectedPermissions = $isOldEditForm ? old('direct_permissions', []) : $user->permissions->pluck('name')->all();
    @endphp
    <div id="editUserModal-{{ $user->id }}" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="editUserTitle-{{ $user->id }}">
      <div class="modal-box">
        <div class="modal-head">
          <h2 id="editUserTitle-{{ $user->id }}">Edit User</h2>
          <button type="button" class="modal-close" onclick="closeModal('editUserModal-{{ $user->id }}')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="_user_form" value="{{ $editFormKey }}">
          @include('admin.users._form', [
              'formUser' => $user,
              'roles' => $roles,
              'permissions' => $permissions,
              'selectedRoles' => $selectedRoles,
              'selectedPermissions' => $selectedPermissions,
              'statusValue' => $isOldEditForm ? old('status', $user->status ?? 'active') : ($user->status ?? 'active'),
              'requirePassword' => false,
          ])
          <div class="modal-actions mt-3">
            <button type="button" class="btn btn-outline" onclick="closeModal('editUserModal-{{ $user->id }}')">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update User</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach
@endcan

@endsection

@if($openUserModal)
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        openModal(@json($openUserModal));
      });
    </script>
  @endpush
@endif
