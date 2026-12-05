@extends('layouts.app')
@section('title', 'الصيانة')
@section('content')
<x-page-head title="الصيانة" sub="تابع كل جهاز من الاستلام حتى التسليم.">
  <button class="btn pri" data-open="m-repair-new">+ صيانة جديدة</button>
</x-page-head>
<div class="toolbar"><select data-filter="#repairs-table">
  <option value="">كل الحالات</option>
  @foreach (['تم الاستلام','الفحص','بانتظار الموافقة','قيد الإصلاح','جاهز','تم التسليم'] as $s)<option>{{ $s }}</option>@endforeach
</select></div>
<div class="card"><div class="tw"><table id="repairs-table">
  <thead><tr><th>الرقم</th><th>العميل</th><th>الجهاز</th><th>العطل</th><th>الفني</th><th>السعر</th><th>الحالة</th></tr></thead><tbody>
  <tr class="click" data-open="m-repair" data-status="قيد الإصلاح"><td>R-1048</td><td>أحمد محمود</td><td>iPhone 13 Pro</td><td>شاشة مكسورة</td><td>كريم</td><td>4,200 ج.م</td><td><span class="badge b-info">قيد الإصلاح</span></td></tr>
  <tr class="click" data-open="m-repair" data-status="بانتظار الموافقة"><td>R-1047</td><td>سارة السيد</td><td>Samsung S22</td><td>البطارية تفرغ بسرعة</td><td>عمر</td><td>1,100 ج.م</td><td><span class="badge b-warn">بانتظار الموافقة</span></td></tr>
  <tr class="click" data-open="m-repair" data-status="جاهز"><td>R-1046</td><td>محمد عبد الله</td><td>Redmi Note 11</td><td>لا يشحن</td><td>كريم</td><td>450 ج.م</td><td><span class="badge b-ok">جاهز</span></td></tr>
  <tr class="click" data-open="m-repair" data-status="الفحص"><td>R-1045</td><td>نور حسن</td><td>Oppo Reno 8</td><td>تلف بسبب المياه</td><td>عمر</td><td>1,800 ج.م</td><td><span class="badge b-info">الفحص</span></td></tr>
  </tbody></table></div></div>
@endsection
@push('modals')
<x-modal id="m-repair-new" title="صيانة جديدة">
  <form method="POST" action="#">@csrf
    <div class="field"><label>العميل</label><select name="customer_id"><option>أحمد محمود</option><option>سارة السيد</option><option>نور حسن</option></select></div>
    <div class="frow"><div class="field"><label>موديل الجهاز</label><input name="device" required></div><div class="field"><label>الفني</label><select name="tech"><option>كريم</option><option>عمر</option></select></div></div>
    <div class="field"><label>وصف العطل</label><input name="issue" required></div>
    <div class="field"><label>التقدير (ج.م)</label><input name="price" type="number" min="0"></div>
    <div class="actions"><button type="button" class="btn" data-close>إلغاء</button><button class="btn pri">إنشاء الصيانة</button></div>
  </form>
</x-modal>
<x-modal id="m-repair" title="صيانة R-1048">
  <div class="kv"><span>العميل</span><span>أحمد محمود</span><span>الجهاز</span><span>iPhone 13 Pro</span><span>العطل</span><span>شاشة مكسورة</span><span>الفني</span><span>كريم</span><span>التقدير</span><span>4,200 ج.م</span></div>
  <h3 style="margin-bottom:6px">الجدول الزمني للحالة</h3>
  <ul class="tl">
    <li class="done">تم الاستلام</li><li class="done">الفحص</li><li class="done">بانتظار الموافقة</li>
    <li class="done cur">قيد الإصلاح</li><li>جاهز</li><li>تم التسليم</li>
  </ul>
  <div class="actions"><button class="btn" data-close>إغلاق</button><button class="btn pri" data-toast="تم نقل R-1048 إلى جاهز">نقل إلى جاهز</button></div>
</x-modal>
@endpush
