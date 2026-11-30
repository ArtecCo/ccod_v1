<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
@php
    $primaryColor = $primaryColor ?? '#64748b';
    $fontUri = static function (string $file): string {
        $path = str_replace(DIRECTORY_SEPARATOR, '/', public_path('fonts/instrument_sans/static/'.$file));
        return 'file://'.(str_starts_with($path, '/') ? '' : '/').$path;
    };
@endphp
<style>@page { size:A4 portrait; margin:25mm 18mm 22mm 18mm; }
@font-face { font-family:'Instrument Sans'; font-style:normal; font-weight:400; src:url('{{ $fontUri('InstrumentSans-Regular.ttf') }}') format('truetype'); }
@font-face { font-family:'Instrument Sans'; font-style:normal; font-weight:500; src:url('{{ $fontUri('InstrumentSans-Medium.ttf') }}') format('truetype'); }
@font-face { font-family:'Instrument Sans'; font-style:normal; font-weight:600; src:url('{{ $fontUri('InstrumentSans-SemiBold.ttf') }}') format('truetype'); }
@font-face { font-family:'Instrument Sans'; font-style:normal; font-weight:700; src:url('{{ $fontUri('InstrumentSans-Bold.ttf') }}') format('truetype'); }
@font-face { font-family:'Instrument Sans'; font-style:italic; font-weight:400; src:url('{{ $fontUri('InstrumentSans-Italic.ttf') }}') format('truetype'); }
@font-face { font-family:'Instrument Sans'; font-style:italic; font-weight:700; src:url('{{ $fontUri('InstrumentSans-BoldItalic.ttf') }}') format('truetype'); }

