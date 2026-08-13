<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_user_with_role_and_direct_permission(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.users.store'), [
            'name' => 'Cashier One',
            'username' => 'cashier.one',
            'email' => 'cashier.one@example.test',
            'password' => 'Password123',
            'status' => 'active',
            'roles' => ['Cashier'],
            'direct_permissions' => ['view products'],
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('username', 'cashier.one')->firstOrFail();

        $this->assertTrue($user->hasRole('Cashier'));
        $this->assertTrue($user->hasDirectPermission('view products'));
        $this->assertSame('active', $user->status);
    }

    public function test_super_admin_can_update_user_role_status_and_password(): void
    {
        $this->actingAsAdmin();

        $user = User::create([
            'name' => 'Kitchen Temp',
            'username' => 'kitchen.temp',
            'email' => 'kitchen.temp@example.test',
            'password' => 'Password123',
            'status' => 'active',
        ]);
        $user->assignRole('Kitchen Staff');

        $this->put(route('admin.users.update', $user), [
            'name' => 'Inventory Temp',
            'username' => 'inventory.temp',
            'email' => 'inventory.temp@example.test',
            'password' => 'NewPassword123',
            'status' => 'inactive',
            'roles' => ['Inventory Staff'],
            'direct_permissions' => [],
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();

        $this->assertSame('Inventory Temp', $user->name);
        $this->assertSame('inactive', $user->status);
        $this->assertTrue($user->hasRole('Inventory Staff'));
        $this->assertFalse($user->hasRole('Kitchen Staff'));
    }

    public function test_user_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->actingAsAdmin();

        $this->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'status' => 'active',
        ]);
    }

    public function test_last_active_super_admin_cannot_be_deactivated(): void
    {
        $this->seed(PermissionTableSeeder::class);

        $superAdmin = User::create([
            'name' => 'Only Super Admin',
            'username' => 'only.super',
            'email' => 'only.super@example.test',
            'password' => 'Password123',
            'status' => 'active',
        ]);
        $superAdmin->assignRole('Super Admin');

        $operator = User::create([
            'name' => 'Access Operator',
            'username' => 'access.operator',
            'email' => 'access.operator@example.test',
            'password' => 'Password123',
            'status' => 'active',
        ]);
        $operator->givePermissionTo(Permission::findByName('delete users'));

        $this->actingAs($operator);

        $this->delete(route('admin.users.destroy', $superAdmin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
            'status' => 'active',
        ]);
    }
}
