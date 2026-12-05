<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    /**
     * عرض صفحة نقطة البيع مع السيرش والباجنيشن
     */
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('id', $request->search);
        }

        $products = $query->paginate(12);

        return view('sales.index', compact('products'));
    }

    /**
     * تسجيل عملية بيع جديدة (فاتورة كاملة)
     */
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',

            'payment_method' => 'required|string',
            'payment_type' => 'required|in:فوري,آجل',

            'paid_amount' => 'required_if:payment_type,آجل|nullable|numeric|min:0',

            'customer_id' => 'nullable|exists:customers,id',
        ]);

        if ($request->payment_type === 'آجل' && !$request->customer_id) {
            return back()
                ->withErrors(['customer_id' => 'يجب اختيار العميل عند البيع بالآجل.'])
                ->withInput();
        }

        $items = $request->input('items');
        $quantitiesByProduct = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];

            $quantitiesByProduct[$productId] =
                ($quantitiesByProduct[$productId] ?? 0) + (int) $item['quantity'];
        }

        $insufficientStockMessage = DB::transaction(function () use ($request, $items, $quantitiesByProduct): ?string {

            $products = Product::query()
                ->whereIn('id', array_keys($quantitiesByProduct))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantitiesByProduct as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product) {
                    throw (new ModelNotFoundException())
                        ->setModel(Product::class, [$productId]);
                }

                if ($product->stock < $quantity) {
                    return 'المخزون غير كافي للمنتج: ' . $product->name;
                }
            }

            // حساب الإجمالي من أسعار المنتجات الموجودة في قاعدة البيانات.
            $totalCents = 0;

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);
                $quantity = (int) $item['quantity'];

                $priceCents = (int) round((float) $product->price * 100);

                $totalCents += $priceCents * $quantity;
            }

            $paidCents = $request->payment_type === 'فوري'
                ? $totalCents
                : (int) round((float) $request->paid_amount * 100);

            if ($paidCents > $totalCents) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'paid_amount' => 'المبلغ المدفوع لا يمكن أن يكون أكبر من إجمالي الفاتورة.',
                ]);
            }

            $remainingCents = $totalCents - $paidCents;

            $sale = Sale::create([
                'customer_id' => $request->customer_id,
                'payment_method' => $request->payment_method,
                'total' => $totalCents / 100,
                'paid_amount' => $paidCents / 100,
                'remaining_amount' => $remainingCents / 100,
            ]);

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);
                $quantity = (int) $item['quantity'];

                $product->decrement('stock', $quantity);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                ]);
            }

            return null;

        }, 3);

        if ($insufficientStockMessage !== null) {
            return back()->with('error', $insufficientStockMessage);
        }

        return redirect()->route('sales.index')
            ->with('success', 'تمت عملية البيع بنجاح');
    }
    public function storeAndPrint(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',

            'payment_method' => 'required|string',
            'payment_type' => 'required|in:فوري,آجل',

            'paid_amount' => 'required_if:payment_type,آجل|nullable|numeric|min:0',

            'customer_id' => 'nullable|exists:customers,id',
        ]);

        if ($request->payment_type === 'آجل' && !$request->customer_id) {
            return back()
                ->withErrors(['customer_id' => 'يجب اختيار العميل عند البيع بالآجل.'])
                ->withInput();
        }

        $items = $request->input('items');
        $quantitiesByProduct = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];

            $quantitiesByProduct[$productId] =
                ($quantitiesByProduct[$productId] ?? 0) + (int) $item['quantity'];
        }

        $sale = DB::transaction(function () use ($request, $items, $quantitiesByProduct) {

            $products = Product::query()
                ->whereIn('id', array_keys($quantitiesByProduct))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantitiesByProduct as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product) {
                    throw (new ModelNotFoundException())
                        ->setModel(Product::class, [$productId]);
                }

                if ($product->stock < $quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'المخزون غير كافي للمنتج: ' . $product->name,
                    ]);
                }
            }

            $totalCents = 0;

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);

                $totalCents +=
                    (int) round((float) $product->price * 100)
                    * (int) $item['quantity'];
            }

            $paidCents = $request->payment_type === 'فوري'
                ? $totalCents
                : (int) round((float) $request->paid_amount * 100);

            if ($paidCents > $totalCents) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'paid_amount' => 'المبلغ المدفوع لا يمكن أن يكون أكبر من إجمالي الفاتورة.',
                ]);
            }

            $sale = Sale::create([
                'customer_id' => $request->customer_id,
                'payment_method' => $request->payment_method,
                'total' => $totalCents / 100,
                'paid_amount' => $paidCents / 100,
                'remaining_amount' => ($totalCents - $paidCents) / 100,
            ]);

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);
                $quantity = (int) $item['quantity'];

                $product->decrement('stock', $quantity);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                ]);
            }

            return $sale;
        }, 3);

        return redirect()->route('sales.print', $sale->id);
    }

    /**
     * عرض فاتورة البيع للطباعة
     */
    public function print(Sale $sale)
    {
        $sale->load(['items.product', 'customer']);

        return view('sales.print', compact('sale'));
    }
    /**
     * عرض سجل المبيعات مع الباجنيشن
     */
    public function allSales()
    {
        $sales = Sale::with(['items.product', 'customer'])->latest()->paginate(20);
        return view('sales.allSales', compact('sales'));
    }
}
