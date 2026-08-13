<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_role_and_assign_permissions(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.roles.store'), [
            'name' => 'Shift Lead',
            'permissions' => ['view orders', 'serve orders'],
        ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::findByName('Shift Lead');

        $this->assertTrue($role->hasPermissionTo('view orders'));
        $this->assertTrue($role->hasPermissionTo('serve orders'));
    }

    public function test_super_admin_role_cannot_be_deleted_or_emptied(): void
    {
        $this->actingAsAdmin();
        $role = Role::findByName('Super Admin');

        $this->put(route('admin.roles.update', $role), [
            'name' => 'Super Admin',
            'permissions' => [],
        ])
            ->assertSessionHasErrors('role');

        $this->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', [
            'name' => 'Super Admin',
        ]);
    }

    public function test_role_assigned_to_users_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $role = Role::create(['name' => 'Temporary Lead', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', [
            'name' => 'Temporary Lead',
        ]);
    }

    public function test_admin_can_create_custom_permission_but_not_delete_core_permission(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.permissions.store'), [
            'name' => 'approve discounts',
        ])
            ->assertRedirect(route('admin.permissions.index'));

        $this->assertDatabaseHas('permissions', [
            'name' => 'approve discounts',
        ]);

        $permission = Permission::findByName('view orders');

        $this->delete(route('admin.permissions.destroy', $permission))
            ->assertSessionHasErrors('permission');
    }

    public function test_permission_controls_route_access(): void
    {
        $this->seed(\Database\Seeders\PermissionTableSeeder::class);

        $role = Role::create(['name' => 'Queue Viewer', 'guard_name' => 'web']);
        $role->givePermissionTo('view orders');

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user);

        $this->get(route('admin.orders'))->assertOk();
        $this->get(route('admin.products'))->assertForbidden();
    }
}
