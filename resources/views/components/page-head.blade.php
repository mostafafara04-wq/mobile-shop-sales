@props(['title', 'sub' => ''])
<div class="page-head">
  <div><h1>{{ $title }}</h1><p>{{ $sub }}</p></div>
  {{ $slot }}
</div>
