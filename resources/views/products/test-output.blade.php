@extends('layouts.app')

@section('title', 'نتيجة الطباعة التجريبية')

@section('content')
    <div class="container">
        <h3 class="mb-4">أوامر الطباعة التجريبية</h3>
        <pre>{{ $output }}</pre>
    </div>
@endsection
