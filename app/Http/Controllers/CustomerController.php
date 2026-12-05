<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    // CustomersController.php
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(10);

        return view('customers.index', compact('customers'));
    }



    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:customers',
            'email' => 'nullable|email|unique:customers',
            'address' => 'nullable|string',
        ]);

        Customer::create($data);

        return redirect()->route('customers.index')->with('success', 'تم إضافة العميل بنجاح');
    }

    public function show(Customer $customer)
    {
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:customers,phone,' . $customer->id,
            'email' => 'nullable|email|unique:customers,email,' . $customer->id,
            'address' => 'nullable|string',
        ]);

        $customer->update($data);

        return redirect()->route('customers.index')->with('success', 'تم تعديل بيانات العميل');
    }

    public function destroy(Customer $customer)
    {
        $hasSales = DB::transaction(function () use ($customer): bool {
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (Sale::where('customer_id', $lockedCustomer->id)->exists()) {
                return true;
            }

            $lockedCustomer->delete();

            return false;
        });

        if ($hasSales) {
            return redirect()->route('customers.index')
                ->with('error', 'لا يمكن حذف العميل لارتباطه بفواتير مبيعات.');
        }

        return redirect()->route('customers.index')->with('success', 'تم حذف العميل');
    }
    public function allCustomers(Request $request)
    {
        $search = $request->input('term');

        $query = Customer::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $customers = $query->limit(20)->get();

        return response()->json(
            $customers->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
            ])
        );
    }
    public function repairs(Customer $customer)
    {
        return $customer->repairs()->select('id', 'device', 'issue')->get();
    }
}
