<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    // عرض قائمة المستخدمين
    public function index()
    {
        $users = User::all();
        $roles = Role::all();

        return view('users.index', compact('users', 'roles'));
    }

    // تحديث الدور للمستخدم
    public function updateRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        // تعيين الدور للمستخدم
        $user->syncRoles([$request->role]);

        return redirect()->route('users.index')->with('success', 'تم تحديث الدور بنجاح');
    }
}
