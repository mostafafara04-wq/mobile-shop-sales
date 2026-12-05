<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'لوحة التحكم') – فيكس بوينت</title>

    {{-- Local Fonts & Icons --}}
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/cairo.css') }}">

    {{-- Main CSS --}}
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">

    {{-- Select2 --}}
    <link rel="stylesheet" href="{{ asset('assets/css/select2.min.css') }}">
    <script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>

    {{-- jQuery --}}
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>

    {{-- Select2 JS --}}
    <script src="{{ asset('assets/js/select2.min.js') }}"></script>


</head>

<body>
    <div class="app">
        @include('partials.sidebar')
        <div class="scrim" id="scrim"></div>
        <div class="main">
            @include('partials.topbar')
            <main class="view">@yield('content')</main>

        </div>
    </div>

    @auth
        @include('partials.screen-lock')
    @endauth

    @stack('modals')
    <div class="toasts" id="toasts">
        @if (session('success'))
            <div class="toast toast-success">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
                <button class="close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif

        @if (session('error'))
            <div class="toast toast-error">
                <i class="bi bi-x-circle-fill"></i>
                <span>{{ session('error') }}</span>
                <button class="close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif

        @if (session('warning'))
            <div class="toast toast-warning">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ session('warning') }}</span>
                <button class="close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif

        @if (session('info'))
            <div class="toast toast-info">
                <i class="bi bi-info-circle-fill"></i>
                <span>{{ session('info') }}</span>
                <button class="close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif
    </div>

    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // فتح المودال
            document.querySelectorAll('[data-open]').forEach(btn => {
                btn.addEventListener('click', function() {
                    let modalId = this.getAttribute('data-open');
                    let modalBg = document.getElementById(modalId);
                    if (modalBg) modalBg.classList.add('open');
                });
            });

            // غلق المودال
            document.querySelectorAll('[data-close]').forEach(btn => {
                btn.addEventListener('click', function() {
                    let modalBg = this.closest('.modal-bg');
                    modalBg.classList.remove('open');
                    document.activeElement.blur(); // يشيل الفوكس
                });
            });

            // غلق عند الضغط خارج المودال
            document.querySelectorAll('.modal-bg').forEach(modalBg => {
                modalBg.addEventListener('click', function(e) {
                    if (e.target === modalBg) {
                        modalBg.classList.remove('open');
                        document.activeElement.blur();
                    }
                });
            });
        });
    </script>



    @stack('styles')
    <style>
        /* Pagination Styling */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            direction: ltr;
            margin-top: 20px;
        }

        .pagination .page-link {
            display: flex;
            justify-content: center;
            align-items: center;
            min-width: 38px;
            height: 38px;
            padding: 0 10px;
            border-radius: 8px !important;
            border: 1px solid #dee2e6;
            color: #333;
            background-color: #fff;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .pagination .page-link:hover {
            background-color: #f0f0f0;
            border-color: #adb5bd;
        }

        .pagination .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }

        .pagination .page-item.disabled .page-link {
            color: #adb5bd;
            background-color: #f8f9fa;
            pointer-events: none;
        }

        .pagination svg {
            width: 16px;
            height: 16px;
        }
    </style>

    @include('partials.global-loader')

</body>

</html>
