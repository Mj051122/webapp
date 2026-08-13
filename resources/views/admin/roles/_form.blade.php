@php
  $selectedPermissions = collect($selectedPermissions ?? [])->map(fn ($permission) => (string) $permission)->all();
  $isSuperAdmin = $role?->name === 'Super Admin';
@endphp

<div class="form-group">
  <label class="form-label">Role Name</label>
  <input type="text" name="name" class="form-input" value="{{ old('name', $role?->name) }}" @readonly($isSuperAdmin) required>
</div>

<div class="form-group">
  <label class="form-label">Permissions</label>
  <div style="display:grid;gap:12px">
    @foreach($permissionGroups as $group => $permissionNames)
      <div style="border:1px solid #e5e7eb;border-radius:8px;padding:12px;background:#fafafa">
        <strong style="display:block;margin-bottom:8px">{{ $group }}</strong>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">
          @foreach($permissionNames as $permissionName)
            <label class="toggle-label" style="align-items:flex-start;margin-right:0">
              <input type="checkbox" name="permissions[]" value="{{ $permissionName }}" @checked(in_array($permissionName, $selectedPermissions, true)) @disabled($isSuperAdmin)>
              <span>{{ $permissionName }}</span>
            </label>
            @if($isSuperAdmin && in_array($permissionName, $selectedPermissions, true))
              <input type="hidden" name="permissions[]" value="{{ $permissionName }}">
            @endif
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</div>
