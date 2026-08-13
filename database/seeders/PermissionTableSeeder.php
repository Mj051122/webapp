<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionTableSeeder extends Seeder
{
    public const PERMISSIONS = [
        'view dashboard',
        'manage users',
        'create users',
        'edit users',
        'delete users',
        'manage roles',
        'manage permissions',
        'view orders',
        'update order status',
        'cancel orders',
        'serve orders',
        'view order history',
        'print receipts',
        'view products',
        'manage products',
        'create products',
        'edit products',
        'delete products',
        'manage categories',
        'manage stock',
        'view stock movements',
        'view reports',
        'view revenue',
        'export reports',
        'manage settings',
        'view activity logs',
    ];

    public const ROLE_PERMISSIONS = [
        'Super Admin' => self::PERMISSIONS,
        'Manager' => [
            'view dashboard',
            'view orders',
            'update order status',
            'cancel orders',
            'serve orders',
            'view order history',
            'print receipts',
            'view products',
            'view stock movements',
            'view reports',
            'view revenue',
            'export reports',
            'view activity logs',
        ],
        'Cashier' => [
            'view orders',
            'serve orders',
            'print receipts',
            'view order history',
        ],
        'Kitchen Staff' => [
            'view orders',
            'update order status',
        ],
        'Inventory Staff' => [
            'view products',
            'manage products',
            'create products',
            'edit products',
            'delete products',
            'manage categories',
            'manage stock',
            'view stock movements',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }

        Role::findOrCreate('admin', 'web')->syncPermissions(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
