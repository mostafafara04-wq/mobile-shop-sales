<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Purchase::with(['supplier', 'supplierPayments']);

        if ($search) {
            $query->whereHas('supplier', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })
                ->orWhere('id', $search);
        }

        $purchases = $query->paginate(10);

        $purchases->getCollection()->transform(function (Purchase $purchase): Purchase {
            $paidCents = $purchase->supplierPayments->reduce(
                fn(int $total, $payment): int => $total + $this->amountToCents($payment->amount),
                0
            );

            $purchase->setAttribute('paid_amount_display', $this->formatCents($paidCents));
            $purchase->setAttribute(
                'remaining_amount_display',
                $this->formatSignedCents($this->amountToCents($purchase->total_amount) - $paidCents)
            );

            return $purchase;
        });

        return view('purchases.index', compact('purchases'));
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.product']);
        return view('purchases.show', compact('purchase'));
    }
    public function create()
    {
        $suppliers = Supplier::all();
        return view('purchases.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
            'items.*.unit_price' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
        ]);

        $items = $data['items'];
        $quantities = $this->quantitiesByProduct($items);
        $totalAmount = $this->formatCents($this->itemsTotalInCents($items));

        $error = DB::transaction(function () use ($data, $items, $quantities, $totalAmount): ?string {
            $products = $this->lockProducts(array_keys($quantities));
            $priceError = $this->purchasePriceError($items, $products);

            if ($priceError !== null) {
                return $priceError;
            }

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'total_amount' => $totalAmount,
                'purchase_date' => $data['purchase_date'],
            ]);

            foreach ($items as $item) {
                $purchase->items()->create($item);
            }

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->increment('stock', $quantity);
            }

            return null;
        }, 3);

        if ($error !== null) {
            return back()
                ->withInput()
                ->withErrors(['items' => $error]);
        }

        return redirect()
            ->route('purchases.index')
            ->with('success', 'تم إضافة الفاتورة وتحديث المخزون بنجاح');
    }



    public function edit(Purchase $purchase)
    {
        $suppliers = Supplier::all();
        $purchase->load('items.product');
        return view('purchases.edit', compact('purchase', 'suppliers'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
            'items.*.unit_price' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
        ]);

        $newItems = $data['items'];
        $newQuantities = $this->quantitiesByProduct($newItems);
        $newTotalCents = $this->itemsTotalInCents($newItems);

        $error = DB::transaction(function () use ($purchase, $data, $newItems, $newQuantities, $newTotalCents): ?string {
            $lockedPurchase = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $payments = $lockedPurchase->supplierPayments()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'amount']);
            $hasPayments = $payments->isNotEmpty();
            $paidCents = $payments->reduce(
                fn(int $total, $payment): int => $total + $this->amountToCents($payment->amount),
                0
            );

            if ($hasPayments && (int) $data['supplier_id'] !== (int) $lockedPurchase->supplier_id) {
                return 'لا يمكن تغيير المورد بعد تسجيل مدفوعات على الفاتورة.';
            }

            if ($newTotalCents < $paidCents) {
                return 'لا يمكن أن يكون إجمالي الفاتورة أقل من المدفوع بالفعل.';
            }

            $oldItems = collect();
            $oldQuantities = [];
            $products = collect();

            $oldItems = PurchaseItem::query()
                ->where('purchase_id', $lockedPurchase->id)
                ->orderBy('product_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $oldQuantities = $this->quantitiesByProduct($oldItems->toArray());
            $productIds = array_values(array_unique(array_merge(array_keys($oldQuantities), array_keys($newQuantities))));
            $products = $this->lockProducts($productIds);

            $priceError = $this->purchasePriceError($newItems, $products);

            if ($priceError !== null) {
                return $priceError;
            }

            foreach ($productIds as $productId) {
                $product = $products->get($productId);

                if (!$product) {
                    throw (new ModelNotFoundException())->setModel(Product::class, [$productId]);
                }

                $stockAfterChange = (int) $product->stock
                    + ($newQuantities[$productId] ?? 0)
                    - ($oldQuantities[$productId] ?? 0);

                if ($stockAfterChange < 0) {
                    return 'لا يمكن تعديل الفاتورة لأن المخزون الحالي لا يكفي لعكس الكمية القديمة.';
                }
            }

            $lockedPurchase->update([
                'supplier_id' => $data['supplier_id'],
                'total_amount' => $this->formatCents($newTotalCents),
                'purchase_date' => $data['purchase_date'],
            ]);

            $lockedPurchase->items()->delete();

            foreach ($newItems as $item) {
                $lockedPurchase->items()->create($item);
            }

            foreach ($products as $productId => $product) {
                $difference = ($newQuantities[$productId] ?? 0) - ($oldQuantities[$productId] ?? 0);

                if ($difference > 0) {
                    $product->increment('stock', $difference);
                } elseif ($difference < 0) {
                    $product->decrement('stock', abs($difference));
                }
            }

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error)->withInput();
        }

        return redirect()->route('purchases.index')->with('success', 'تم تعديل الفاتورة');
    }

    public function destroy(Purchase $purchase)
    {
        $error = DB::transaction(function () use ($purchase): ?string {
            $lockedPurchase = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($lockedPurchase->supplierPayments()->exists()) {
                return 'لا يمكن حذف فاتورة لها مدفوعات مرتبطة؛ للحفاظ على سجل المدفوعات.';
            }

            $items = PurchaseItem::query()
                ->where('purchase_id', $lockedPurchase->id)
                ->orderBy('product_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $quantities = $this->quantitiesByProduct($items->toArray());
            $products = $this->lockProducts(array_keys($quantities));

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product) {
                    throw (new ModelNotFoundException())->setModel(Product::class, [$productId]);
                }

                if ((int) $product->stock < $quantity) {
                    return 'لا يمكن حذف الفاتورة لأن المخزون الحالي لا يكفي لعكس الكميات المستلمة.';
                }
            }

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->decrement('stock', $quantity);
            }

            $lockedPurchase->delete();

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->route('purchases.index')->with('success', 'تم حذف الفاتورة');
    }
    public function print(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.product']);
        return view('purchases.print', compact('purchase'));
    }

    /** @param array<int|string, array<string, mixed>> $items */
    private function quantitiesByProduct(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
        }

        return $quantities;
    }

    /** @param array<int|string, array<string, mixed>> $items */
    private function itemsTotalInCents(array $items): int
    {
        $total = 0;
        $maximum = 9_999_999_999; // DECIMAL(10,2) column limit.

        foreach ($items as $item) {
            $unitPriceCents = $this->amountToCents($item['unit_price']);
            $quantity = (int) $item['quantity'];

            if ($unitPriceCents > 0 && $quantity > intdiv($maximum - $total, $unitPriceCents)) {
                throw ValidationException::withMessages([
                    'items' => 'إجمالي عناصر الفاتورة يتجاوز الحد المالي المسموح به.',
                ]);
            }

            $total += $unitPriceCents * $quantity;
        }

        return $total;
    }

    private function amountToCents(int|float|string $amount): int
    {
        $normalized = trim((string) $amount);
        [$units, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        $units = $units === '' ? '0' : $units;
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $units * 100) + (int) $fraction;
    }

    /** @param array<int|string, array<string, mixed>> $items */
    private function purchasePriceError(array $items, $products): ?string
    {
        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);
            $purchasePriceCents = $this->amountToCents($item['unit_price']);
            $salePriceCents = $this->amountToCents($product->price);

            if ($purchasePriceCents > $salePriceCents) {
                return "المنتج {$product->name}: سعر البيع الحالي ({$this->formatCents($salePriceCents)} جنيه) أقل من سعر الشراء المدخل ({$this->formatCents($purchasePriceCents)} جنيه). يجب تعديل سعر بيع المنتج أولًا ثم حفظ فاتورة الشراء.";
            }
        }

        return null;
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function formatSignedCents(int $amount): string
    {
        return ($amount < 0 ? '-' : '') . $this->formatCents(abs($amount));
    }

    private function lockProducts(array $productIds)
    {
        if ($productIds === []) {
            return collect();
        }

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($productIds as $productId) {
            if (!$products->has($productId)) {
                throw (new ModelNotFoundException())->setModel(Product::class, [$productId]);
            }
        }

        return $products;
    }

}
