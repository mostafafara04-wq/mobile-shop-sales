<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4; margin: 16mm 12mm 18mm; }
        * { box-sizing: border-box; }
        body { direction: rtl; color: #17212b; font-family: Tahoma, Arial, sans-serif; font-size: 12px; }
        header { border-bottom: 2px solid #17365d; margin-bottom: 18px; padding-bottom: 10px; }
        h1 { color: #17365d; font-size: 22px; margin: 0 0 6px; }
        .period { color: #555; margin: 0; }
        .toolbar { margin-bottom: 14px; }
        button { background: #17365d; border: 0; border-radius: 4px; color: #fff; cursor: pointer; padding: 9px 18px; }
        table { border-collapse: collapse; direction: rtl; margin-top: 12px; width: 100%; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #aab6c2; padding: 7px 8px; text-align: right; }
        th { background: #e8eff6; color: #17365d; }
        .amount { direction: ltr; text-align: left; white-space: nowrap; }
        tfoot th, tfoot td { background: #f1f4f7; font-weight: bold; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">حفظ أو طباعة PDF</button></div>
    <header>
        <h1>{{ $title }}</h1>
        <p class="period">{{ $period }}</p>
    </header>
    <table>
        <thead><tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($row as $index => $value)
                    <td @if ($index === count($row) - 1 && is_numeric($value)) class="amount" dir="ltr" @endif>
                        @if ($index === count($row) - 1 && is_numeric($value)){{ number_format((float) $value, 2, '.', ',') }}@else{{ $value }}@endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) }}">لا توجد بيانات</td></tr>
        @endforelse
        </tbody>
        @if ($total !== null)
            <tfoot><tr><th colspan="{{ count($headers) - 1 }}">الإجمالي</th><td class="amount" dir="ltr">{{ number_format((float) $total, 2, '.', ',') }} ج.م</td></tr></tfoot>
        @endif
    </table>
@if ($autoPrint)
<script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
