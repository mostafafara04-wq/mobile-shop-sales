<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    // صفحة إدارة الأدوار
    public function index()
    {
        $roles = Role::all();
        return view('roles.index', compact('roles'));
    }

    // إضافة دور جديد
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name',
        ]);

        Role::create(['name' => $request->name]);

        return redirect()->route('roles.index')->with('success', 'تم إضافة الدور بنجاح');
    }

    // عرض صلاحيات الدور
    public function permissions(Role $role)
    {
        $roles = Role::all();
        $permissions = Permission::all();

        // تقسيم الصلاحيات حسب الـ prefix الحقيقي
        $permissionGroups = [
            'لوحة التحكم' => $permissions->filter(fn($p) => str_starts_with($p->name, 'dashboard')),
            'العملاء' => $permissions->filter(fn($p) => str_starts_with($p->name, 'customers')),
            'المنتجات' => $permissions->filter(fn($p) => str_starts_with($p->name, 'products')),
            'الموردين' => $permissions->filter(fn($p) => str_starts_with($p->name, 'suppliers')),
            'المشتريات' => $permissions->filter(fn($p) => str_starts_with($p->name, 'purchases')),
            'المبيعات' => $permissions->filter(fn($p) => str_starts_with($p->name, 'sales')),
            'المصاريف' => $permissions->filter(fn($p) => str_starts_with($p->name, 'expenses')),
            'الخزنة' => $permissions->filter(fn($p) => str_starts_with($p->name, 'cashbox')),
            'الصيانة' => $permissions->filter(fn($p) => str_starts_with($p->name, 'repairs')),
            'التقارير' => $permissions->filter(fn($p) => str_starts_with($p->name, 'reports')),
            'المستخدمين' => $permissions->filter(fn($p) => str_starts_with($p->name, 'users')),
            'الأدوار' => $permissions->filter(fn($p) => str_starts_with($p->name, 'roles')),
            'الهوالك' => $permissions->filter(fn($p) => str_starts_with($p->name, 'wastes')),
            'المدفوعات' => $permissions->filter(fn($p) => str_starts_with($p->name, 'payments')),
            'مدفوعات الموردين' => $permissions->filter(fn($p) => str_starts_with($p->name, 'supplier_payments')),
        ];

        return view('roles.index', [
            'roles' => $roles,
            'roleSelected' => $role,
            'permissions' => $permissions,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function updatePermissions(Request $request, Role $role)
    {
        // هنا لازم نستقبل أسماء الصلاحيات مش الـ IDs
        $permissions = $request->input('permissions', []);

        // Spatie بيقبل أسماء الصلاحيات مباشرة
        $role->syncPermissions($permissions);

        return redirect()->route('roles.permissions', $role->id)
            ->with('success', 'تم تحديث الصلاحيات بنجاح');
    }




}
