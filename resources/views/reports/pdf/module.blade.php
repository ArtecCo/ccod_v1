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
<div class="cover">
    <div class="cover-inner">
        <div class="cover-kicker">Report</div>
        <div class="cover-rule"></div>
        <h1>{{ $label }}</h1>
        <div class="cover-meta">
            {{ $report->scope_name }}<br>
            {{ $report->period_start->format('d M Y') }} – {{ $report->period_end->format('d M Y') }}<br>
            Generated {{ $generatedAt->format('d M Y H:i') }}
        </div>
    </div>
</div>
<div class="page-break"></div>
<h2>{{ $label }}</h2>
<p class="muted">{{ $report->scope_name }} · {{ $report->period_start->format('d M Y') }} – {{ $report->period_end->format('d M Y') }}</p>

@if($type === 'overview')
    <h3>Scope summary</h3>
    <table><tbody>
        @foreach($payload['summary'] as $key => $value)
            <tr><th>{{ ucfirst($key) }}</th><td>{{ number_format($value) }}</td></tr>
        @endforeach
    </tbody></table>
    <h3>Subscriptions in scope</h3>
    @if($payload['subscriptions']->isEmpty())<div class="empty">No subscription records are available for this scope.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Subscription ID</th><th>State</th><th>Health</th><th>Security score</th></tr></thead><tbody>
    @foreach($payload['subscriptions'] as $row)
        <tr><td>{{ $row->display_name }}</td><td class="small">{{ $row->subscription_id }}</td><td>{{ $row->state ?: '—' }}</td><td>{{ $row->health_status ?: '—' }}</td><td>{{ $row->security_score ?? '—' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
@elseif($type === 'costs')
    @php
        $costRows = $payload['costs']->where('granularity', 'monthly');
        $currencies = $costRows->pluck('currency')->filter()->unique();
        $currency = $currencies->count() === 1 ? $currencies->first() : null;
        $periodTotal = $currency ? $costRows->sum(fn ($r) => (float) $r->amount) : null;
        $budgetCurrencies = $payload['budgets']->pluck('currency')->filter()->unique();
        $budgetCurrency = $budgetCurrencies->count() === 1 ? $budgetCurrencies->first() : null;
        $budgetTotal = $budgetCurrency ? $payload['budgets']->sum(fn ($r) => (float) $r->amount) : null;
        $forecastCurrencies = $payload['current_forecasts']->pluck('currency')->filter()->unique();
        $forecastCurrency = $forecastCurrencies->count() === 1 ? $forecastCurrencies->first() : null;
        $actual = $currency && $currency === $forecastCurrency ? $periodTotal : null;
        $forecastTotal = $actual !== null ? $actual + $payload['current_forecasts']->sum(fn ($r) => (float) $r->forecast_amount) : null;
        $history = $payload['history'];
        $values = $history->pluck('actual_cost')->map(fn ($v) => $v === null ? null : (float) $v)->all();
        $valid = array_values(array_filter($values, fn ($v) => $v !== null));
        $min = count($valid) ? min($valid) : 0; $max = count($valid) ? max($valid) : 0; $range = max(1, $max - $min);
        $points = []; $n = count($values);
        foreach ($values as $i => $value) if ($value !== null) $points[] = round($n > 1 ? 24 + $i * 552 / ($n - 1) : 300, 1).','.round(132 - (($value - $min) / $range * 104), 1);
        $types = $payload['resource_type_breakdown'];
        $resourceTotal = (float) $types->sum(fn ($r) => (float) $r->total_cost);
        $palette = [$primaryColor, '#64748b', '#0f766e', '#b7791f', '#7c3aed', '#475569', '#0e7490'];
        $offset = 0; $slices = [];
        foreach ($types as $i => $row) if ($resourceTotal > 0 && (float) $row->total_cost > 0) { $share = (float) $row->total_cost / $resourceTotal * 100; $slices[] = ['share'=>$share,'offset'=>$offset,'color'=>$palette[$i % count($palette)]]; $offset += $share; }
        $fmt = fn ($v,$c) => $v === null || $c === null ? '—' : $c.' '.number_format((float)$v,2);
    @endphp

    <h3>Accumulated cost · selected reporting period</h3>
    <div class="summary-grid">
      <div class="summary-card"><div class="summary-label">Accumulated cost</div><div class="summary-value">{{ $fmt($periodTotal,$currency) }}</div></div>
      <div class="summary-card"><div class="summary-label">Active budget</div><div class="summary-value">{{ $fmt($budgetTotal,$budgetCurrency) }}</div></div>
      <div class="summary-card"><div class="summary-label">Current-month forecast</div><div class="summary-value">{{ $fmt($forecastTotal,$currency) }}</div></div>
    </div>

    <h3>12-month actual cost history</h3>
    @if(count($valid))
    @php
        // Dompdf does not reliably paint inline SVG in every Windows/IIS
        // deployment. Render the history as a native HTML/CSS chart instead.
        $chartBars = [];
        foreach ($history as $row) {
            $value = $row->actual_cost === null ? null : (float) $row->actual_cost;
            $height = $value === null ? 0 : max(2, (int) round((($value - $min) / $range) * 34 + 4));
            $chartBars[] = ['label' => $row->period_start->format('M y'), 'value' => $value, 'height' => $height];
        }
        $maxLabel = count($valid) ? number_format((float) max($valid), 2) : '0.00';
        $minLabel = count($valid) ? number_format((float) min($valid), 2) : '0.00';
    @endphp
    <div class="chart-panel" style="border:1px solid #dce3ea;padding:3mm;margin:2mm 0 4mm;">
      <table style="width:100%;border-collapse:collapse;table-layout:fixed;margin:0;">
        <tbody>
          <tr>
            <td style="width:13%;border:0;border-bottom:1px solid #94a3b8;padding:0 2mm 0 0;vertical-align:top;color:#64748b;font-size:6pt;">{{ $maxLabel }}</td>
            <td style="border:0;border-bottom:1px solid #e5eaf0;padding:0;vertical-align:bottom;height:38mm;">
              <table style="width:100%;height:38mm;border-collapse:collapse;table-layout:fixed;margin:0;">
                <tbody><tr>
                @foreach($chartBars as $bar)
                  <td style="border:0;border-bottom:1px solid #94a3b8;padding:0 1px;vertical-align:bottom;text-align:center;">
                    @if($bar['value'] !== null)
                      <div style="height:{{ $bar['height'] }}mm;background:{{ $primaryColor }};border:0.3pt solid {{ $primaryColor }};"></div>
                    @endif
                  </td>
                @endforeach
                </tr></tbody>
              </table>
            </td>
          </tr>
          <tr>
            <td style="border:0;padding:1mm 2mm 0 0;color:#64748b;font-size:6pt;">{{ $minLabel }}</td>
            <td style="border:0;padding:1mm 0 0;">
              <table style="width:100%;border-collapse:collapse;table-layout:fixed;margin:0;"><tbody><tr>
                @foreach($chartBars as $bar)
                  <td style="border:0;padding:0;text-align:center;color:#64748b;font-size:5.5pt;">{{ $bar['label'] }}</td>
                @endforeach
              </tr></tbody></table>
            </td>
          </tr>
        </tbody>
      </table>
      <div class="muted small" style="margin-top:2mm;">Monthly actual cost · {{ $currency ?: 'currency not specified' }}. Bars show recorded monthly values.</div>
    </div>
    @else<div class="empty">No 12-month cost history is available.</div>@endif

    <h3>Active budgets</h3>
    @if($payload['budgets']->isEmpty())<div class="empty">No active budget records are available.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Budget</th><th>Amount</th><th>Current spend</th><th>Forecast spend</th><th>Currency</th></tr></thead><tbody>
    @foreach($payload['budgets'] as $row)<tr><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->budget_name }}</td><td>{{ number_format((float)$row->amount,2) }}</td><td>{{ $row->current_spend ?? '—' }}</td><td>{{ $row->forecast_spend ?? '—' }}</td><td>{{ $row->currency ?: '—' }}</td></tr>@endforeach
    </tbody></table>
    @endif

    <h3>Current-month forecast</h3>
    <div class="summary-grid">
      <div class="summary-card"><div class="summary-label">Current actual (monthly cost record)</div><div class="summary-value">{{ $fmt($actual,$currency) }}</div></div>
      <div class="summary-card"><div class="summary-label">Actual + remaining forecast</div><div class="summary-value">{{ $fmt($forecastTotal,$currency) }}</div></div>
      <div class="summary-card"><div class="summary-label">Forecast records</div><div class="summary-value">{{ $payload['current_forecasts']->count() }}</div></div>
    </div>
    <p class="muted small">Forecast is shown only when the stored actual and forecast currencies match.</p>

    <h3>Cost distribution by resource type</h3>
    @if($types->isEmpty() || $resourceTotal<=0)<div class="empty">No resource type cost data is available.</div>
    @else
    <div class="chart-panel distribution">
      <div class="pie-chart"><svg width="145" height="145" viewBox="0 0 150 150" xmlns="http://www.w3.org/2000/svg">
        <circle cx="75" cy="75" r="52" fill="none" stroke="#e5e7eb" stroke-width="22"/>
        @foreach($slices as $slice)<circle cx="75" cy="75" r="52" fill="none" stroke="{{ $slice['color'] }}" stroke-width="22" pathLength="100" stroke-dasharray="{{ $slice['share'] }} {{ 100-$slice['share'] }}" stroke-dashoffset="{{ -$slice['offset'] }}" transform="rotate(-90 75 75)"/>@endforeach
        <text x="75" y="72" text-anchor="middle" font-size="10" fill="#64748b">Total EUR</text><text x="75" y="87" text-anchor="middle" font-size="11" font-weight="bold">{{ number_format($resourceTotal,0) }}</text>
      </svg></div>
      <div class="distribution-table"><table><thead><tr><th>Resource type</th><th>Cost (EUR)</th><th>Share</th></tr></thead><tbody>
      @foreach($types as $row)<tr><td>{{ $row->resource_type }}</td><td>{{ number_format((float)$row->total_cost,2) }}</td><td>{{ number_format((float)$row->total_cost/$resourceTotal*100,1) }}%</td></tr>@endforeach
      </tbody></table></div>
    </div>
    @endif

    <h3>Top 10 cost-consuming resources</h3>
    @if($payload['top_resources']->isEmpty())<div class="empty">No resource cost records are available.</div>
    @else
    <table class="top-resources-table"><colgroup><col style="width:5%"><col style="width:31%"><col style="width:25%"><col style="width:21%"><col style="width:18%"></colgroup><thead><tr><th>#</th><th>Resource</th><th>Type</th><th>Subscription</th><th>Monthly cost (EUR)</th></tr></thead><tbody>
    @foreach($payload['top_resources'] as $i=>$row)<tr><td>{{ $i+1 }}</td><td>{{ $row->name ?: $row->resource_id }}</td><td>{{ $row->resource_type ?: 'Unknown' }}</td><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ number_format((float)$row->cost_eur,2) }}</td></tr>@endforeach
    </tbody></table>
    @endif

    <h3>Monthly cost records</h3>
    @if($costRows->isEmpty())<div class="empty">No monthly cost records overlap the selected reporting period.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Period</th><th>Amount</th><th>Currency</th></tr></thead><tbody>
    @foreach($costRows as $row)<tr><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->period_start?->format('d M Y') }} – {{ $row->period_end?->format('d M Y') }}</td><td>{{ number_format((float)$row->amount,2) }}</td><td>{{ $row->currency ?: '—' }}</td></tr>@endforeach
    </tbody></table>
    @endif
    <h3>Forecast snapshots</h3>
    @if($payload['forecasts']->isEmpty())<div class="empty">No forecast snapshots were captured during the selected period.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Forecast period</th><th>Amount</th><th>Currency</th><th>Captured</th></tr></thead><tbody>
    @foreach($payload['forecasts'] as $row)<tr><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->forecast_period?->format('M Y') }}</td><td>{{ number_format((float)$row->forecast_amount,2) }}</td><td>{{ $row->currency ?: '—' }}</td><td>{{ $row->captured_at?->format('d M Y H:i') }}</td></tr>@endforeach
    </tbody></table>
    @endif
