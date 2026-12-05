<?php
namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\RepairItem;
use App\Models\Product;
use Illuminate\Http\Request;

class RepairItemController extends Controller
{
    // إضافة منتج للصيانة
    public function store(Request $request, Repair $repair)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($data['product_id']);

        // تحقق من المخزون
        if ($product->stock < $data['quantity']) {
            return back()->with('error', 'الكمية المطلوبة أكبر من الكميه في المخزون');
        }


        // إنشاء سجل جديد للمنتج المستخدم
        RepairItem::create([
            'repair_id' => $repair->id,
            'product_id' => $product->id,
            'quantity' => $data['quantity'],
            'price' => $product->price * $data['quantity'],
        ]);

        // خصم الكمية من المخزون
        $product->decrement('stock', $data['quantity']);

        // تحديث التقدير الكلي للصيانة
        $total = $repair->items()->sum('price');
        $repair->update(['price' => $total]);

        return back()->with('success', 'تم إضافة المنتج وتحديث التقدير');
    }


    // حذف منتج من الصيانة
    public function destroy(RepairItem $item)
    {
        $repair = $item->repair;
        $item->delete();

        // تحديث التقدير بعد الحذف
        $total = $repair->items()->sum('price');
        $repair->update(['price' => $total]);

        return back()->with('success', 'تم حذف المنتج وتحديث التقدير');
    }
}
