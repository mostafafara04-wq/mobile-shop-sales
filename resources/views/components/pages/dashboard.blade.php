@extends('layouts.app')
@section('content')
<x-page-head title="لوحة التحكم" sub="أهلاً بعودتك — هذا وضع المحل اليوم."/>
<div class="grid g4">
  <div class="card stat"><small>إجمالي المبيعات</small><b>86,850 ج.م</b><span class="trend">▲ 12.4% عن الأسبوع الماضي</span></div>
  <div class="card stat"><small>إيرادات الصيانة</small><b>40,250 ج.م</b><span class="trend">▲ 8.1% عن الأسبوع الماضي</span></div>
  <div class="card stat"><small>صيانات نشطة</small><b>5</b><span class="trend">3 بانتظار قطع غيار</span></div>
  <div class="card stat"><small>مخزون منخفض</small><b>4 أصناف</b><span class="trend dn">يلزم إعادة الطلب</span></div>
</div>
<div class="grid g32">
  <div class="card"><h3>الإيرادات — آخر 7 أيام <span class="badge b-mute">ج.م</span></h3>@include('partials.chart')</div>
  <div class="card"><h3>مخزون منخفض</h3>
    <div class="low"><div>كابل Type-C 1m<small style="display:block;color:var(--mute)">ACC-102</small></div><span class="badge b-bad">متبقي 5</span></div>
    <div class="low"><div>زجاج حماية آيفون 13<small style="display:block;color:var(--mute)">ACC-103</small></div><span class="badge b-bad">متبقي 3</span></div>
    <div class="low"><div>باور بانك 10000 مللي أمبير<small style="display:block;color:var(--mute)">ACC-106</small></div><span class="badge b-bad">متبقي 2</span></div>
  </div>
</div>
<div class="grid g2">
  <div class="card"><h3>أحدث الصيانات <a href="{{ route('repairs') }}" class="btn sm">عرض الكل</a></h3><div class="tw"><table>
    <thead><tr><th>الرقم</th><th>العميل</th><th>الجهاز</th><th>الحالة</th></tr></thead><tbody>
    <tr><td>R-1048</td><td>أحمد محمود</td><td>iPhone 13 Pro</td><td><span class="badge b-info">قيد الإصلاح</span></td></tr>
    <tr><td>R-1047</td><td>سارة السيد</td><td>Samsung S22</td><td><span class="badge b-warn">بانتظار الموافقة</span></td></tr>
    <tr><td>R-1046</td><td>محمد عبد الله</td><td>Redmi Note 11</td><td><span class="badge b-ok">جاهز</span></td></tr>
    </tbody></table></div></div>
  <div class="card"><h3>أحدث المبيعات <a href="{{ route('sales') }}" class="btn sm">بيع جديد</a></h3><div class="tw"><table>
    <thead><tr><th>الرقم</th><th>العميل</th><th>الإجمالي</th><th>الدفع</th></tr></thead><tbody>
    <tr><td>S-3021</td><td>عميل عابر</td><td>350 ج.م</td><td>نقدي</td></tr>
    <tr><td>S-3020</td><td>نور حسن</td><td>780 ج.م</td><td>بطاقة</td></tr>
    <tr><td>S-3019</td><td>عميل عابر</td><td>240 ج.م</td><td>نقدي</td></tr>
    </tbody></table></div></div>
</div>
@endsection
