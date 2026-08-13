@extends('admin.layout')
@section('page-title', 'Permission Management')

@section('content')

<div class="panel-header">
  <div>
    <h3><i class="fas fa-key"></i> Permission Management</h3>
    <p style="color:#999;font-size:.82rem">Maintain action-based permissions used by routes and buttons</p>
  </div>
  <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addPermissionModal')">
    <i class="fas fa-plus"></i> Add Permission
  </button>
</div>

@if (session('success'))
  <div class="admin-alert admin-alert-success"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check the permission details.</strong>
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
      <tr><th>Permission</th><th>Type</th><th>Assigned Roles</th><th>Direct Users</th><th>Actions</th></tr>
    </thead>
    <tbody>
      @forelse($permissions as $permission)
        <tr>
          <td><strong>{{ $permission->name }}</strong></td>
          <td>
            @if($permission->is_core)
              <span class="badge badge-red">CORE</span>
            @else
              <span class="badge badge-gray">CUSTOM</span>
            @endif
          </td>
          <td>{{ number_format($permission->roles_count) }}</td>
          <td>{{ number_format($permission->users_count) }}</td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              @if(! $permission->is_core)
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('editPermissionModal-{{ $permission->id }}')" title="Edit permission">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" action="{{ route('admin.permissions.destroy', $permission) }}" onsubmit="return confirm('Delete this permission?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none" title="Delete permission">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              @else
                <span style="color:#999;font-size:.78rem">Protected</span>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" style="text-align:center;padding:40px;color:#bbb">No permissions found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div id="addPermissionModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="addPermissionTitle">
  <div class="modal-box">
    <div class="modal-head">
      <h2 id="addPermissionTitle">Add Permission</h2>
      <button type="button" class="modal-close" onclick="closeModal('addPermissionModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('admin.permissions.store') }}">
      @csrf
      <div class="form-group">
        <label class="form-label">Permission Name</label>
        <input type="text" name="name" class="form-input" value="{{ old('name') }}" placeholder="view reports" required>
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Use lowercase action names like view reports or manage settings.</small>
      </div>
      <div class="modal-actions mt-3">
        <button type="button" class="btn btn-outline" onclick="closeModal('addPermissionModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Permission</button>
      </div>
    </form>
  </div>
</div>

@foreach($permissions as $permission)
  @if(! $permission->is_core)
    <div id="editPermissionModal-{{ $permission->id }}" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="editPermissionTitle-{{ $permission->id }}">
      <div class="modal-box">
        <div class="modal-head">
          <h2 id="editPermissionTitle-{{ $permission->id }}">Edit Permission</h2>
          <button type="button" class="modal-close" onclick="closeModal('editPermissionModal-{{ $permission->id }}')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.permissions.update', $permission) }}">
          @csrf
          @method('PUT')
          <div class="form-group">
            <label class="form-label">Permission Name</label>
            <input type="text" name="name" class="form-input" value="{{ old('name', $permission->name) }}" required>
          </div>
          <div class="modal-actions mt-3">
            <button type="button" class="btn btn-outline" onclick="closeModal('editPermissionModal-{{ $permission->id }}')">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Permission</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endforeach

@endsection
