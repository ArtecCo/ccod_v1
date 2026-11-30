<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
@php($primaryColor = $primaryColor ?? '#64748b')
<style>
@font-face {
    font-family: 'Instrument Sans';
    font-style: normal;
    font-weight: 400;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-Regular.ttf') }}') format('truetype');
}
@font-face {
    font-family: 'Instrument Sans';
    font-style: normal;
    font-weight: 500;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-Medium.ttf') }}') format('truetype');
}
@font-face {
    font-family: 'Instrument Sans';
    font-style: normal;
    font-weight: 600;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-SemiBold.ttf') }}') format('truetype');
}
@font-face {
    font-family: 'Instrument Sans';
    font-style: normal;
    font-weight: 700;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-Bold.ttf') }}') format('truetype');
}
@font-face {
    font-family: 'Instrument Sans';
    font-style: italic;
    font-weight: 400;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-Italic.ttf') }}') format('truetype');
}
@font-face {
    font-family: 'Instrument Sans';
    font-style: italic;
    font-weight: 700;
    src: url('{{ public_path('fonts/instrument_sans/static/InstrumentSans-BoldItalic.ttf') }}') format('truetype');
}

@page { margin:25mm 20mm; }
body { font-family: 'Instrument Sans', sans-serif; color:#20252b; font-size:10pt; line-height:1.55; }
.cover { height:245mm; text-align:center; page-break-after:always; }
.cover-inner { padding-top:78mm; }
.logo { max-width:150px; max-height:48px; margin-bottom:24px; }
.brand { font-size:10pt; font-weight:bold; letter-spacing:2px; color:#526171; text-transform:uppercase; }
h1 { font-size:27pt; font-weight:normal; margin:15px 0; }
.rule { width:70px; border-top:2px solid {{ $primaryColor }}; margin:25px auto; }
.meta { color:#687582; line-height:2; }
h2 { font-size:17pt; font-weight:normal; margin:0 0 20px; border-left:3px solid {{ $primaryColor }}; padding-left:9px; }
table { width:100%; border-collapse:collapse; }
th { text-align:left; background:{{ $primaryColor }}; padding:10px 8px; color:#ffffff; font-size:8pt; }
td { padding:11px 8px; border-bottom:1px solid #e0e4e8; font-size:9pt; }
.footer { position:fixed; bottom:-14mm; left:0; right:0; border-top:1px solid #d8dde2; padding-top:5px; color:#77818a; font-size:7pt; }
.page-number:before { content: counter(page) " / " counter(pages); }
</style>
</head>
<body>
<div class="page-header"><table><tr>
    <td class="logo-cell">@if($logoPath)<img class="logo" src="{{ $logoPath }}" alt="{{ $brandName }}">@endif</td>
    <td class="brand-cell">Consolidated Cloud Ops Dashboard <span class="brand-accent">(CCOD)</span></td>
</tr></table></div>
<div class="footer">System generated report <span class="right">Page <span class="page-number"></span></span></div>
<div class="cover"><div class="cover-inner">
    <div class="cover-kicker">Consolidated report</div><div class="cover-rule"></div>
    <h1>Consolidated report</h1>
    <div class="meta">{{ $report->scope_name }}<br>{{ $report->period_start->format('d M Y') }} – {{ $report->period_end->format('d M Y') }}<br>Generated {{ $generatedAt->format('d M Y H:i') }}</div>
</div></div>
<div class="page-break"></div><h2>Report index</h2>
<table><thead><tr><th>Report section</th><th>Starting page</th><th>Pages</th></tr></thead><tbody>
@foreach($index as $item)
<tr><td>{{ $item['title'] }}</td><td>{{ $item['page'] }}</td><td>{{ $item['pages'] }}</td></tr>
@endforeach
</tbody></table>
</body>
</html>
