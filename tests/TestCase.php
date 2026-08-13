<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $compiledViewsRoot = env('TEST_VIEW_COMPILED_PATH') ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'finalproject-testing-views';
        $compiledViewsPath = rtrim($compiledViewsRoot, '/\\') . DIRECTORY_SEPARATOR . uniqid('views_', true);

        if (! is_dir($compiledViewsPath)) {
            mkdir($compiledViewsPath, 0777, true);
        }

        config(['view.compiled' => $compiledViewsPath]);
    }

    protected function actingAsAdmin(): User
    {
        $this->seed(PermissionTableSeeder::class);

        $user = User::create([
            'name' => 'Test Admin',
            'username' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'Admin123',
            'status' => 'active',
        ]);

        $user->assignRole('Super Admin');
        $this->actingAs($user);

        return $user;
    }

    protected function actingAsRole(string $roleName, array $overrides = []): User
    {
        $this->seed(PermissionTableSeeder::class);
        Role::findOrCreate($roleName, 'web');

        $user = User::create(array_merge([
            'name' => $roleName . ' User',
            'username' => str_replace(' ', '', $roleName) . random_int(1000, 9999),
            'email' => strtolower(str_replace(' ', '.', $roleName)) . random_int(1000, 9999) . '@example.test',
            'password' => 'Password123',
            'status' => 'active',
        ], $overrides));

        $user->assignRole($roleName);
        $this->actingAs($user);

        return $user;
    }
}
