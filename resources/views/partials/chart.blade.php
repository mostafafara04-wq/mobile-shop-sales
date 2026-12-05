@php $vals = [18,24,21,32,28,41,36]; $days = ['الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت','الأحد']; @endphp
<svg class="chart" viewBox="0 0 560 220" preserveAspectRatio="none">
  @foreach ([0,1,2,3] as $i)<line x1="30" x2="560" y1="{{ 20 + $i*45 }}" y2="{{ 20 + $i*45 }}"/>@endforeach
  @foreach ($vals as $i => $v)
    @php $h = $v/45*155; @endphp
    <rect class="bar" x="{{ 50 + $i*74 }}" y="{{ 175 - $h }}" width="40" height="{{ $h }}" rx="6"><title>{{ $v }} ألف ج.م</title></rect>
    <text x="{{ 70 + $i*74 }}" y="200" text-anchor="middle">{{ $days[$i] }}</text>
    <text x="{{ 70 + $i*74 }}" y="{{ 168 - $h }}" text-anchor="middle">{{ $v }} ألف</text>
  @endforeach
</svg>
