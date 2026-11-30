<?php

namespace App\Services;

use App\Models\AzureAlert;
use App\Models\AzureBudget;
use App\Models\AzureCostForecast;
use App\Models\AzureCostForecastSnapshot;
use App\Models\AzureSecurityAssessment;
use App\Models\AzureSecurityScore;
use App\Models\AzureSubscription;
use App\Models\AzureSubscriptionCost;
use App\Models\BillingResource;
use App\Models\BusinessUnit;
use App\Models\Project;
use App\Models\ReportExport;
use App\Models\SubscriptionWebUrl;
use App\Support\FilamentStyling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use Throwable;

class ReportPdfService
{
    private const REPORT_LABELS = [
        'overview' => 'Scope overview',
        'costs' => 'Costs, budgets and forecasts',
        'security' => 'Security posture and recommendations',
        'alerts' => 'Azure alerts',
        'web_urls' => 'Web URLs and SSL',
        'resources' => 'Azure resources',
    ];

    public function generate(ReportExport $report): array
    {
        $subscriptionIds = $this->resolveSubscriptionIds($report);
        abort_if($subscriptionIds === [], 422, 'The selected scope contains no Azure subscriptions.');

        $directory = 'reports/'.$report->developer_id.'/'.$report->getKey();
        Storage::disk('local')->makeDirectory($directory);

        $scopeSubscriptions = AzureSubscription::query()
            ->whereIn('subscription_id', $subscriptionIds)
            ->orderBy('display_name')
            ->get(['display_name']);

        $individualFiles = [];
        $modulePaths = [];
        $selectedTypes = array_values(array_diff($report->report_types ?? [], ['consolidated']));
        $isConsolidated = in_array('consolidated', $report->report_types ?? [], true);

        // Selecting Consolidated by itself means include every available report section.
        if ($isConsolidated && $selectedTypes === []) {
            $selectedTypes = array_keys(self::REPORT_LABELS);
        }

        foreach ($selectedTypes as $type) {
            if ($type === 'consolidated' || ! isset(self::REPORT_LABELS[$type])) {
                continue;
            }

            $path = $directory.'/'.$type.'.pdf';
            $absolutePath = Storage::disk('local')->path($path);
            $payload = $this->buildModuleData($report, $type, $subscriptionIds);
            $primaryColor = $this->reportPrimaryColor();

            $pdf = app('dompdf.wrapper');
            $this->configureReportPdf($pdf);
            $pdf->loadView('reports.pdf.module', [
                'primaryColor' => $primaryColor,
                'brandName' => FilamentStyling::brandName(),
                'reportBrandTitle' => 'Consolidated Cloud Ops Dashboard',
                'logoPath' => $this->logoDataUri(),
                'report' => $report,
                'scopeSubscriptions' => $scopeSubscriptions,
                'showPageNumber' => ! $isConsolidated,
                'includeCover' => ! $isConsolidated,
                'label' => self::REPORT_LABELS[$type],
                'type' => $type,
                'payload' => $payload,
                'generatedAt' => now(),
            ])->setPaper('a4', 'portrait')->save($absolutePath);

            $modulePaths[$type] = $absolutePath;
            if (! $isConsolidated) {
                $individualFiles[] = [
                    'key' => 'individual-'.$type,
                    'label' => self::REPORT_LABELS[$type],
                    'name' => Str::slug($report->scope_name.'-'.$type.'-report').'.pdf',
                    'path' => $path,
                ];
            }
        }

        $files = $individualFiles;

        if ($isConsolidated) {
            $consolidatedPath = $directory.'/consolidated.pdf';
            $consolidatedAbsolute = Storage::disk('local')->path($consolidatedPath);
            $index = [];
            $page = 3;

            foreach ($modulePaths as $type => $path) {
                $count = $this->pageCount($path);
                $index[] = [
                    'title' => self::REPORT_LABELS[$type],
                    'page' => $page,
                    'pages' => $count,
                ];
                $page += $count;
            }

            $primaryColor = $this->reportPrimaryColor();
            $frontPdf = app('dompdf.wrapper');
            $this->configureReportPdf($frontPdf);
            $frontMatter = $frontPdf->loadView('reports.pdf.consolidated-front', [
                'primaryColor' => $primaryColor,
                'brandName' => FilamentStyling::brandName(),
                'reportBrandTitle' => 'Consolidated Cloud Ops Dashboard',
                'logoPath' => $this->logoDataUri(),
                'report' => $report,
                'scopeSubscriptions' => $scopeSubscriptions,
                'showPageNumber' => false,
                'index' => $index,
                'generatedAt' => now(),
            ])->setPaper('a4', 'portrait')->output();

            $frontMatterPath = Storage::disk('local')->path($directory.'/front-matter.pdf');
            file_put_contents($frontMatterPath, $frontMatter);

            $this->mergePdfs(array_merge([$frontMatterPath], array_values($modulePaths)), $consolidatedAbsolute);

            @unlink($frontMatterPath);

            $files[] = [
                'key' => 'consolidated',
                'label' => 'Consolidated PDF',
                'name' => Str::slug($report->scope_name.'-consolidated-report').'.pdf',
                'path' => $consolidatedPath,
            ];
        }

        if ($files === []) {
            abort(422, 'No report files were generated.');
        }

        return $files;
    }

