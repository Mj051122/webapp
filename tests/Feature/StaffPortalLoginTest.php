<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPortalLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_shows_staff_portal_cards(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('HIGH STREAK Staff Portal')
            ->assertSee('Admin Portal')
            ->assertSee('Manager Portal')
            ->assertSee('Cashier Portal')
            ->assertSee('Kitchen / Cook Portal')
            ->assertSee('Inventory Portal')
            ->assertSee('Shift Brief')
            ->assertSee('Role-based gate checks protect every staff workspace.')
            ->assertSee('Menu Performance Snapshot')
            ->assertSee('Classic Streak Burger')
            ->assertSee('hs-snapshot')
            ->assertSee('hs-marquee-track');
    }

    public function test_admin_credentials_are_rejected_from_cashier_portal(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $admin = $this->staffUser('admin.login', 'admin.login@example.test');
        $admin->assignRole('Super Admin');

        $this->post(route('admin.authenticate'), [
            'portal' => 'cashier',
            'username' => 'admin.login',
            'password' => 'Password123',
        ])
            ->assertRedirect(route('admin.login', ['portal' => 'cashier']))
            ->assertSessionHasErrors([
                'credentials' => 'Invalid username or password.',
            ]);

        $this->assertGuest();
    }

    public function test_cashier_credentials_are_rejected_from_admin_portal(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $cashier = $this->staffUser('cashier.login', 'cashier.login@example.test');
        $cashier->assignRole('Cashier');

        $this->post(route('admin.authenticate'), [
            'portal' => 'admin',
            'username' => 'cashier.login',
            'password' => 'Password123',
        ])
            ->assertRedirect(route('admin.login', ['portal' => 'admin']))
            ->assertSessionHasErrors([
                'credentials' => 'Invalid username or password.',
            ]);

        $this->assertGuest();
    }

    public function test_matching_staff_portal_redirects_to_that_portal_dashboard(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $cashier = $this->staffUser('cashier.portal', 'cashier.portal@example.test');
        $cashier->assignRole('Cashier');

        $this->post(route('admin.authenticate'), [
            'portal' => 'cashier',
            'username' => 'cashier.portal',
            'password' => 'Password123',
        ])
            ->assertRedirect(route('cashier.dashboard'));
    }

    public function test_multiple_role_user_can_login_to_selected_matching_portal(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $user = $this->staffUser('multi.role', 'multi.role@example.test');
        $user->assignRole(['Cashier', 'Manager']);

        $this->post(route('admin.authenticate'), [
            'portal' => 'cashier',
            'username' => 'multi.role',
            'password' => 'Password123',
        ])
            ->assertRedirect(route('cashier.dashboard'));
    }

    public function test_user_without_allowed_staff_role_is_logged_out(): void
    {
        $user = $this->staffUser('guest.staff', 'guest.staff@example.test');

        $this->post(route('admin.authenticate'), [
            'portal' => 'inventory',
            'username' => $user->username,
            'password' => 'Password123',
        ])
            ->assertRedirect(route('admin.login', ['portal' => 'inventory']))
            ->assertSessionHasErrors([
                'credentials' => 'Invalid username or password.',
            ]);

        $this->assertGuest();
    }

    private function staffUser(string $username, string $email): User
    {
        return User::create([
            'name' => 'Portal Test User',
            'username' => $username,
            'email' => $email,
            'password' => 'Password123',
            'status' => 'active',
        ]);
    }
}
