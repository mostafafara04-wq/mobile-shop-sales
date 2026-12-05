<?php

namespace App\Http\Controllers;

use App\Models\SupplierPayment;
use App\Models\Supplier;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = SupplierPayment::with(['supplier', 'purchase']);

        if ($search) {
            $query->whereHas('supplier', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })
                ->orWhereHas('purchase', function ($q) use ($search) {
                    $q->where('id', $search);
                });
        }

        $payments = $query->paginate(10);

        return view('supplier_payments.index', compact('payments'));
    }


    public function create()
    {
        return view('supplier_payments.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_id' => 'nullable|exists:purchases,id',
            'amount' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
            'payment_date' => 'required|date',
        ]);

        $error = DB::transaction(function () use ($data): ?string {
            $purchaseId = $data['purchase_id'] ?? null;

            if ($purchaseId !== null) {
                $purchase = Purchase::query()->whereKey($purchaseId)->lockForUpdate()->firstOrFail();

                if ((int) $purchase->supplier_id !== (int) $data['supplier_id']) {
                    return 'المورد المحدد لا يطابق مورد فاتورة الشراء.';
                }

                $paidCents = $this->paidCents($purchase);
                if ($paidCents + $this->amountToCents($data['amount']) > $this->amountToCents($purchase->total_amount)) {
                    return 'المبلغ المدفوع يتجاوز إجمالي الفاتورة!';
                }
            }

            SupplierPayment::create($data);

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error)->withInput();
        }

        return redirect()->route('supplier_payments.index')->with('success', 'تم تسجيل الدفع بنجاح');
    }

    public function edit(SupplierPayment $supplierPayment)
    {
        return view('supplier_payments.edit', compact('supplierPayment'));
    }

    public function update(Request $request, SupplierPayment $supplierPayment)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_id' => 'nullable|exists:purchases,id',
            'amount' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
            'payment_date' => 'required|date',
        ]);

        $error = DB::transaction(function () use ($supplierPayment, $data): ?string {
            // Take a non-locking snapshot only to discover the invoice ids. Verify it again
            // after acquiring invoice locks and then the payment row lock.
            $initialPayment = SupplierPayment::query()
                ->select(['id', 'purchase_id'])
                ->whereKey($supplierPayment->id)
                ->firstOrFail();
            $targetPurchaseId = array_key_exists('purchase_id', $data)
                ? $data['purchase_id']
                : $initialPayment->purchase_id;
            $purchases = $this->lockPurchases([$initialPayment->purchase_id, $targetPurchaseId]);
            $lockedPayment = SupplierPayment::query()
                ->whereKey($supplierPayment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) ($lockedPayment->purchase_id ?? 0) !== (int) ($initialPayment->purchase_id ?? 0)) {
                return 'تم تعديل ارتباط الدفعة بالتزامن. أعد تحميل الصفحة ثم حاول مرة أخرى.';
            }

            if ($targetPurchaseId !== null) {
                $purchase = $purchases->get((int) $targetPurchaseId);

                if ((int) $purchase->supplier_id !== (int) $data['supplier_id']) {
                    return 'المورد المحدد لا يطابق مورد فاتورة الشراء.';
                }

                $paidCents = $this->paidCents($purchase, $lockedPayment->id);
                if ($paidCents + $this->amountToCents($data['amount']) > $this->amountToCents($purchase->total_amount)) {
                    return 'المبلغ المدفوع يتجاوز إجمالي الفاتورة!';
                }
            }

            $lockedPayment->update($data);

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error)->withInput();
        }

        return redirect()->route('supplier_payments.index')->with('success', 'تم تعديل بيانات الدفع');
    }

    public function destroy(SupplierPayment $supplierPayment)
    {
        $error = DB::transaction(function () use ($supplierPayment): ?string {
            $initialPayment = SupplierPayment::query()
                ->select(['id', 'purchase_id'])
                ->whereKey($supplierPayment->id)
                ->firstOrFail();
            $this->lockPurchases([$initialPayment->purchase_id]);

            $lockedPayment = SupplierPayment::query()
                ->whereKey($supplierPayment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) ($lockedPayment->purchase_id ?? 0) !== (int) ($initialPayment->purchase_id ?? 0)) {
                return 'تم تعديل ارتباط الدفعة بالتزامن. أعد تحميل الصفحة ثم حاول مرة أخرى.';
            }

            $lockedPayment->delete();

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->route('supplier_payments.index')->with('success', 'تم حذف الدفع');
    }

    /** @param array<int, int|string|null> $purchaseIds */
    private function lockPurchases(array $purchaseIds)
    {
        $ids = collect($purchaseIds)
            ->filter(fn ($id): bool => $id !== null)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->sort()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $purchases = Purchase::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($ids as $id) {
            if (! $purchases->has($id)) {
                throw (new ModelNotFoundException())->setModel(Purchase::class, [$id]);
            }
        }

        return $purchases;
    }

    private function paidCents(Purchase $purchase, ?int $exceptPaymentId = null): int
    {
        $payments = $purchase->supplierPayments();

        if ($exceptPaymentId !== null) {
            $payments->where('id', '!=', $exceptPaymentId);
        }

        return $payments->orderBy('id')->lockForUpdate()->pluck('amount')->reduce(
            fn (int $total, $amount): int => $total + $this->amountToCents($amount),
            0
        );
    }

    private function amountToCents(int|float|string $amount): int
    {
        $normalized = trim((string) $amount);
        [$units, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        $units = $units === '' ? '0' : $units;
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $units * 100) + (int) $fraction;
    }
}
