<?php

namespace App\Http\Controllers;

use App\Models\Waste;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WasteController extends Controller
{
    // عرض كل الهالك
    public function index()
    {
        $wastes = Waste::with('product')
            ->orderBy('waste_date', 'desc')
            ->paginate(10);

        return view('wastes.index', compact('wastes'));
    }

    // عرض فورم إضافة هالك جديد
    public function create()
    {
        $products = Product::all();

        return view('wastes.create', compact('products'));
    }

    // حفظ هالك جديد
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
            'waste_date' => ['required', 'date'],
        ]);

        $error = DB::transaction(function () use ($data): ?string {
            $product = Product::query()
                ->whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $product->stock < (int) $data['quantity']) {
                return 'الكمية المطلوبة أكبر من المخزون المتاح لهذا المنتج.';
            }

            Waste::create($data);

            $product->decrement('stock', (int) $data['quantity']);

            return null;
        }, 3);

        if ($error !== null) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => $error]);
        }

        return redirect()
            ->route('wastes.index')
            ->with('success', 'تم تسجيل الهالك وتحديث المخزون بنجاح');
    }

    // عرض فورم تعديل هالك
    public function edit(Waste $waste)
    {
        $products = Product::all();

        return view('wastes.edit', compact('waste', 'products'));
    }

    // تحديث هالك
    public function update(Request $request, Waste $waste)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
            'waste_date' => ['required', 'date'],
        ]);

        $error = DB::transaction(function () use ($waste, $data): ?string {
            $lockedWaste = Waste::query()
                ->whereKey($waste->id)
                ->lockForUpdate()
                ->firstOrFail();

            $productIds = array_values(array_unique([
                (int) $lockedWaste->product_id,
                (int) $data['product_id'],
            ]));

            sort($productIds);

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldProduct = $products->get((int) $lockedWaste->product_id);
            $newProduct = $products->get((int) $data['product_id']);

            if (!$oldProduct || !$newProduct) {
                abort(404);
            }

            $oldQuantity = (int) $lockedWaste->quantity;
            $newQuantity = (int) $data['quantity'];

            // لو نفس المنتج
            if ($oldProduct->is($newProduct)) {
                $difference = $newQuantity - $oldQuantity;

                if (
                    $difference > 0 &&
                    (int) $newProduct->stock < $difference
                ) {
                    return 'الكمية المطلوبة أكبر من المخزون المتاح لهذا المنتج.';
                }

                if ($difference > 0) {
                    $newProduct->decrement('stock', $difference);
                } elseif ($difference < 0) {
                    $newProduct->increment('stock', abs($difference));
                }
            } else {
                // لو تم تغيير المنتج
                if ((int) $newProduct->stock < $newQuantity) {
                    return 'الكمية المطلوبة أكبر من المخزون المتاح للمنتج الجديد.';
                }

                // إرجاع الكمية القديمة
                $oldProduct->increment('stock', $oldQuantity);

                // خصم الكمية الجديدة
                $newProduct->decrement('stock', $newQuantity);
            }

            $lockedWaste->update($data);

            return null;
        }, 3);

        if ($error !== null) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => $error]);
        }

        return redirect()
            ->route('wastes.index')
            ->with('success', 'تم تحديث بيانات الهالك بنجاح');
    }

    // حذف هالك
    public function destroy(Waste $waste)
    {
        DB::transaction(function () use ($waste): void {
            $lockedWaste = Waste::query()
                ->whereKey($waste->id)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->whereKey($lockedWaste->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            // إرجاع الكمية للمخزون
            $product->increment('stock', (int) $lockedWaste->quantity);

            $lockedWaste->delete();
        }, 3);

        return redirect()
            ->route('wastes.index')
            ->with('success', 'تم حذف الهالك بنجاح');
    }
}