    private function resolveSubscriptionIds(ReportExport $report): array
    {
        $ids = match ($report->scope_type) {
            'subscription' => AzureSubscription::query()->where('subscription_id', $report->scope_id)->pluck('subscription_id'),
            'project' => Project::query()->find($report->scope_id)?->subscriptions()->pluck('azure_subscriptions.subscription_id') ?? collect(),
            'business_unit' => BusinessUnit::query()->find($report->scope_id)?->subscriptions()->pluck('azure_subscriptions.subscription_id') ?? collect(),
            default => collect(),
        };

        return $ids->filter()->unique()->values()->all();
    }

    private function buildModuleData(ReportExport $report, string $type, array $subscriptionIds): array
    {
        $subscriptions = AzureSubscription::query()
            ->whereIn('subscription_id', $subscriptionIds)
            ->orderBy('display_name')
            ->get(['subscription_id', 'display_name', 'state', 'health_status', 'security_score', 'mtd_spend_eur']);

        return match ($type) {
            'overview' => [
                'subscriptions' => $subscriptions,
                'summary' => [
                    'subscriptions' => $subscriptions->count(),
                    'healthy' => $subscriptions->where('health_status', 'Healthy')->count(),
                    'resources' => BillingResource::query()->whereIn('subscription_id', $subscriptionIds)->count(),
                    'alerts' => AzureAlert::query()->whereIn('subscription_id', $subscriptionIds)->whereBetween('fire_time', [$report->period_start->copy()->startOfDay(), $report->period_end->copy()->endOfDay()])->count(),
                ],
            ],
            'costs' => $this->costData($report, $subscriptionIds),
            'security' => $this->securityData($report, $subscriptionIds),
            'alerts' => [
                'rows' => AzureAlert::query()->with('subscription:subscription_id,display_name')
                    ->whereIn('subscription_id', $subscriptionIds)
                    ->whereBetween('fire_time', [$report->period_start->startOfDay(), $report->period_end->endOfDay()])
                    ->orderByDesc('fire_time')->get(),
            ],
            'web_urls' => [
                'rows' => SubscriptionWebUrl::query()->with('subscription:subscription_id,display_name')
                    ->whereIn('subscription_id', $subscriptionIds)
                    ->where('is_active', true)
                    ->orderBy('url')->get(),
            ],
            'resources' => [
                'rows' => BillingResource::query()->with('subscription:subscription_id,display_name')
                    ->whereIn('subscription_id', $subscriptionIds)
                    ->orderBy('subscription_id')->orderBy('name')->get(),
            ],
            default => [],
        };
    }

