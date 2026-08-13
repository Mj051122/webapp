<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class CreateAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->staffAccounts() as $account) {
            $this->createOrUpdateStaffUser($account);
        }
    }

    /**
     * @param array{
     *     name: string,
     *     username: string,
     *     email: string,
     *     password: string,
     *     role: string,
     *     legacy_usernames?: array<int, string|null>,
     *     legacy_emails?: array<int, string|null>
     * } $account
     */
    private function createOrUpdateStaffUser(array $account): void
    {
        Role::findOrCreate($account['role'], 'web');

        $user = User::where('username', $account['username'])
            ->orWhere('email', $account['email'])
            ->first();

        if (! $user) {
            foreach ($account['legacy_usernames'] ?? [] as $legacyUsername) {
                if ($legacyUsername) {
                    $user = User::where('username', $legacyUsername)->first();

                    if ($user) {
                        break;
                    }
                }
            }
        }

        if (! $user) {
            foreach ($account['legacy_emails'] ?? [] as $legacyEmail) {
                if ($legacyEmail) {
                    $user = User::where('email', $legacyEmail)->first();

                    if ($user) {
                        break;
                    }
                }
            }
        }

        if (! $user) {
            $user = new User();
        }

        $user->fill([
            'name' => $account['name'],
            'username' => $account['username'],
            'email' => $account['email'],
            'password' => $account['password'],
            'status' => 'active',
        ])->save();

        $user->syncRoles([$account['role']]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function staffAccounts(): array
    {
        return [
            [
                'name' => 'High Streak Admin',
                'username' => 'Final',
                'email' => 'final.admin@highstreak.local',
                'password' => 'Final123',
                'role' => 'Super Admin',
                'legacy_usernames' => [env('ADMIN_USERNAME', 'Admin')],
                'legacy_emails' => [env('ADMIN_EMAIL', 'admin@highstreak.local')],
            ],
            [
                'name' => 'High Streak Manager',
                'username' => 'FinalManager',
                'email' => 'final.manager@highstreak.local',
                'password' => 'Final123',
                'role' => 'Manager',
            ],
            [
                'name' => 'High Streak Cashier',
                'username' => 'FinalCashier',
                'email' => 'final.cashier@highstreak.local',
                'password' => 'Final123',
                'role' => 'Cashier',
            ],
            [
                'name' => 'High Streak Cook',
                'username' => 'FinalCook',
                'email' => 'final.cook@highstreak.local',
                'password' => 'Final123',
                'role' => 'Kitchen Staff',
            ],
            [
                'name' => 'High Streak Inventory Staff',
                'username' => 'FinalInventory',
                'email' => 'final.inventory@highstreak.local',
                'password' => 'Final123',
                'role' => 'Inventory Staff',
            ],
        ];
    }
}
