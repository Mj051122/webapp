@php
  $selectedRoles = collect($selectedRoles ?? [])->map(fn ($role) => (string) $role)->all();
  $selectedPermissions = collect($selectedPermissions ?? [])->map(fn ($permission) => (string) $permission)->all();
@endphp

<div class="form-group">
  <label class="form-label">Full Name</label>
  <input type="text" name="name" class="form-input" value="{{ old('name', $formUser?->name) }}" required>
</div>

<div class="form-row">
  <div class="form-group">
    <label class="form-label">Username</label>
    <input type="text" name="username" class="form-input" value="{{ old('username', $formUser?->username) }}" autocomplete="username" required>
  </div>
  <div class="form-group">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-input" value="{{ old('email', $formUser?->email) }}" autocomplete="email" required>
  </div>
</div>

<div class="form-row">
  <div class="form-group">
    <label class="form-label">{{ $requirePassword ? 'Temporary Password' : 'New Password' }}</label>
    <input
      type="password"
      name="password"
      class="form-input"
      autocomplete="new-password"
      minlength="8"
      placeholder="{{ $requirePassword ? 'Minimum 8 characters' : 'Leave blank to keep current password' }}"
      @required($requirePassword)
    >
  </div>
  <div class="form-group">
    <label class="form-label">Status</label>
    <select name="status" class="form-input form-select" required>
      <option value="active" @selected($statusValue === 'active')>Active</option>
      <option value="inactive" @selected($statusValue === 'inactive')>Inactive</option>
    </select>
  </div>
</div>

<div class="form-group">
  <label class="form-label">Role</label>
  <div style="display:grid;gap:8px">
    @foreach($roles as $role)
      <label class="toggle-label" style="margin-right:0">
        <input type="checkbox" name="roles[]" value="{{ $role->name }}" @checked(in_array($role->name, $selectedRoles, true))>
        {{ $role->name }}
      </label>
    @endforeach
  </div>
</div>

<details class="form-group">
  <summary style="cursor:pointer;font-weight:700;color:#444">Direct Permissions</summary>
  <p style="color:#888;font-size:.78rem;margin:8px 0 12px">Use direct permissions sparingly. Roles should carry normal access.</p>
  <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">
    @foreach($permissions as $permission)
      <label class="toggle-label" style="align-items:flex-start;margin-right:0">
        <input type="checkbox" name="direct_permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $selectedPermissions, true))>
        <span>{{ $permission->name }}</span>
      </label>
    @endforeach
  </div>
</details>
