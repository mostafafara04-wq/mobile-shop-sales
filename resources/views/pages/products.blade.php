@extends('layouts.app')
@section('title', 'المنتجات')
@section('content')
<x-page-head title="المنتجات" sub="الإكسسوارات وقطع الغيار التي تبيعها.">
  <button class="btn pri" data-open="m-product">+ إضافة منتج</button>
</x-page-head>
<div class="chips" data-chips="#products-table">
  @foreach (['الكل','الشواحن','الكابلات','واقيات الشاشة','الصوتيات','الجرابات','قطع الغيار'] as $i => $c)<button class="chip {{ $i ? '' : 'on' }}">{{ $c }}</button>@endforeach
</div>
<div class="card"><div class="tw"><table id="products-table">
  <thead><tr><th>الكود</th><th>الاسم</th><th>الفئة</th><th>السعر</th><th>المخزون</th></tr></thead><tbody>
  <tr data-status="الشواحن"><td>ACC-101</td><td><b>شاحن سريع 25 وات</b></td><td>الشواحن</td><td>350 ج.م</td><td>24</td></tr>
  <tr data-status="الكابلات"><td>ACC-102</td><td><b>كابل Type-C 1m</b></td><td>الكابلات</td><td>120 ج.م</td><td><span class="badge b-bad">5</span></td></tr>
  <tr data-status="واقيات الشاشة"><td>ACC-103</td><td><b>زجاج حماية آيفون 13</b></td><td>واقيات الشاشة</td><td>90 ج.م</td><td><span class="badge b-bad">3</span></td></tr>
  <tr data-status="الصوتيات"><td>ACC-104</td><td><b>سماعات لاسلكية برو</b></td><td>الصوتيات</td><td>780 ج.م</td><td>12</td></tr>
  <tr data-status="قطع الغيار"><td>SP-201</td><td><b>بطارية آيفون 11</b></td><td>قطع الغيار</td><td>550 ج.م</td><td>9</td></tr>
  </tbody></table></div></div>
@endsection
@push('modals')
<x-modal id="m-product" title="إضافة منتج">
  <form method="POST" action="#">@csrf
    <div class="field"><label>اسم المنتج</label><input name="name" required></div>
    <div class="frow"><div class="field"><label>الفئة</label><select name="category"><option>الشواحن</option><option>الكابلات</option><option>الجرابات</option><option>قطع الغيار</option></select></div><div class="field"><label>سعر البيع</label><input name="price" type="number" min="0"></div></div>
    <div class="field"><label>الكمية الافتتاحية</label><input name="stock" type="number" min="0"></div>
    <div class="actions"><button type="button" class="btn" data-close>إلغاء</button><button class="btn pri">حفظ المنتج</button></div>
  </form>
</x-modal>
@endpush
