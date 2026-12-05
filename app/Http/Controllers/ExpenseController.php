<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Traits\CashboxTrait;

class ExpenseController extends Controller
{
    use CashboxTrait;

    // عرض كل المصاريف
    public function index()
    {
        $expenses = Expense::orderBy('expense_date', 'desc')->paginate(10);
        return view('expenses.index', compact('expenses'));
    }

    // عرض فورم إضافة مصروف جديد
    public function create()
    {
        return view('expenses.create');
    }

    // حفظ مصروف جديد مع تحقق من الرصيد
    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
        ]);

        // تحقق من الرصيد
        $balance = $this->getCashboxBalance();
        if ($data['amount'] > $balance) {
            return back()->withErrors(['amount' => 'الرصيد في الخزنة غير كافي لتسجيل هذا المصروف.']);
        }

        Expense::create($data);

        return redirect()->route('expenses.index')
            ->with('success', 'تم تسجيل المصروف بنجاح');
    }


    // عرض فورم تعديل مصروف
    public function edit(Expense $expense)
    {
        return view('expenses.edit', compact('expense'));
    }

    // تحديث مصروف
    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
        ]);

        // تحقق من الرصيد قبل التحديث مع إعادة احتساب قيمة المصروف الحالي.
        $updated = DB::transaction(function () use ($expense, $data): bool {
            $lockedExpense = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            $balance = $this->getCashboxBalance() + $lockedExpense->amount;
            if ($data['amount'] > $balance) {
                return false;
            }

            $lockedExpense->update($data);

            return true;
        }, 3);

        if (! $updated) {
            return back()->withErrors(['amount' => 'الرصيد في الخزنة غير كافي لتحديث هذا المصروف.']);
        }

        return redirect()->route('expenses.index')
            ->with('success', 'تم تحديث المصروف بنجاح');
    }

    // حذف مصروف
    public function destroy(Expense $expense)
    {
        $expense->delete();
        return redirect()->route('expenses.index')
            ->with('success', 'تم حذف المصروف بنجاح');
    }
}
