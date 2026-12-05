<div class="actions mb-3 no-print">
    <a class="btn" target="_blank" rel="noopener" href="{{ route('reports.export', ['report' => $reportKey, 'format' => 'pdf'] + request()->query()) }}">📄 PDF</a>
    <a class="btn" href="{{ route('reports.export', ['report' => $reportKey, 'format' => 'xlsx'] + request()->query()) }}">📊 Excel</a>
    <a class="btn" target="_blank" rel="noopener" href="{{ route('reports.export', ['report' => $reportKey, 'format' => 'pdf', 'print' => 1] + request()->query()) }}">🖨️ طباعة التقرير</a>
</div>
