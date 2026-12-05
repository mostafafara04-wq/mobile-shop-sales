<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // مسح الكاش بتاع Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | صلاحيات النظام الأساسية
        |--------------------------------------------------------------------------
        */
        $permissions = [
            // العملاء
            'customers.view',
            'customers.create',
            'customers.edit',
            'customers.delete',

            // المنتجات
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',

            // الموردين
            'suppliers.view',
            'suppliers.create',
            'suppliers.edit',
            'suppliers.delete',

            // المشتريات
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'purchases.delete',

            // المبيعات
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.delete',

            // المصاريف
            'expenses.view',
            'expenses.create',
            'expenses.edit',
            'expenses.delete',

            // الخزنة
            'cashbox.view',

      
            // التقارير
            'reports.view',
            'reports.export',

            // المستخدمين
            'users.view',
            'users.updateRole',

            // الأدوار
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // المخلفات
            'wastes.view',
            'wastes.create',
            'wastes.edit',
            'wastes.delete',

            // المدفوعات
            'payments.view',
            'payments.create',
            'payments.edit',
            'payments.delete',

            // مدفوعات الموردين
            'supplier_payments.view',
            'supplier_payments.create',
            'supplier_payments.edit',
            'supplier_payments.delete',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
    }
}