    private function costData(ReportExport $report, array $subscriptionIds): array
    {
        $subscriptions = AzureSubscription::query()
            ->whereIn('subscription_id', $subscriptionIds)
            ->orderBy('subscription_id')
            ->get(['subscription_id']);

        $scopeFilter = match ($report->scope_type) {
            'project' => 'project:'.$report->scope_id,
            'business_unit' => 'business_unit:'.$report->scope_id,
            default => 'all',
        };

        // Use the same persisted 12-month history capture and resource-cost
        // source used by the consolidated dashboard.
        $scopeHash = app(ConsolidatedCostHistoryService::class)->capture($subscriptions, $scopeFilter);
        $history = \App\Models\ConsolidatedCostHistory::query()
            ->where('scope_hash', $scopeHash)
            ->whereBetween('period_start', [
                now()->startOfMonth()->subMonths(11)->toDateString(),
                now()->startOfMonth()->toDateString(),
            ])
            ->orderBy('period_start')
            ->get();

        $resourceQuery = BillingResource::query()
            ->with('subscription:subscription_id,display_name')
            ->whereIn('subscription_id', $subscriptionIds)
            ->whereNotNull('cost_eur');

        $resourceTypeRows = (clone $resourceQuery)
            ->selectRaw("COALESCE(NULLIF(resource_type, ''), 'Unknown') AS resource_type")
            ->selectRaw('SUM(cost_eur) AS total_cost')
            ->groupBy('resource_type')
            ->orderByDesc('total_cost')
            ->get();

        $topResources = (clone $resourceQuery)
            ->orderByDesc('cost_eur')
            ->limit(10)
            ->get();

        $budgets = AzureBudget::query()
            ->with('subscription:subscription_id,display_name')
            ->whereIn('subscription_id', $subscriptionIds)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->orderBy('subscription_id')
            ->get();

        $forecasts = AzureCostForecast::query()
            ->with('subscription:subscription_id,display_name')
            ->whereIn('subscription_id', $subscriptionIds)
            ->get();

        $periodCosts = AzureSubscriptionCost::query()
            ->with('subscription:subscription_id,display_name')
            ->whereIn('subscription_id', $subscriptionIds)
            ->where('granularity', 'monthly')
            ->whereDate('period_start', '<=', $report->period_end)
            ->whereDate('period_end', '>=', $report->period_start)
            ->orderBy('period_start')->get();

        $periodCurrencies = $periodCosts->pluck('currency')->filter()->unique();
        $periodCurrency = $periodCurrencies->count() === 1 ? (string) $periodCurrencies->first() : null;
        $periodTotal = $periodCurrency !== null
            ? (float) $periodCosts->sum(fn ($row): float => (float) $row->amount)
            : null;

        $currentMonthRows = AzureSubscriptionCost::query()
            ->whereIn('subscription_id', $subscriptionIds)
            ->where('granularity', 'monthly')
            ->whereDate('period_start', now()->startOfMonth()->toDateString())
            ->get(['amount', 'currency']);
        $currentCurrencies = $currentMonthRows->pluck('currency')->filter()->unique();
        $currentCurrency = $currentCurrencies->count() === 1 ? (string) $currentCurrencies->first() : null;
        $currentActual = $currentCurrency !== null
            ? (float) $currentMonthRows->sum(fn ($row): float => (float) $row->amount)
            : null;
        $forecastCurrencies = $forecasts->pluck('currency')->filter()->unique();
        $forecastCurrency = $forecastCurrencies->count() === 1 ? (string) $forecastCurrencies->first() : null;
        $currentForecast = $currentActual !== null && $forecastCurrency === $currentCurrency
            ? $currentActual + (float) $forecasts->sum(fn ($row): float => (float) $row->forecast_amount)
            : null;

        return [
            'history' => $history,
            'resource_type_breakdown' => $resourceTypeRows,
            'top_resources' => $topResources,
            'budgets' => $budgets,
            'current_forecasts' => $forecasts,
            'period_total' => $periodTotal,
            'period_currency' => $periodCurrency,
            'current_actual' => $currentActual,
            'current_forecast' => $currentForecast,
            'current_currency' => $currentCurrency,
            'costs' => $periodCosts,
            'forecasts' => AzureCostForecastSnapshot::query()
                ->with('subscription:subscription_id,display_name')
                ->whereIn('subscription_id', $subscriptionIds)
                ->whereBetween('captured_on', [$report->period_start, $report->period_end])
                ->orderBy('captured_on')->get(),
        ];
    }

    private function securityData(ReportExport $report, array $subscriptionIds): array
    {
        return [
            // Keep the newest snapshot for each subscription/initiative pair.
            // Older captures remain in storage but must not duplicate the
            // classification row in a single report.
            'scores' => AzureSecurityScore::query()
                ->with('subscription:subscription_id,display_name')
                ->whereIn('subscription_id', $subscriptionIds)
                ->whereBetween('captured_at', [$report->period_start->copy()->startOfDay(), $report->period_end->copy()->endOfDay()])
                ->orderByDesc('captured_at')
                ->get()
                ->unique(fn (AzureSecurityScore $row): string => $row->subscription_id.'|'.mb_strtolower(trim((string) $row->initiative_name)))
                ->values(),
            'assessments' => AzureSecurityAssessment::query()
                ->with('subscription:subscription_id,display_name')
                ->whereIn('subscription_id', $subscriptionIds)
                ->orderBy('severity')->orderBy('recommendation_name')->get(),
        ];
    }

