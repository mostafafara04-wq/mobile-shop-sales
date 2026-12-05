@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="card shadow border-0">
        <div class="card-body text-center py-5">
            <h2 class="mb-3">
                أهلاً {{ Auth::user()->name }}
            </h2>

            <p class="text-muted">
                مرحباً بك في النجار جروب
            </p>
        </div>
    </div>
</div>
@endsection
