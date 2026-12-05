<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\Customer;
use Illuminate\Http\Request;

class RepairController extends Controller
{
    public function index(Request $request)
    {
        $query = Repair::with(['customer', 'payments']);

        // لو فيه بحث بالاسم أو الجهاز
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })->orWhere('device', 'like', "%{$search}%")
                ->orWhere('issue', 'like', "%{$search}%");
        }

        $repairs = $query->orderBy('id', 'desc')->paginate(10);
        return view('repairs.index', compact('repairs'));
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'device' => 'required|string',
            'issue' => 'required|string',
            'price' => 'nullable|numeric|min:0',
        ]);

        Repair::create($data);

        return redirect()->route('repairs.index')->with('success', 'تم إنشاء الصيانة بنجاح');
    }

    public function updateStatus(Repair $repair, Request $request)
    {
        $steps = ['تم الاستلام', 'الفحص', 'بانتظار الموافقة', 'قيد الإصلاح', 'جاهز', 'تم التسليم'];
        $currentIndex = array_search($repair->status, $steps);

        if ($currentIndex !== false && $currentIndex < count($steps) - 1) {
            $repair->update(['status' => $steps[$currentIndex + 1]]);
        }

        return back()->with('success', 'تم نقل الصيانة إلى المرحلة التالية');
    }

    public function reject(Repair $repair)
    {
        if ($repair->status === 'بانتظار الموافقة') {
            $repair->status = 'مرفوض';
            $repair->save();

            return redirect()->route('repairs.index')
                ->with('success', "تم رفض الجهاز R-{$repair->id} بنجاح.");
        }

        return redirect()->route('repairs.index')
            ->withErrors(['status' => 'لا يمكن رفض الجهاز إلا في مرحلة بانتظار الموافقة.']);
    }

}