    /**
     * Resolve the live primary-600 token from Developer > Styling for each
     * report generation, including palettes created from custom hex colours.
     */
    private function reportPrimaryColor(): string
    {
        $palette = FilamentStyling::colors()['primary'] ?? [];
        $value = $palette[600] ?? $palette[500] ?? null;

        // Filament palettes can expose either RGB channel arrays or CSS/hex strings.
        if (is_array($value) && count($value) >= 3) {
            $channels = array_values($value);

            if (is_numeric($channels[0]) && is_numeric($channels[1]) && is_numeric($channels[2])) {
                return sprintf(
                    '#%02x%02x%02x',
                    max(0, min(255, (int) $channels[0])),
                    max(0, min(255, (int) $channels[1])),
                    max(0, min(255, (int) $channels[2])),
                );
            }

            // Filament's built-in palettes commonly store each shade as "R, G, B".
            if (is_string($channels[0]) && preg_match('/^\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*$/', $channels[0], $matches)) {
                return sprintf(
                    '#%02x%02x%02x',
                    min(255, (int) $matches[1]),
                    min(255, (int) $matches[2]),
                    min(255, (int) $matches[3]),
                );
            }
        }

        if (! is_string($value) || trim($value) === '') {
            throw new \RuntimeException('The configured primary brand colour could not be resolved for the PDF report.');
        }

        $value = trim($value);

        if (preg_match('/^#?([0-9a-f]{6})$/i', $value, $matches)) {
            return '#'.strtolower($matches[1]);
        }

        if (preg_match('/^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})/i', $value, $matches)) {
            return sprintf(
                '#%02x%02x%02x',
                min(255, (int) $matches[1]),
                min(255, (int) $matches[2]),
                min(255, (int) $matches[3]),
            );
        }

        // Filament's newer colour palettes expose CSS OKLCH tokens, for example
        // "oklch(0.666 0.179 58.318)". Dompdf needs a concrete sRGB colour.
        if (preg_match('/^oklch\(\s*([+-]?(?:\d*\.)?\d+)\s+([+-]?(?:\d*\.)?\d+)\s+([+-]?(?:\d*\.)?\d+)(?:\s*\/\s*[+-]?(?:\d*\.)?\d+%?)?\s*\)$/i', $value, $matches)) {
            return $this->oklchToHex((float) $matches[1], (float) $matches[2], (float) $matches[3]);
        }

        throw new \RuntimeException('The configured primary brand colour is not a supported HEX, RGB, or OKLCH value: '.$value);
    }

    /**
     * Convert CSS OKLCH (D65) to sRGB for PDF renderers that do not understand
     * modern CSS colour functions. The configured theme token remains the source;
     * this only converts its representation without substituting a fallback.
     */
    private function oklchToHex(float $lightness, float $chroma, float $hue): string
    {
        $a = $chroma * cos(deg2rad($hue));
        $b = $chroma * sin(deg2rad($hue));

        $lRoot = $lightness + 0.3963377774 * $a + 0.2158037573 * $b;
        $mRoot = $lightness - 0.1055613458 * $a - 0.0638541728 * $b;
        $sRoot = $lightness - 0.0894841775 * $a - 1.2914855480 * $b;

        $l = $lRoot ** 3;
        $m = $mRoot ** 3;
        $s = $sRoot ** 3;

        $red =  4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s;
        $green = -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s;
        $blue = -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s;

        $toSrgb = static function (float $channel): int {
            $channel = max(0.0, min(1.0, $channel));
            $encoded = $channel <= 0.0031308
                ? 12.92 * $channel
                : 1.055 * ($channel ** (1 / 2.4)) - 0.055;

            return (int) round(max(0.0, min(1.0, $encoded)) * 255);
        };

        return sprintf('#%02x%02x%02x', $toSrgb($red), $toSrgb($green), $toSrgb($blue));
    }

