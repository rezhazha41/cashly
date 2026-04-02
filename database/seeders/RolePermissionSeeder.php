<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'pos.access', 'pos.checkout', 'pos.pending-list',
            'order.view', 'order.create', 'order.void', 'order.refund',
            'discount.apply', 'discount.approve',

            'product.view', 'product.create', 'product.edit', 'product.delete',
            'category.manage', 'variant.manage', 'bundle.manage', 'recipe.manage',

            'ingredient.view', 'ingredient.create', 'ingredient.edit',
            'purchase.view', 'purchase.create', 'purchase.receive',
            'movement.view', 'movement.create',
            'opname.view', 'opname.create', 'opname.approve',

            'member.view', 'member.create', 'member.edit', 'member.delete',
            'member.points.adjust',

            'voucher.view', 'voucher.create', 'voucher.edit', 'voucher.delete',

            'report.sales', 'report.profit', 'report.inventory', 'report.member',
            'report.export',

            'printer.view', 'printer.setup', 'printer.manage',

            'outlet.manage', 'user.manage', 'role.manage', 'table.manage',
            'expense.view', 'expense.create',
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::create(['name' => $permission]);
        }

        // Create Roles and assign permissions
        $superAdmin = \Spatie\Permission\Models\Role::create(['name' => 'super-admin']);
        // super-admin usually bypasses everything via Gate::before in AuthServiceProvider

        $owner = \Spatie\Permission\Models\Role::create(['name' => 'owner']);
        $owner->givePermissionTo(\Spatie\Permission\Models\Permission::all());

        $manager = \Spatie\Permission\Models\Role::create(['name' => 'manager']);
        $manager->givePermissionTo([
            'pos.access', 'order.view', 'order.void', 'order.refund', 'discount.approve',
            'product.view', 'category.manage', 'ingredient.view', 'purchase.view', 'purchase.receive',
            'movement.view', 'opname.view', 'opname.create', 'opname.approve',
            'member.view', 'voucher.view', 'report.sales', 'report.profit', 'report.inventory',
            'printer.view', 'table.manage', 'expense.view', 'expense.create'
        ]);

        $cashier = \Spatie\Permission\Models\Role::create(['name' => 'cashier']);
        $cashier->givePermissionTo([
            'pos.access', 'pos.checkout', 'pos.pending-list', 'order.view', 'order.create',
            'discount.apply', 'member.create', 'member.view', 'printer.view'
        ]);

        $kitchen = \Spatie\Permission\Models\Role::create(['name' => 'kitchen']);
        $kitchen->givePermissionTo([
            'order.view'
        ]);

        $inventoryStaff = \Spatie\Permission\Models\Role::create(['name' => 'inventory-staff']);
        $inventoryStaff->givePermissionTo([
            'ingredient.view', 'ingredient.create', 'ingredient.edit',
            'purchase.view', 'purchase.create', 'purchase.receive',
            'movement.view', 'movement.create',
            'opname.view', 'opname.create'
        ]);

        // Create an initial super-admin user
        $adminUser = \App\Models\User::firstOrCreate([
            'email' => 'admin@cashly.com'
        ], [
            'name' => 'Super Admin',
            'password' => bcrypt('password'),
            'phone' => '081234567890',
            'is_active' => true,
        ]);
        $adminUser->assignRole('super-admin');
    }
}
