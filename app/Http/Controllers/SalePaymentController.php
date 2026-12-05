<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Customer;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalePaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $payments = SalePayment::with('sale.customer')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('sale.customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                        ->orWhereHas('sale', function ($saleQuery) use ($search) {
                            $saleQuery->where('id', 'like', "%{$search}%");
                        })
                        ->orWhere('amount', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('sale-payments.index', compact('payments'));
    }

    public function create()
    {
        return view('sale-payments.create');
    }

    public function customerSales(Customer $customer)
    {
        $sales = Sale::where('customer_id', $customer->id)
            ->where('remaining_amount', '>', 0)
            ->orderByDesc('id')
            ->get(['id', 'total', 'paid_amount', 'remaining_amount']);

        return response()->json(
            $sales->map(fn($sale) => [
                'id' => $sale->id,
                'text' => 'فاتورة #' . $sale->id
                    . ' - الإجمالي: ' . number_format($sale->total, 2)
                    . ' - المتبقي: ' . number_format($sale->remaining_amount, 2),
                'remaining_amount' => $sale->remaining_amount,
            ])
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'required|exists:sales,id',
            'amount' => 'required|numeric|gt:0',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            $sale = Sale::whereKey($validated['sale_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $sale->customer_id !== (int) $validated['customer_id']) {
                throw ValidationException::withMessages([
                    'sale_id' => 'الفاتورة لا تخص العميل المحدد.',
                ]);
            }

            $amount = (int) round((float) $validated['amount'] * 100);
            $remaining = (int) round((float) $sale->remaining_amount * 100);

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'المبلغ أكبر من المتبقي على الفاتورة.',
                ]);
            }

            SalePayment::create([
                'sale_id' => $sale->id,
                'amount' => $amount / 100,
                'payment_date' => $validated['payment_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $paid = (int) round((float) $sale->paid_amount * 100);

            $sale->paid_amount = ($paid + $amount) / 100;
            $sale->remaining_amount = ($remaining - $amount) / 100;
            $sale->save();
        });

        return redirect()
            ->route('sale-payments.index')
            ->with('success', 'تم تسجيل التحصيل بنجاح.');
    }
  
    public function show(SalePayment $sale_payment)
    {
        return redirect()->route('sale-payments.edit', $sale_payment);
    }

    public function edit(SalePayment $sale_payment)
    {
        $sale_payment->load('sale.customer');

        $customers = Customer::orderBy('name')->get();

        $sales = Sale::where('customer_id', $sale_payment->sale->customer_id)
            ->where(function ($query) use ($sale_payment) {
                $query->where('remaining_amount', '>', 0)
                    ->orWhere('id', $sale_payment->sale_id);
            })
            ->orderByDesc('id')
            ->get();

        $payment = $sale_payment;

        return view('sale-payments.edit', compact(
            'payment',
            'customers',
            'sales'
        ));
    }

    public function update(Request $request, SalePayment $sale_payment)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'required|exists:sales,id',
            'amount' => 'required|numeric|gt:0',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $sale_payment) {
            $payment = SalePayment::whereKey($sale_payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldSaleId = (int) $payment->sale_id;
            $newSaleId = (int) $validated['sale_id'];

            $sales = Sale::whereIn('id', array_unique([$oldSaleId, $newSaleId]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldSale = $sales->get($oldSaleId);
            $newSale = $sales->get($newSaleId);

            if (!$oldSale || !$newSale) {
                throw ValidationException::withMessages([
                    'sale_id' => 'الفاتورة المحددة غير موجودة.',
                ]);
            }

            if ((int) $newSale->customer_id !== (int) $validated['customer_id']) {
                throw ValidationException::withMessages([
                    'sale_id' => 'الفاتورة لا تخص العميل المحدد.',
                ]);
            }

            $amount = (int) round((float) $validated['amount'] * 100);
            $oldPaymentAmount = (int) round((float) $payment->amount * 100);
            $oldPaid = (int) round((float) $oldSale->paid_amount * 100);
            $newPaid = (int) round((float) $newSale->paid_amount * 100);
            $total = (int) round((float) $newSale->total * 100);
            $oldPaidWithoutPayment = max(0, $oldPaid - $oldPaymentAmount);
            $paidAfterUpdate = $oldSaleId === $newSaleId
                ? $oldPaidWithoutPayment + $amount
                : $newPaid + $amount;

            if ($paidAfterUpdate > $total) {
                throw ValidationException::withMessages([
                    'amount' => 'إجمالي الدفعات سيتجاوز إجمالي الفاتورة.',
                ]);
            }

            $payment->update([
                'sale_id' => $newSaleId,
                'amount' => $amount / 100,
                'payment_date' => $validated['payment_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($oldSaleId === $newSaleId) {
                $oldSale->paid_amount = $paidAfterUpdate / 100;
                $oldSale->remaining_amount = max(0, $total - $paidAfterUpdate) / 100;
                $oldSale->save();
            } else {
                $oldPaidAfterUpdate = $oldPaidWithoutPayment;
                $oldTotal = (int) round((float) $oldSale->total * 100);

                $oldSale->paid_amount = $oldPaidAfterUpdate / 100;
                $oldSale->remaining_amount = max(0, $oldTotal - $oldPaidAfterUpdate) / 100;
                $oldSale->save();

                $newSale->paid_amount = $paidAfterUpdate / 100;
                $newSale->remaining_amount = max(0, $total - $paidAfterUpdate) / 100;
                $newSale->save();
            }
        });

        return redirect()
            ->route('sale-payments.index')
            ->with('success', 'تم تعديل التحصيل بنجاح.');
    }

    public function destroy(SalePayment $sale_payment)
    {
        DB::transaction(function () use ($sale_payment) {
            $payment = SalePayment::whereKey($sale_payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sale = Sale::whereKey($payment->sale_id)
                ->lockForUpdate()
                ->firstOrFail();

            $paid = (int) round((float) $sale->paid_amount * 100);
            $paymentAmount = (int) round((float) $payment->amount * 100);
            $total = (int) round((float) $sale->total * 100);

            $payment->delete();

            $paidAfterDelete = max(0, $paid - $paymentAmount);
            $sale->paid_amount = $paidAfterDelete / 100;
            $sale->remaining_amount = max(0, $total - $paidAfterDelete) / 100;
            $sale->save();
        });

        return redirect()
            ->route('sale-payments.index')
            ->with('success', 'تم حذف التحصيل وتحديث رصيد الفاتورة.');
    }
}