html, body { margin:0; padding:0; width:100%; max-width:100%; }
body { font-family:'Instrument Sans', sans-serif; color:#20252b; font-size:8.5pt; line-height:1.42; }
.page-header { position:fixed; top:-19mm; left:0; right:0; height:15mm; border-bottom:1px solid #d9e0e7; }
.page-header table { width:100%; border-collapse:collapse; margin:0; table-layout:fixed; }
.page-header td { border:0; padding:0 0 3mm; vertical-align:middle; }
.page-header .logo-cell { width:38%; text-align:left; }
.page-header .brand-cell { width:62%; text-align:right; color:#243244; font-size:9pt; font-weight:700; letter-spacing:.2pt; }
.page-header .logo { max-width:82px; max-height:13mm; }
 .page-header .brand-cell { font-family:'Instrument Sans','DejaVu Sans',Arial,sans-serif; }
.page-header .brand-accent { color:{{ $primaryColor }}; }
.footer { position:fixed; bottom:-15mm; left:0; right:0; border-top:1px solid #d9e0e7; padding-top:2.5mm; color:#64748b; font-size:7pt; }
.footer .right { float:right; }
.page-number:before { content:counter(page) " / " counter(pages); }
.cover { height:238mm; width:100%; display:table; table-layout:fixed; page-break-after:always; }
.cover-inner { display:table-cell; vertical-align:middle; text-align:center; }
.cover-rule { width:64px; border-top:3px solid {{ $primaryColor }}; margin:8mm auto; }
.cover-kicker { color:{{ $primaryColor }}; font-size:8pt; font-weight:700; letter-spacing:1.5pt; text-transform:uppercase; }
h1 { font-size:25pt; line-height:1.18; font-weight:600; margin:0 0 5mm; color:#17212b; }
.cover-meta { color:#64748b; font-size:10pt; line-height:1.8; }
h2 { font-size:15pt; line-height:1.25; font-weight:600; margin:0 0 3mm; color:#17212b; border-left:3px solid {{ $primaryColor }}; padding:1mm 0 1mm 3mm; }
h3 { font-size:10pt; font-weight:600; margin:6mm 0 2.5mm; color:#263548; border-bottom:1px solid {{ $primaryColor }}; padding-bottom:1.5mm; page-break-after:avoid; }
p { margin:2mm 0 3mm; }
table { width:100%; max-width:100%; border-collapse:collapse; table-layout:fixed; margin:3mm 0 4mm; }
thead { display:table-header-group; }
tr { page-break-inside:avoid; }
th, td { max-width:100%; }
th { text-align:left; background:{{ $primaryColor }}; color:#fff; font-size:7pt; font-weight:600; padding:2mm 1.6mm; border:0.4pt solid {{ $primaryColor }}; vertical-align:middle; overflow-wrap:anywhere; }
td { padding:1.8mm 1.6mm; border-bottom:0.5pt solid #e1e7ed; vertical-align:top; font-size:7.2pt; word-wrap:break-word; overflow-wrap:anywhere; }
tbody tr:nth-child(even) td { background:#f7f9fb; }
.muted { color:#64748b; }
.empty { padding:4mm; border:1px solid #dce3ea; color:#64748b; background:#f8fafc; }
.small { font-size:6.5pt; }
.summary-grid { width:100%; display:table; table-layout:fixed; border-spacing:1.5mm 0; margin:3mm 0 5mm; }
.summary-card { display:table-cell; width:33.33%; padding:3mm; border:1px solid #dce3ea; border-top:2.5pt solid {{ $primaryColor }}; background:#f8fafc; vertical-align:top; }
.summary-label { color:#64748b; font-size:6.8pt; margin-bottom:1.5mm; }
.summary-value { color:#17212b; font-size:12pt; font-weight:700; overflow-wrap:anywhere; }
.chart-panel { border:1px solid #dce3ea; padding:3mm; margin:2mm 0 4mm; background:#fff; }
.cost-history-svg { display:block; width:100%; height:43mm; }
.chart-months { width:100%; table-layout:fixed; margin:0; }
.chart-months td { border:0; background:transparent!important; padding:1mm 0 0; text-align:center; font-size:5.8pt; color:#64748b; white-space:nowrap; }
.top-resources-table { table-layout:fixed; }
.top-resources-table th { font-size:6.4pt; padding:1.5mm 1mm; }
.top-resources-table td { font-size:6.5pt; padding:1.5mm 1mm; }
.distribution { display:block; width:100%; }
.pie-chart { display:block; width:100%; text-align:center; margin:0 auto 3mm; }
.distribution-table { display:block; width:100%; }
.distribution-table table { margin-top:0; }
.url-report-table { table-layout:fixed; }
.url-report-table th, .url-report-table td { font-size:6.2pt; padding:1.2mm .8mm; }
.resource-report-table { table-layout:fixed; }
.resource-report-table th, .resource-report-table td { font-size:6.6pt; padding:1.5mm 1mm; }
</style>
</head>
<body>
<div class="page-header"><table><tr>
    <td class="logo-cell">
        @if($logoPath)<img class="logo" src="{{ $logoPath }}" alt="{{ $brandName }}">
        @else<span class="logo-fallback"><span class="logo-mark">C</span><span class="logo-word">CCOD</span></span>@endif
    </td>
    <td class="brand-cell">{{ $reportBrandTitle }}</td>
</tr></table></div>
<div class="footer">System generated report <span class="right">Page <span class="page-number"></span></span></div>
<div class="cover"><div class="cover-inner">
    <div class="cover-kicker">Consolidated report</div><div class="cover-rule"></div>
    <h1>Consolidated report</h1>
    <div class="meta">{{ $report->scope_name }}<br>{{ $report->period_start->format('d M Y') }} – {{ $report->period_end->format('d M Y') }}<br>Generated {{ $generatedAt->format('d M Y H:i') }}</div>
</div></div>
<h2>Report index</h2>
<table><thead><tr><th>Report section</th><th>Starting page</th><th>Pages</th></tr></thead><tbody>
@foreach($index as $item)
<tr><td>{{ $item['title'] }}</td><td>{{ $item['page'] }}</td><td>{{ $item['pages'] }}</td></tr>
@endforeach
</tbody></table>
</body>
</html>