    /**
     * Register the real bundled Instrument Sans files with Dompdf before
     * parsing either report template. This avoids relying on CSS @font-face
     * file URI resolution, which is unreliable on Windows/IIS workers.
     */
    private function configureReportPdf($pdf): void
    {
        $fontDirectory = public_path('fonts/instrument_sans/static');
        $fontFiles = [
            ['weight' => 'normal', 'style' => 'normal', 'file' => 'InstrumentSans-Regular.ttf'],
            ['weight' => '500', 'style' => 'normal', 'file' => 'InstrumentSans-Medium.ttf'],
            ['weight' => '600', 'style' => 'normal', 'file' => 'InstrumentSans-SemiBold.ttf'],
            ['weight' => 'bold', 'style' => 'normal', 'file' => 'InstrumentSans-Bold.ttf'],
            ['weight' => 'normal', 'style' => 'italic', 'file' => 'InstrumentSans-Italic.ttf'],
            ['weight' => 'bold', 'style' => 'italic', 'file' => 'InstrumentSans-BoldItalic.ttf'],
        ];

        foreach ($fontFiles as $font) {
            $path = $fontDirectory.DIRECTORY_SEPARATOR.$font['file'];
            if (! is_file($path) || ! is_readable($path)) {
                throw new \RuntimeException('Required report font file is missing or unreadable: '.$path);
            }
        }

        // Keep Dompdf's generated font metrics/cache in Laravel's writable
        // private storage, not beside the application source or under IIS web root.
        $fontCacheDirectory = Storage::disk('local')->path('dompdf/fonts');
        $tempDirectory = Storage::disk('local')->path('dompdf/tmp');
        Storage::disk('local')->makeDirectory('dompdf/fonts');
        Storage::disk('local')->makeDirectory('dompdf/tmp');

        if (! is_dir($fontCacheDirectory) || ! is_writable($fontCacheDirectory)
            || ! is_dir($tempDirectory) || ! is_writable($tempDirectory)) {
            throw new \RuntimeException('Dompdf font cache and temporary directories must be writable by the IIS application-pool identity.');
        }

        $pdf->setOptions([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'isFontSubsettingEnabled' => true,
            'chroot' => [base_path(), public_path(), storage_path()],
            'fontDir' => $fontCacheDirectory,
            'fontCache' => $fontCacheDirectory,
            'tempDir' => $tempDirectory,
            'defaultFont' => 'Instrument Sans',
        ]);

        $metrics = $pdf->getDomPDF()->getFontMetrics();
        foreach ($fontFiles as $font) {
            $path = realpath($fontDirectory.DIRECTORY_SEPARATOR.$font['file']);
            if ($path === false) {
                throw new \RuntimeException('Unable to resolve report font path: '.$font['file']);
            }

            // Dompdf validates file:// URIs by stripping exactly the
            // "file://" prefix before calling realpath(). On Windows this
            // must leave C:/...; file:///C:/... becomes invalid /C:/....
            $uri = 'file://'.str_replace('\\', '/', $path);

            if (! $metrics->registerFont([
                'family' => 'Instrument Sans',
                'weight' => $font['weight'],
                'style' => $font['style'],
            ], $uri)) {
                throw new \RuntimeException('Dompdf could not register the required Instrument Sans font: '.$font['file']);
            }
        }
    }

    private function logoDataUri(): string
    {
        $configured = FilamentStyling::settings()?->logo_light;

        if (! is_string($configured) || trim($configured) === '') {
            throw new \RuntimeException('No Light logo is configured in Developer > Styling.');
        }

        $path = trim($configured);
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }

        $path = preg_replace('#^/?storage/#', '', $path) ?? $path;
        $path = ltrim(rawurldecode($path), '/');
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            throw new \RuntimeException('The configured CCOD logo file does not exist on the public storage disk: '.$path);
        }

        $contents = $disk->get($path);
        $mime = strtolower((string) ($disk->mimeType($path) ?: ''));
        $allowedMimeTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/svg+xml'];

        if (! in_array($mime, $allowedMimeTypes, true)) {
            throw new \RuntimeException('The configured CCOD logo has an unsupported image type: '.($mime ?: 'unknown'));
        }

        if ($contents === '') {
            throw new \RuntimeException('The configured CCOD logo file is empty: '.$path);
        }

        $absolutePath = realpath($disk->path($path));

        if ($absolutePath === false || ! is_readable($absolutePath)) {
            throw new \RuntimeException('The configured CCOD logo cannot be read by the PDF renderer: '.$path);
        }

        // Dompdf's Windows resolver expects file://C:/..., not file:///C:/....
        return 'file://'.str_replace('\\', '/', $absolutePath);
    }

    private function pageCount(string $path): int
    {
        $pdf = new Fpdi();
        return $pdf->setSourceFile($path);
    }

    private function mergePdfs(array $paths, string $destination): void
    {
        $pdf = new Fpdi();
        $continuousPageNumber = 0;

        foreach ($paths as $path) {
            if (! is_file($path)) {
                throw new \RuntimeException('A source PDF is missing during consolidation.');
            }

            $pageCount = $pdf->setSourceFile($path);

            for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
                $template = $pdf->importPage($pageNumber);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);

                // The source PDFs intentionally omit local page counters for a
                // consolidated export. Add one continuous sequence after merging.
                $continuousPageNumber++;
                $pdf->SetFont('Arial', '', 7);
                $pdf->SetTextColor(100, 116, 139);
                $pdf->SetXY(166, 283);
                $pdf->Cell(26, 4, 'Page '.$continuousPageNumber, 0, 0, 'R');
            }
        }

        $pdf->Output('F', $destination);
    }
}

// Syntax hotfix: no namespaced exception token in logo fallback.
