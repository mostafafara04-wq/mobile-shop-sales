<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\RepairItem;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Milon\Barcode\DNS1D;

class ProductController extends Controller
{
    private const BARCODE_LABEL_MAX_COPIES = 100;

    /**
     * معاينة ملصقات الباركود وطباعتها من المتصفح.
     */
    public function barcodeLabels(Request $request, DNS1D $barcode)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id'),
            ],
            'qty' => [
                'required',
                'integer',
                'min:1',
                'max:' . self::BARCODE_LABEL_MAX_COPIES,
            ],
        ], [
            'product_id.required' => 'اختر منتجًا لمعاينة الباركود.',
            'product_id.exists' => 'المنتج المحدد غير موجود.',
            'qty.required' => 'أدخل عدد الملصقات.',
            'qty.integer' => 'عدد الملصقات يجب أن يكون رقمًا صحيحًا.',
            'qty.min' => 'عدد الملصقات يجب أن يكون واحدًا على الأقل.',
            'qty.max' => 'الحد الأقصى لعدد الملصقات هو '
                . self::BARCODE_LABEL_MAX_COPIES . '.',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $qty = (int) $validated['qty'];

        if (blank($product->code)) {
            return back()
                ->withErrors([
                    'product_id' => 'لا يمكن إنشاء باركود لأن كود المنتج فارغ.',
                ])
                ->withInput();
        }

        $barcodeImage = $barcode->getBarcodePNG(
            (string) $product->code,
            'C128',
            2,
            48,
            [0, 0, 0],
            false,
            [255, 255, 255]
        );

        $barcodeDataUri = 'data:image/png;base64,' . $barcodeImage;

        $labels = array_fill(0, $qty, $barcodeDataUri);

        return view('products.barcode', [
            'product' => $product,
            'labels' => $labels,
            'qty' => $qty,
            'maxCopies' => self::BARCODE_LABEL_MAX_COPIES,
        ]);
    }

    /**
     * البحث عن المنتجات لاستخدامها في اختيار الباركود.
     */
    public function searchForBarcodeLabels(Request $request)
    {
        $validated = $request->validate([
            'term' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim($validated['term'] ?? '');

        if ($term === '') {
            return response()->json([]);
        }

        return Product::query()
            ->select(['id', 'name', 'code'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn(Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'text' => ($product->code ?: 'بدون كود')
                    . ' — ' . $product->name,
            ])
            ->values();
    }

    /**
     * عرض المنتجات مع البحث والترقيم.
     */
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(10)->withQueryString();

        return view('products.index', compact('products'));
    }

    /**
     * صفحة إضافة منتج.
     */
    public function create()
    {
        return view('products.create');
    }


    /**
     * حفظ منتج جديد.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:1'],
        ]);

        $validated['code'] = (string) random_int(10000, 99999);

        $product = Product::create($validated);

        if ($request->input('action') === 'print') {
            return redirect()->route('products.print', [
                'id' => $product->id,
                'qty' => 1,
            ]);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'تم إضافة المنتج بنجاح. كود المنتج: ' . $product->code);

    }

    /**
     * التوجيه إلى صفحة معاينة الباركود.
     */
    public function print($id, Request $request)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'qty' => [
                'required',
                'integer',
                'min:1',
                'max:' . self::BARCODE_LABEL_MAX_COPIES,
            ],
        ]);

        return redirect()->route('products.barcode-labels', [
            'product_id' => $product->id,
            'qty' => (int) $validated['qty'],
        ]);
    }

    /**
     * تعديل منتج.
     */
    public function edit(Product $product)
    {
        return view('products.edit', compact('product'));
    }

    /**
     * تحديث منتج.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $priceError = DB::transaction(function () use ($product, $validated): ?string {
            $lockedProduct = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lastPurchasePrice = PurchaseItem::query()
                ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
                ->where('purchase_items.product_id', $lockedProduct->id)
                ->orderByDesc('purchases.purchase_date')
                ->orderByDesc('purchases.id')
                ->orderByDesc('purchase_items.id')
                ->value('purchase_items.unit_price');

            if ($lastPurchasePrice !== null) {
                $newPriceCents = (int) round((float) $validated['price'] * 100);
                $lastPurchasePriceCents = (int) round((float) $lastPurchasePrice * 100);

                if ($newPriceCents < $lastPurchasePriceCents) {
                    return 'لا يمكن أن يكون سعر البيع أقل من سعر آخر فاتورة شراء: '
                        . number_format((float) $lastPurchasePrice, 2, '.', ',') . ' جنيه.';
                }
            }

            $lockedProduct->update($validated);

            return null;
        }, 3);

        if ($priceError !== null) {
            return back()->withErrors(['price' => $priceError])->withInput();
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'تم تحديث المنتج بنجاح');
    }

    /**
     * حذف منتج غير مرتبط بحركات سابقة.
     */
    public function destroy(Product $product)
    {
        $hasHistory = DB::transaction(function () use ($product): bool {
            $lockedProduct = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasHistory =
                PurchaseItem::where(
                    'product_id',
                    $lockedProduct->id
                )->exists()
                || SaleItem::where(
                    'product_id',
                    $lockedProduct->id
                )->exists()
                || RepairItem::where(
                    'product_id',
                    $lockedProduct->id
                )->exists();

            if (!$hasHistory) {
                $lockedProduct->delete();
            }

            return $hasHistory;
        });

        if ($hasHistory) {
            return back()->with(
                'error',
                'لا يمكن حذف منتج مرتبط بحركات مخزون أو فواتير سابقة.'
            );
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'تم حذف المنتج بنجاح');
    }
}
