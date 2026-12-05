@props(['id', 'title'])
<div class="modal-bg" id="{{ $id }}">
  <div class="modal" role="dialog">
    <div class="modal-head"><h3>{{ $title }}</h3><button type="button" class="icon-btn" data-close>✕</button></div>
    <div class="modal-body">{{ $slot }}</div>
  </div>
</div>
