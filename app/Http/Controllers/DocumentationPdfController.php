<?php

namespace App\Http\Controllers;

use App\Models\Documentation;
use App\Models\SystemDoc;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use App\Support\FilamentStyling;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\HtmlString;
use Kisame76\FilamentAdvancedRichEditor\Pdf\RichEditorPdf;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Symfony\Component\HttpFoundation\Response;

class DocumentationPdfController extends Controller
{
    public function __invoke(Documentation $documentation, AccessAuthorizationService $authorization): Response
    {
        $user = auth('web')->user();

        abort_unless($user instanceof User && $authorization->hasPermission($user, 'documentation.view'), 403);

        return $this->generate($documentation);
    }

    public function systemDoc(SystemDoc $systemDoc, AccessAuthorizationService $authorization): Response
    {
        $user = auth('web')->user();

        abort_unless($user instanceof User && $user->is_active && $systemDoc->is_published, 403);

        if ($systemDoc->is_restricted) {
            abort_unless($authorization->hasPermission($user, 'documentation.restricted.view'), 403);
        }

        return $this->generate($systemDoc);
    }

    private function generate(Documentation|SystemDoc $documentation): Response
    {
        $storedContent = $documentation->content;

        if (blank($storedContent)) {
            $renderer = AdvancedRichContentRenderer::make(null);
        } elseif (! preg_match('/<\/?[a-z][^>]*>/i', (string) $storedContent)) {
            $renderer = AdvancedRichContentRenderer::make(
                Str::markdown((string) $storedContent, ['max_nesting_level' => 100]),
            );
        } else {
            $renderer = AdvancedRichContentRenderer::make($storedContent);
        }

        $renderer
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public');

        $styling = FilamentStyling::settings();
        $brandName = FilamentStyling::brandName();
        $primaryPalette = FilamentStyling::colors()['primary'] ?? [];
        $accentColor = $primaryPalette[600] ?? $primaryPalette['600'] ?? '#d97706';
        $logoPath = $this->resolveBrandLogo($styling?->logo_light);
        $logoDataUri = $this->logoDataUri($logoPath);

        $footer = new HtmlString(
            '<p class="ccod-pdf-footer">'
            . '<span class="ccod-pdf-footer-brand">SX/EAL2-MM · ' . e($brandName) . ' · Documentation</span>'
            . '<span class="ccod-pdf-page-number">Page {page}</span>'
            . '</p>',
        );

        $fontPath = public_path('fonts/instrument_sans/InstrumentSans-VariableFont_wdth,wght.ttf');
        $italicFontPath = public_path('fonts/instrument_sans/InstrumentSans-Italic-VariableFont_wdth,wght.ttf');
        $fontContents = is_file($fontPath) ? file_get_contents($fontPath) : false;
        $italicFontContents = is_file($italicFontPath) ? file_get_contents($italicFontPath) : false;

        $fontCss = '';

        if (is_string($fontContents)) {
            $fontCss .= '@font-face { font-family: "Instrument Sans"; font-style: normal; font-weight: 400 700; src: url("data:font/ttf;base64,' . base64_encode($fontContents) . '") format("truetype"); }';
        }

        if (is_string($italicFontContents)) {
            $fontCss .= '@font-face { font-family: "Instrument Sans"; font-style: italic; font-weight: 400 700; src: url("data:font/ttf;base64,' . base64_encode($italicFontContents) . '") format("truetype"); }';
        }

        $stylesheet = $fontCss . '
            @page { size: A4; margin: 22mm 18mm 17mm; }
            * { box-sizing: border-box; }
            html, body { margin: 0; padding: 0; }
            body {
                color: #202938;
                font-family: "Instrument Sans", sans-serif;
                font-size: 9pt;
                line-height: 1.48;
            }
            .document-header {
                margin-bottom: 8pt;
                padding-bottom: 8pt;
                border-bottom: 2px solid ' . $accentColor . ';
            }
            .brand-row {
                margin-bottom: 15pt;
                min-height: 34px;
            }
            .brand-logo {
                display: block;
                max-width: 150px;
                max-height: 38px;
            }
            .brand-name {
                color: ' . $accentColor . ';
                font-size: 13pt;
                font-weight: bold;
                letter-spacing: .4pt;
            }
            .document-title {
                margin: 0 0 7pt;
                color: #111827;
                font-size: 20pt;
                line-height: 1.2;
                font-weight: bold;
            }
            .document-meta {
                color: #64748b;
                font-size: 8.5pt;
            }
            .fi-arte-pdf { overflow-wrap: break-word; }
            .fi-arte-pdf h1,
            .fi-arte-pdf h2,
            .fi-arte-pdf h3,
            .fi-arte-pdf h4,
            .fi-arte-pdf h5,
            .fi-arte-pdf h6 {
                margin: 18pt 0 8pt;
                color: #111827;
                line-height: 1.25;
                page-break-after: avoid;
            }
            .fi-arte-pdf h1 { font-size: 16pt; }
            .fi-arte-pdf h2 { font-size: 13pt; }
            .fi-arte-pdf h3 { font-size: 11pt; }
            .fi-arte-pdf h4,
            .fi-arte-pdf h5,
            .fi-arte-pdf h6 { font-size: 9.5pt; }
            .fi-arte-pdf p { margin: 0 0 8pt; }
            .fi-arte-pdf ul,
            .fi-arte-pdf ol { margin: 5pt 0 10pt; padding-left: 22pt; }
            .fi-arte-pdf li { margin-bottom: 3pt; }
            .fi-arte-pdf blockquote {
                margin: 12pt 0;
                padding: 3pt 0 3pt 12pt;
                border-left: 3px solid #94a3b8;
                color: #475569;
            }
            .fi-arte-pdf img { max-width: 100%; height: auto; }
            .fi-arte-pdf figure {
                margin: 12pt 0;
                text-align: center;
                page-break-inside: avoid;
            }
            .fi-arte-pdf figcaption {
                margin-top: 5pt;
                color: #64748b;
                font-size: 8pt;
                text-align: center;
            }
            .fi-arte-pdf table {
                width: 100%;
                margin: 12pt 0;
                border-collapse: collapse;
                page-break-inside: auto;
            }
            .fi-arte-pdf tr { page-break-inside: avoid; }
            .fi-arte-pdf th,
            .fi-arte-pdf td {
                padding: 6pt;
                border: 1px solid #cbd5e1;
                vertical-align: top;
            }
            .fi-arte-pdf th {
                background: #f1f5f9;
                color: #1e293b;
                font-weight: bold;
            }
            .fi-arte-pdf pre {
                margin: 10pt 0;
                padding: 9pt;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                font-family: "DejaVu Sans Mono", monospace;
                font-size: 8pt;
                white-space: pre-wrap;
                word-wrap: break-word;
                page-break-inside: avoid;
            }
            .fi-arte-pdf code {
                font-family: "DejaVu Sans Mono", monospace;
                font-size: 8.5pt;
            }
            .fi-arte-pdf a { color: ' . $accentColor . '; text-decoration: underline; }
            .fi-arte-pdf hr {
                margin: 14pt 0;
                border: 0;
                border-top: 1px solid #cbd5e1;
            }
            .fi-arte-pdf-footer {
                position: fixed;
                bottom: -10mm;
                left: 0;
                right: 0;
            }
            .ccod-pdf-footer {
                margin: 0;
                padding-top: 4pt;
                border-top: 1px solid #d7dde5;
                color: #64748b;
                font-size: 7.5pt;
                letter-spacing: .25pt;
            }
            .ccod-pdf-footer-brand {
                color: ' . $accentColor . ';
                font-weight: bold;
                text-transform: uppercase;
            }
            .ccod-pdf-page-number { float: right; }
        ';

        $author = $documentation->author?->name;
        $publishedAt = optional($documentation->created_at)->format('d M Y');
        $updatedAt = $documentation->updated_at && $documentation->updated_at->ne($documentation->created_at)
            ? $documentation->updated_at->format('d M Y')
            : null;

        $metadata = '<div class="ccod-pdf-meta">'
            . ($author ? 'By ' . e($author) . ' · ' : '')
            . 'Published ' . e((string) $publishedAt)
            . ($updatedAt ? ' · Updated ' . e($updatedAt) : '')
            . '</div>';

        $brandHeader = '<header class="document-header">'
            . '<div class="brand-row">'
            . ($logoDataUri
                ? '<img class="brand-logo" style="display:block;width:150px;max-width:150px;max-height:38px;height:auto;" src="' . $logoDataUri . '" alt="' . e($brandName) . '">'
                : '<div class="brand-name">' . e($brandName) . '</div>')
            . '</div>'
            . '<h1 class="document-title">' . e($documentation->title) . '</h1>'
            . $metadata
            . '</header>';

        $documentHtml = $brandHeader . '<main class="fi-arte-pdf">' . $renderer->toHtml() . '</main>';

        return RichEditorPdf::make($documentHtml)
            ->renderer(fn (AdvancedRichContentRenderer $pdfRenderer) => $pdfRenderer
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public'))
            ->page('a4')
            ->margins(22, 18, 17, 18)
            ->title($documentation->title ?: 'Documentation')
            ->footer($footer)
            ->stylesheet($stylesheet)
            ->download(Str::slug($documentation->title ?: 'documentation') . '.pdf');
    }

    private function resolveBrandLogo(?string $logo): ?string
    {
        if (blank($logo)) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($logo)) {
            return null;
        }

        $root = realpath(config('filesystems.disks.public.root', storage_path('app/public')));
        $path = realpath($disk->path($logo));

        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $mimeType = function_exists('mime_content_type') ? mime_content_type($path) : false;

        return in_array($mimeType, ['image/png', 'image/jpeg', 'image/gif', 'image/bmp'], true)
            ? $path
            : null;
    }

    private function logoDataUri(?string $path): ?string
    {
        if ($path === null || ! is_file($path)) {
            return null;
        }

        $mimeType = mime_content_type($path);
        $contents = file_get_contents($path);

        if (! is_string($mimeType) || ! is_string($contents)) {
            return null;
        }

        return 'data:' . $mimeType . ';base64,' . base64_encode($contents);
    }
}
