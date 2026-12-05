<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Supplier::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->paginate(10);

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s]+$/',
                'unique:suppliers,phone',
            ],
            'address' => 'nullable|string|max:255',
        ]);

        Supplier::create($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'تم إضافة المورد بنجاح');
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s]+$/',
                Rule::unique('suppliers', 'phone')->ignore($supplier->id),
            ],
            'address' => 'nullable|string|max:255',
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'تم تعديل بيانات المورد');
    }

    public function destroy(Supplier $supplier)
    {
        $hasHistory = DB::transaction(function () use ($supplier): bool {
            $lockedSupplier = Supplier::query()
                ->whereKey($supplier->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasHistory = $lockedSupplier->purchases()->exists()
                || $lockedSupplier->payments()->exists();

            if (! $hasHistory) {
                $lockedSupplier->delete();
            }

            return $hasHistory;
        });

        if ($hasHistory) {
            return back()->with('error', 'لا يمكن حذف مورد مرتبط بفواتير أو مدفوعات سابقة.');
        }

        return redirect()->route('suppliers.index')
            ->with('success', 'تم حذف المورد');
    }
}
