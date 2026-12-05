<header class="topbar">
  <button class="icon-btn menu-btn" id="menuBtn" aria-label="القائمة">☰</button>
{{--   <div class="search"><span>⌕</span><input id="search" placeholder="ابحث عن عميل أو صيانة أو منتج…" autocomplete="off"></div>
 --}}  <div class="top-actions">

    <button class="icon-btn" id="themeBtn" aria-label="تبديل الوضع">☀</button>
    <div class="dd">
<button class="profile" data-dd>
    <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
    <span class="pname">
        {{ auth()->user()->name }}
        <small>{{ auth()->user()->role }}</small>
    </span>
</button>      <div class="dd-menu">
{{--         <a href="{{ route('settings') }}">الإعدادات</a>
        <a href="{{ route('employees') }}">الموظفون</a> --}}
        <a href="#">تسجيل الخروج</a>
      </div>
    </div>
  </div>
</header>
