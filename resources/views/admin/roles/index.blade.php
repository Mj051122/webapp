@extends('admin.layout')
@section('page-title', 'Role Management')

@section('content')

<div class="panel-header">
  <div>
    <h3><i class="fas fa-user-shield"></i> Role Management</h3>
    <p style="color:#999;font-size:.82rem">Create roles and assign grouped permissions</p>
  </div>
  <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addRoleModal')">
    <i class="fas fa-plus"></i> Add Role
  </button>
</div>

@if (session('success'))
  <div class="admin-alert admin-alert-success"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check the role details.</strong>
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif

<div class="products-table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Role</th><th>Permissions</th><th>Users</th><th>Actions</th></tr>
    </thead>
    <tbody>
      @forelse($roles as $role)
        <tr>
          <td>
            <div style="font-weight:700">{{ $role->name }}</div>
            <div style="font-size:.75rem;color:#999">{{ $role->guard_name }} guard</div>
          </td>
          <td>
            <span class="badge badge-blue">{{ $role->permissions->count() }} permissions</span>
          </td>
          <td>{{ number_format($role->users_count) }}</td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <button type="button" class="btn btn-outline btn-sm" onclick="openModal('editRoleModal-{{ $role->id }}')" title="Edit role">
                <i class="fas fa-edit"></i>
              </button>
              @if($role->name !== 'Super Admin')
                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none" title="Delete role">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" style="text-align:center;padding:40px;color:#bbb">No roles found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div id="addRoleModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="addRoleTitle">
  <div class="modal-box">
    <div class="modal-head">
      <h2 id="addRoleTitle">Add Role</h2>
      <button type="button" class="modal-close" onclick="closeModal('addRoleModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('admin.roles.store') }}">
      @csrf
      @include('admin.roles._form', [
          'role' => null,
          'permissionGroups' => $permissionGroups,
          'selectedPermissions' => old('permissions', []),
      ])
      <div class="modal-actions mt-3">
        <button type="button" class="btn btn-outline" onclick="closeModal('addRoleModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Role</button>
      </div>
    </form>
  </div>
</div>

@foreach($roles as $role)
  <div id="editRoleModal-{{ $role->id }}" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="editRoleTitle-{{ $role->id }}">
    <div class="modal-box">
      <div class="modal-head">
        <h2 id="editRoleTitle-{{ $role->id }}">Edit Role</h2>
        <button type="button" class="modal-close" onclick="closeModal('editRoleModal-{{ $role->id }}')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.roles.update', $role) }}">
        @csrf
        @method('PUT')
        @include('admin.roles._form', [
            'role' => $role,
            'permissionGroups' => $permissionGroups,
            'selectedPermissions' => old('permissions', $role->permissions->pluck('name')->all()),
        ])
        <div class="modal-actions mt-3">
          <button type="button" class="btn btn-outline" onclick="closeModal('editRoleModal-{{ $role->id }}')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Role</button>
        </div>
      </form>
    </div>
  </div>
@endforeach

@endsection
