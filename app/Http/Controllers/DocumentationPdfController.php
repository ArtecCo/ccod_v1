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

        $header = view('documentations.pdf.header', [
            'brandName' => $brandName,
            'logoDataUri' => $logoDataUri,
        ]);

        $footer = new HtmlString(
            '<p class="ccod-pdf-footer">'
            . '<span class="ccod-pdf-footer-brand">SX/EAL2-MM · ' . e($brandName) . ' · Documentation</span>'
            . '<span class="ccod-pdf-page-number">Page {page} of {pages}</span>'
            . '</p>',
        );

        $fontPath = public_path('fonts/instrument_sans/InstrumentSans-VariableFont_wdth,wght.ttf');
        $fontContents = is_file($fontPath) ? file_get_contents($fontPath) : false;
        $fontCss = is_string($fontContents)
            ? '@font-face { font-family: "Instrument Sans"; font-style: normal; font-weight: 400 700; src: url("data:font/ttf;base64,' . base64_encode($fontContents) . '") format("truetype"); }'
            : '';

        $stylesheet = $fontCss . '
            body { font-family: "Instrument Sans", "DejaVu Sans", sans-serif; color: #202938; }
            h1, h2, h3, h4, h5, h6 { color: #111827; }
            .ccod-pdf-document-title { margin: 0 0 7pt; font-size: 20pt; line-height: 1.2; }
            .ccod-pdf-meta { margin: 0 0 12pt; color: #64748b; font-size: 8.5pt; }
            a { color: ' . $accentColor . '; }
            .ccod-pdf-header { border-bottom: 2px solid ' . $accentColor . '; padding-bottom: 5pt; }
            .ccod-pdf-header table { width: 100%; border: 0; border-collapse: collapse; }
            .ccod-pdf-header td { border: 0; padding: 0; vertical-align: middle; }
            .ccod-pdf-header-logo { max-width: 130px; max-height: 32px; }
            .ccod-pdf-header-brand { color: ' . $accentColor . '; font-size: 12pt; font-weight: bold; }
            .ccod-pdf-header-title { color: #64748b; font-size: 8pt; text-align: right; }
            .ccod-pdf-footer { border-top: 1px solid #d7dde5; padding-top: 4pt; color: #64748b; font-size: 7.5pt; }
            .ccod-pdf-footer-brand { color: ' . $accentColor . '; font-weight: bold; text-transform: uppercase; }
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

        $documentHtml = '<h1 class="ccod-pdf-document-title">' . e($documentation->title) . '</h1>'
            . $metadata
            . $renderer->toHtml();

        return RichEditorPdf::make($documentHtml)
            ->renderer(fn (AdvancedRichContentRenderer $pdfRenderer) => $pdfRenderer
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public'))
            ->page('a4')
            ->margins(22, 18, 17, 18)
            ->title($documentation->title ?: 'Documentation')
            ->header($header)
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
