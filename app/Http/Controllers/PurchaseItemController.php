<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseItemController extends Controller
{
    public function index()
    {
        $items = PurchaseItem::with(['purchase', 'product'])->paginate(20);
        return view('purchase_items.index', compact('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:2147483647',
            'unit_price' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
        ]);

        DB::transaction(function () use ($data): void {
            $purchase = Purchase::query()->whereKey($data['purchase_id'])->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($data['product_id'])->lockForUpdate()->first();

            if (! $product) {
                throw (new ModelNotFoundException())->setModel(Product::class, [$data['product_id']]);
            }

            $items = $purchase->items()->lockForUpdate()->get(['unit_price', 'quantity'])->toArray();
            $items[] = $data;
            $totalCents = $this->itemsTotalInCents($items);
            $paidCents = $purchase->supplierPayments()->orderBy('id')->lockForUpdate()->pluck('amount')
                ->reduce(fn (int $total, $amount): int => $total + $this->amountToCents($amount), 0);

            if ($totalCents < $paidCents) {
                throw ValidationException::withMessages([
                    'items' => 'لا يمكن أن يصبح إجمالي الفاتورة أقل من المدفوع بالفعل.',
                ]);
            }

            $purchase->items()->create($data);
            $product->increment('stock', (int) $data['quantity']);
            $purchase->update(['total_amount' => $this->formatCents($totalCents)]);
        }, 3);

        return redirect()->back()->with('success', 'تم إضافة المنتج للفاتورة بنجاح');
    }

    public function destroy(PurchaseItem $item)
    {
        $error = DB::transaction(function () use ($item): ?string {
            $purchase = Purchase::query()->whereKey($item->purchase_id)->lockForUpdate()->firstOrFail();
            $lockedItem = PurchaseItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($lockedItem->product_id)->lockForUpdate()->first();

            if (! $product) {
                throw (new ModelNotFoundException())->setModel(Product::class, [$lockedItem->product_id]);
            }

            $remainingItems = $purchase->items()->where('id', '!=', $lockedItem->id)->get();

            if ($remainingItems->isEmpty()) {
                return 'لا يمكن حذف العنصر الأخير من الفاتورة؛ يجب أن تحتوي الفاتورة على عنصر واحد على الأقل.';
            }

            $newTotalCents = $this->itemsTotalInCents($remainingItems->toArray());
            $paidCents = $purchase->supplierPayments()->orderBy('id')->lockForUpdate()->pluck('amount')
                ->reduce(fn (int $total, $amount): int => $total + $this->amountToCents($amount), 0);

            if ($newTotalCents < $paidCents) {
                return 'لا يمكن حذف المنتج لأن المدفوعات المرتبطة ستتجاوز إجمالي الفاتورة الجديد.';
            }

            if ((int) $product->stock < (int) $lockedItem->quantity) {
                return 'لا يمكن حذف المنتج من الفاتورة لأن المخزون الحالي لا يكفي لعكس الكمية المستلمة.';
            }

            $product->decrement('stock', (int) $lockedItem->quantity);
            $lockedItem->delete();
            $purchase->update(['total_amount' => $this->formatCents($newTotalCents)]);

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->back()->with('success', 'تم حذف المنتج من الفاتورة');
    }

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

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
