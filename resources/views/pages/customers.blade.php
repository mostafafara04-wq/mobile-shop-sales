@extends('layouts.app')
@section('title', 'العملاء')
@section('content')
<x-page-head title="العملاء" sub="كل من أصلح جهازاً أو اشترى من المحل.">
  <button class="btn pri" data-open="m-customer">+ إضافة عميل</button>
</x-page-head>
<div class="card"><div class="tw"><table>
  <thead><tr><th>الاسم</th><th>الهاتف</th><th>المدينة</th><th>الصيانة</th><th>إجمالي المشتريات</th></tr></thead><tbody>
  <tr class="click" data-open="m-customer-details"><td><b>أحمد محمود</b></td><td>0100 123 4567</td><td>طنطا</td><td>4</td><td>5,200 ج.م</td></tr>
  <tr class="click" data-open="m-customer-details"><td><b>سارة السيد</b></td><td>0111 765 4321</td><td>القاهرة</td><td>2</td><td>3,150 ج.م</td></tr>
  <tr class="click" data-open="m-customer-details"><td><b>محمد عبد الله</b></td><td>0122 458 9012</td><td>المحلة</td><td>1</td><td>850 ج.م</td></tr>
  <tr class="click" data-open="m-customer-details"><td><b>نور حسن</b></td><td>0155 302 7788</td><td>طنطا</td><td>3</td><td>4,780 ج.م</td></tr>
  </tbody></table></div></div>
@endsection
@push('modals')
<x-modal id="m-customer" title="إضافة عميل">
  <form method="POST" action="#">@csrf
    <div class="field"><label>الاسم بالكامل</label><input name="name" required></div>
    <div class="frow"><div class="field"><label>الهاتف</label><input name="phone" required></div><div class="field"><label>المدينة</label><input name="city"></div></div>
    <div class="actions"><button type="button" class="btn" data-close>إلغاء</button><button class="btn pri">حفظ العميل</button></div>
  </form>
</x-modal>
<x-modal id="m-customer-details" title="أحمد محمود">
  <div class="kv"><span>الهاتف</span><span>0100 123 4567</span><span>المدينة</span><span>طنطا</span><span>الصيانة</span><span>4</span><span>إجمالي المشتريات</span><span>5,200 ج.م</span></div>
  <h3 style="margin-bottom:6px">أحدث الصيانات</h3>
  <div class="tw"><table><thead><tr><th>الرقم</th><th>الجهاز</th><th>الحالة</th></tr></thead><tbody>
  <tr><td>R-1048</td><td>iPhone 13 Pro</td><td><span class="badge b-info">قيد الإصلاح</span></td></tr></tbody></table></div>
</x-modal>
@endpush