@elseif($type === 'security')
    <h3>Security score snapshots</h3>
    @if($payload['scores']->isEmpty())<div class="empty">No security score snapshots are available for the selected period.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Initiative</th><th>Score</th><th>Maximum</th><th>Percentage</th><th>Captured</th></tr></thead><tbody>
    @foreach($payload['scores'] as $row)
        <tr><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->initiative_name ?: '—' }}</td><td>{{ $row->current_score }}</td><td>{{ $row->max_score }}</td><td>{{ number_format((float)$row->percentage_score, 2) }}%</td><td>{{ $row->captured_at?->format('d M Y H:i') }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
    <h3>Security recommendations</h3>
    @if($payload['assessments']->isEmpty())<div class="empty">No security assessment records are available.</div>
    @else
    <table><thead><tr><th>Subscription</th><th>Recommendation</th><th>Severity</th><th>State</th><th>Resource</th></tr></thead><tbody>
    @foreach($payload['assessments'] as $row)
        <tr><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->recommendation_name ?: $row->recommendation_id ?: '—' }}<div class="muted small">{{ $row->description }}</div></td><td>{{ $row->severity ?: '—' }}</td><td>{{ $row->state ?: '—' }}</td><td class="small">{{ $row->resource_id ?: '—' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
@elseif($type === 'alerts')
    @if($payload['rows']->isEmpty())<div class="empty">No Azure alerts were recorded during the selected period.</div>
    @else
    <table><thead><tr><th>Alert</th><th>Severity</th><th>Subscription</th><th>Resource</th><th>Fired</th><th>Status</th></tr></thead><tbody>
    @foreach($payload['rows'] as $row)
        <tr><td>{{ $row->name }}</td><td>{{ $row->severity }}</td><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->affected_resource ?: '—' }}</td><td>{{ $row->fire_time?->format('d M Y H:i') }}</td><td>{{ $row->user_response ?: $row->suppression_status ?: '—' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
@elseif($type === 'web_urls')
    @if($payload['rows']->isEmpty())<div class="empty">No active website URL records are available for this scope.</div>
    @else
    <table class="url-report-table"><colgroup><col style="width:24%"><col style="width:18%"><col style="width:7%"><col style="width:7%"><col style="width:7%"><col style="width:13%"><col style="width:8%"><col style="width:16%"></colgroup><thead><tr><th>URL</th><th>Subscription</th><th>HTTP</th><th>Live</th><th>SSL</th><th>SSL expiry</th><th>Days left</th><th>Last checked</th></tr></thead><tbody>
    @foreach($payload['rows'] as $row)
        <tr><td>{{ $row->url }}</td><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->http_status ?? '—' }}</td><td>{{ is_null($row->is_live) ? 'Unknown' : ($row->is_live ? 'Yes' : 'No') }}</td><td>{{ is_null($row->ssl_status) ? 'Unknown' : ($row->ssl_status ? 'Valid' : 'Invalid') }}</td><td>{{ $row->ssl_expires_at?->format('d M Y') ?? '—' }}</td><td>{{ $row->ssl_days_remaining ?? '—' }}</td><td>{{ $row->last_checked_at?->format('d M Y H:i') ?? '—' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
@elseif($type === 'resources')
    @if($payload['rows']->isEmpty())<div class="empty">No billing resource records are available for this scope.</div>
    @else
    <table class="resource-report-table"><colgroup><col style="width:25%"><col style="width:18%"><col style="width:22%"><col style="width:12%"><col style="width:13%"><col style="width:10%"></colgroup><thead><tr><th>Resource</th><th>Type</th><th>Subscription</th><th>Region</th><th>SKU</th><th>Cost (EUR)</th></tr></thead><tbody>
    @foreach($payload['rows'] as $row)
        <tr><td>{{ $row->name ?: $row->resource_id }}</td><td>{{ $row->resource_type ?: '—' }}</td><td>{{ $row->subscription?->display_name ?? $row->subscription_id }}</td><td>{{ $row->region ?: '—' }}</td><td>{{ $row->sku ?: '—' }}</td><td>{{ $row->cost_eur ?? '—' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
@endif
</body>
</html>
