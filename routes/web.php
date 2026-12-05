<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\RepairItemController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SaleItemController;
use App\Http\Controllers\PurchaseItemController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\WasteController;
use App\Http\Controllers\CashboxController;
use App\Http\Controllers\ScreenLockController;
use App\Http\Controllers\DashboardController;
use App\Models\Product;
use App\Models\Supplier;

/*
|--------------------------------------------------------------------------
| الصفحة الرئيسية
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Operational routes (authenticated users)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/', function () {
        return view('welcome');
    })->name('welcome');


    Route::post('/screen-lock/lock', [ScreenLockController::class, 'lock'])
        ->name('screen-lock.lock');

    Route::post('/screen-lock/unlock', [ScreenLockController::class, 'unlock'])
        ->name('screen-lock.unlock');

    /*
    |--------------------------------------------------------------------------
    | API Endpoints
    |--------------------------------------------------------------------------
    */

    // API المنتجات المستخدمة في المبيعات والصيانة
    Route::get('/api/products', function (Request $request) {

        $search = $request->input('term');

        $query = Product::select('id', 'name', 'code', 'price', 'stock')
            ->where('stock', '>', 0);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $products = $query->limit(20)->get();

        return response()->json(
            $products->map(fn($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'price' => $p->price,
                'stock' => $p->stock,
                'text' => "{$p->code} - {$p->name} ({$p->price} ج.م)"
            ])
        );

    })->name('api.products');


    // API المنتجات المستخدمة في فواتير الشراء
    Route::get('/api/products/purchase', function (Request $request) {

        $search = $request->input('term');

        $query = Product::select('id', 'name', 'code', 'price', 'stock');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $products = $query->limit(20)->get();

        return response()->json(
            $products->map(fn($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'price' => $p->price,
                'stock' => $p->stock,
                'text' => "{$p->code} - {$p->name} ({$p->price} ج.م)"
            ])
        );

    })->name('api.products.purchase');


    // API العملاء
    Route::get('/api/customers', [CustomerController::class, 'allCustomers'])
        ->name('api.customers');

    // API إصلاحات العميل
    Route::get('/api/customers/{customer}/repairs', [CustomerController::class, 'repairs']);


    // API الموردين
    Route::get('/api/suppliers', function (Request $request) {

        $search = $request->input('term');

        $query = Supplier::select('id', 'name', 'phone', 'address');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->limit(20)->get();

        return response()->json(
            $suppliers->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'phone' => $s->phone,
                'text' => "{$s->name} ({$s->phone})"
            ])
        );

    })->name('api.suppliers');


    // API فواتير المورد
    Route::get('/api/suppliers/{supplier}/purchases', function (Supplier $supplier) {

        $paidTotals = \Illuminate\Support\Facades\DB::table('supplier_payments')
            ->select('purchase_id')
            ->selectRaw('SUM(amount) as paid_amount')
            ->groupBy('purchase_id');

        $purchases = $supplier->purchases()
            ->leftJoinSub($paidTotals, 'payment_totals', function ($join) {
                $join->on('purchases.id', '=', 'payment_totals.purchase_id');
            })
            ->whereRaw('purchases.total_amount > COALESCE(payment_totals.paid_amount, 0)')
            ->select(
                'purchases.id',
                'purchases.total_amount',
                'purchases.purchase_date'
            )
            ->selectRaw('COALESCE(payment_totals.paid_amount, 0) as paid_amount')
            ->get();

        return response()->json(
            $purchases->map(function ($purchase) {

                $remaining = (float) $purchase->total_amount
                    - (float) $purchase->paid_amount;

                return [
                    'id' => $purchase->id,
                    'text' => "فاتورة رقم {$purchase->id} - المتبقي "
                        . number_format($remaining, 2)
                        . " ج.م ({$purchase->purchase_date})"
                ];
            })
        );

    })->name('api.supplier.purchases');


    /*
    |--------------------------------------------------------------------------
    | Users & Roles
    |--------------------------------------------------------------------------
    */

    Route::get('/users', [UserController::class, 'index'])
        /* ->middleware('permission:users.view') */
        ->name('users.index');

    Route::put('/users/{user}/role', [UserController::class, 'updateRole'])
        /* ->middleware('permission:users.updateRole') */
        ->name('users.updateRole');

    Route::get('/roles', [RoleController::class, 'index'])
        /* ->middleware('permission:roles.view') */
        ->name('roles.index');

    Route::post('/roles', [RoleController::class, 'store'])
        /* ->middleware('permission:roles.create') */
        ->name('roles.store');

    Route::get('/roles/{role}/permissions', [RoleController::class, 'permissions'])
        /* ->middleware('permission:roles.view') */
        ->name('roles.permissions');

    Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
        /* ->middleware('permission:roles.edit') */
        ->name('roles.updatePermissions');


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('verified')
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Product Barcode & Printing
    |--------------------------------------------------------------------------
    */

    Route::get('/products/barcode-labels', [
        ProductController::class,
        'barcodeLabels',
    ])->name('products.barcode-labels');

    Route::get('/products/{id}/print', [
        ProductController::class,
        'print',
    ])->name('products.print');

    Route::get('/products/barcode-search', [
        ProductController::class,
        'searchForBarcodeLabels',
    ])->name('products.barcode-search');

    Route::get('/cashbox', [CashboxController::class, 'index'])
        ->middleware('permission:cashbox.view')
        ->name('cashbox.index');

    /*
    |--------------------------------------------------------------------------
    | POS (نقطة البيع)
    |--------------------------------------------------------------------------
    */

    Route::get('/sales', [SalesController::class, 'index'])
        ->middleware('permission:sales.view')
        ->name('sales.index');

    Route::post('/sales', [SalesController::class, 'store'])
        ->middleware('permission:sales.create')
        ->name('sales.store');

    Route::get('/sales/all', [SalesController::class, 'allSales'])
        ->middleware('permission:sales.view')
        ->name('sales.allSales');

    Route::get('/sale-items', [SaleItemController::class, 'index'])
        ->middleware('permission:sales.view')
        ->name('sale_items.index');

    // إتمام البيع والطباعة
    Route::post('/sales/store-and-print', [SalesController::class, 'storeAndPrint'])
        ->middleware('permission:sales.create')->name('sales.storeAndPrint');

    // عرض فاتورة البيع
    Route::get('/sales/{sale}/print', [SalesController::class, 'print'])
        ->name('sales.print');
    /*
    |--------------------------------------------------------------------------
    | Resources (CRUD)
    |--------------------------------------------------------------------------
    */

    Route::resource('customers', CustomerController::class)->middleware([
        'index' => 'permission:customers.view',
        'show' => 'permission:customers.view',
        'create' => 'permission:customers.create',
        'store' => 'permission:customers.create',
        'edit' => 'permission:customers.edit',
        'update' => 'permission:customers.edit',
        'destroy' => 'permission:customers.delete',
    ]);

    Route::resource('products', ProductController::class)
        ->except(['show'])
        ->middleware([
            'index' => 'permission:products.view',
            'create' => 'permission:products.create',
            'store' => 'permission:products.create',
            'edit' => 'permission:products.edit',
            'update' => 'permission:products.edit',
            'destroy' => 'permission:products.delete',
        ]);

    Route::resource('suppliers', SupplierController::class)->middleware([
        'index' => 'permission:suppliers.view',
        'show' => 'permission:suppliers.view',
        'create' => 'permission:suppliers.create',
        'store' => 'permission:suppliers.create',
        'edit' => 'permission:suppliers.edit',
        'update' => 'permission:suppliers.edit',
        'destroy' => 'permission:suppliers.delete',
    ]);

    Route::resource('purchases', PurchaseController::class)->middleware([
        'index' => 'permission:purchases.view',
        'show' => 'permission:purchases.view',
        'create' => 'permission:purchases.create',
        'store' => 'permission:purchases.create',
        'edit' => 'permission:purchases.edit',
        'update' => 'permission:purchases.edit',
        'destroy' => 'permission:purchases.delete',
    ]);

    Route::resource('supplier_payments', SupplierPaymentController::class)->middleware([
        'index' => 'permission:supplier_payments.view',
        'show' => 'permission:supplier_payments.view',
        'create' => 'permission:supplier_payments.create',
        'store' => 'permission:supplier_payments.create',
        'edit' => 'permission:supplier_payments.edit',
        'update' => 'permission:supplier_payments.edit',
        'destroy' => 'permission:supplier_payments.delete',
    ]);

    Route::resource('expenses', ExpenseController::class)->middleware([
        'index' => 'permission:expenses.view',
        'show' => 'permission:expenses.view',
        'create' => 'permission:expenses.create',
        'store' => 'permission:expenses.create',
        'edit' => 'permission:expenses.edit',
        'update' => 'permission:expenses.edit',
        'destroy' => 'permission:expenses.delete',
    ]);

    Route::get('/reports', [ReportsController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    Route::get('/reports/show', [ReportsController::class, 'show'])
        ->middleware('permission:reports.view')
        ->name('reports.show');

    Route::get('/reports/expenses', [ReportsController::class, 'expenses'])
        ->middleware('permission:reports.view')
        ->name('reports.expenses');

    Route::get('/reports/sales', [ReportsController::class, 'sales'])
        ->middleware('permission:reports.view')
        ->name('reports.sales');

    Route::get('/reports/purchases', [ReportsController::class, 'purchases'])
        ->middleware('permission:reports.view')
        ->name('reports.purchases');

    Route::get('/reports/supplier-payments', [ReportsController::class, 'supplierPayments'])
        ->middleware('permission:reports.view')
        ->name('reports.supplierPayments');

    Route::get('/reports/cashbox', [ReportsController::class, 'cashbox'])
        ->middleware('permission:cashbox.view')
        ->name('reports.cashbox');

    Route::get('/reports/low-stock', [ReportsController::class, 'lowStock'])
        ->middleware('permission:reports.view')
        ->name('reports.lowStock');

    Route::get('/reports/{report}/export/{format}', ReportExportController::class)
        ->middleware('permission:reports.export')
        ->where(['report' => 'expenses|sales|purchases|supplier-payments|cashbox|low-stock', 'format' => 'pdf|xlsx'])
        ->name('reports.export');
    /*
    |--------------------------------------------------------------------------
    | Sale Payments (مدفوعات المبيعات)
    |--------------------------------------------------------------------------
    */

    // API فواتير العميل التي عليها مبالغ متبقية
    Route::get('/sale-payments/customer-sales/{customer}', [
        SalePaymentController::class,
        'customerSales'
    ])
        ->middleware('permission:payments.create|payments.edit')
        ->name('salePayments.customerSales');


    // CRUD مدفوعات المبيعات
    Route::resource('sale-payments', SalePaymentController::class)
        ->middleware([
            'index' => 'permission:payments.view',
            'show' => 'permission:payments.view',
            'create' => 'permission:payments.create',
            'store' => 'permission:payments.create',
            'edit' => 'permission:payments.edit',
            'update' => 'permission:payments.edit',
            'destroy' => 'permission:payments.delete',
        ]);


    /*
    |--------------------------------------------------------------------------
    | Wastes (الهالك)
    |--------------------------------------------------------------------------
    */

    Route::resource('wastes', WasteController::class)->middleware([
        'index' => 'permission:wastes.view',
        'create' => 'permission:wastes.create',
        'store' => 'permission:wastes.create',
        'edit' => 'permission:wastes.edit',
        'update' => 'permission:wastes.edit',
        'destroy' => 'permission:wastes.delete',
    ]);


    /*
    |--------------------------------------------------------------------------
    | Purchase Items
    |--------------------------------------------------------------------------
    */

    Route::delete('/purchase-items/{item}', [PurchaseItemController::class, 'destroy'])
        ->name('purchaseItems.destroy');

    Route::get('/purchases/{purchase}/print', [PurchaseController::class, 'print'])
        ->name('purchases.print');

});




require __DIR__ . '/auth.php';
