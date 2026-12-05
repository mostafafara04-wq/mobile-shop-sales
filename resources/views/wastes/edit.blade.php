@extends('layouts.app')
@section('title', 'تعديل هالك')

@section('content')
    <x-page-head title="تعديل هالك" sub="قم بتعديل بيانات الهالك.">
        <a href="{{ route('wastes.index') }}" class="btn">← رجوع للهالك</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('wastes.update', $waste->id) }}">
            @csrf
            @if ($errors->any())
                <div class="alert alert-danger" style="margin-bottom:15px;">
                    <ul style="margin:0; padding-right:20px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @method('PUT')

            <div class="field">
                <label>المنتج</label>
                <select id="product_id" name="product_id" style="width:100%" required>
                    {{-- المنتج الحالي يظهر كـ option افتراضي --}}
                    <option value="{{ $waste->product_id }}" selected>
                        {{ $waste->product->name }}
                    </option>
                </select>
            </div>

            <div class="frow">
                <div class="field">
                    <label>الكمية</label>
                    <input type="number" name="quantity" min="1" value="{{ $waste->quantity }}" required>
                </div>
                <div class="field">
                    <label>التاريخ</label>
                    <input type="date" name="waste_date" value="{{ $waste->waste_date }}" required>
                </div>
            </div>

            <div class="field">
                <label>السبب (اختياري)</label>
                <input type="text" name="reason" value="{{ $waste->reason }}">
            </div>

            <div class="actions">
                <a href="{{ route('wastes.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث الهالك</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#product_id').select2({
                placeholder: 'اختر المنتج',
                ajax: {
                    url: '/api/products',
                    dataType: 'json',
                    processResults: function(data) {
                        return {
                            results: $.map(data, function(item) {
                                return {
                                    id: item.id,
                                    text: item.name
                                }
                            })
                        };
                    }
                }
            });
        });
    </script>
@endpush
