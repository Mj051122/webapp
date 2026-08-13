<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CreateAdminUserSeeder;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffCredentialSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_credential_seeder_creates_portal_accounts(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $this->seed(CreateAdminUserSeeder::class);

        $accounts = [
            'Final' => 'Super Admin',
            'FinalManager' => 'Manager',
            'FinalCashier' => 'Cashier',
            'FinalCook' => 'Kitchen Staff',
            'FinalInventory' => 'Inventory Staff',
        ];

        foreach ($accounts as $username => $role) {
            $user = User::where('username', $username)->first();

            $this->assertNotNull($user, "Missing seeded user {$username}.");
            $this->assertTrue(Hash::check('Final123', $user->password));
            $this->assertTrue($user->hasRole($role));
            $this->assertSame('active', $user->status);
        }
    }
}
