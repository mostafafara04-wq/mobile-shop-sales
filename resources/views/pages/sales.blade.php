@extends('layouts.app')
@section('title', 'المبيعات')
@section('content')
<x-page-head title="نقطة البيع" sub="ابحث عن منتج، أضفه للسلة، ثم استلم الدفع."/>
<div class="grid gpos">
  <div class="card">
    <input data-filter-items="#pgrid" placeholder="ابحث باسم المنتج أو الكود…" style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:9px;padding:9px 12px">
    <div class="pgrid" id="pgrid">
      @foreach ([['شاحن سريع 25 وات','ACC-101',24,350],['كابل Type-C 1m','ACC-102',5,120],['زجاج حماية آيفون 13','ACC-103',3,90],['سماعات لاسلكية برو','ACC-104',12,780],['جراب Samsung S22','ACC-105',18,150],['باور بانك 10000 مللي أمبير','ACC-106',2,640]] as [$n,$sku,$st,$pr])
      <button type="button" class="prod"><span>{{ $n }}</span><small>{{ $sku }} · {{ $st }} في المخزون</small><b>{{ $pr }} ج.م</b></button>
      @endforeach
    </div>
  </div>
  <div class="card"><h3>السلة الحالية</h3>
    <div class="cart-row"><span>شاحن سريع 25 وات<small style="display:block;color:var(--mute)">350 ج.م</small></span><span class="qty"><button>−</button>1<button>+</button></span></div>
    <div class="cart-row"><span>جراب Samsung S22<small style="display:block;color:var(--mute)">150 ج.م</small></span><span class="qty"><button>−</button>2<button>+</button></span></div>
    <div class="total"><span>الإجمالي</span><span>650 ج.م</span></div>
    <div class="pay">
      @foreach (['نقدي','بطاقة','محفظة إلكترونية'] as $i => $m)
      <label class="chip {{ $i ? '' : 'on' }}" data-pay><input type="radio" name="pay" value="{{ $m }}" hidden {{ $i ? '' : 'checked' }}>{{ $m }}</label>
      @endforeach
    </div>
    <button class="btn pri" style="width:100%" data-toast="تمت عملية البيع — 650 ج.م">إتمام البيع</button>
  </div>
</div>
@endsection
