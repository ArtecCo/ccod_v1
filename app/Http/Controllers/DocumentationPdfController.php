<?php

namespace App\Http\Controllers;

use App\Models\Documentation;
use App\Models\SystemDoc;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use App\Support\FilamentStyling;
use Barryvdh\DomPDF\Facade\Pdf;
use DOMDocument;
use DOMElement;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $content = $this->renderContent($documentation->content);
        $content = $this->resolveLocalImages($content);

        $styling = FilamentStyling::settings();
        $brandName = FilamentStyling::brandName();
        $primaryPalette = FilamentStyling::colors()['primary'] ?? [];
        $accentColor = $primaryPalette[600] ?? $primaryPalette['600'] ?? '#d97706';
        $logoPath = $this->resolveBrandLogo($styling?->logo_light);

        // Dompdf writes generated font metrics (.ufm) and cached font data.
        // Keep those writable files out of vendor/, which should remain read-only.
        $fontDirectory = storage_path('app/dompdf/fonts');
        $tempDirectory = storage_path('app/dompdf/temp');

        File::ensureDirectoryExists($fontDirectory);
        File::ensureDirectoryExists($tempDirectory);

        $pdf = Pdf::loadView('documentations.pdf', [
            'documentation' => $documentation,
            'content' => $content,
            'brandName' => $brandName,
            'logoPath' => $logoPath,
            'accentColor' => $accentColor,
        ])->setPaper('a4')->setOptions([
            'defaultFont' => 'Instrument Sans',
            'fontDir' => $fontDirectory,
            'fontCache' => $fontDirectory,
            'tempDir' => $tempDirectory,
            'chroot' => [public_path(), storage_path('app/public')],
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
        ]);

        $pdf->render();

        $fontMetrics = $pdf->getFontMetrics();
        $font = $fontMetrics->getFont('Instrument Sans', 'normal');
        $canvas = $pdf->getCanvas();
        $pageCount = $canvas->get_page_count();
        $pageLabel = "Page {$pageCount} of {$pageCount}";
        $pageLabelWidth = $fontMetrics->getTextWidth($pageLabel, $font, 8);
        $rightMargin = 18 * 72 / 25.4;
        $pageNumberX = $canvas->get_width() - $rightMargin - $pageLabelWidth;

        $canvas->page_text(
            $pageNumberX,
            808,
            'Page {PAGE_NUM} of {PAGE_COUNT}',
            $font,
            8,
            [0.40, 0.44, 0.50],
        );

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . Str::slug($documentation->title ?: 'documentation') . '.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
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

    private function renderContent(?string $content): string
    {
        if (blank($content)) {
            return '';
        }

        if (! preg_match('/<\/?[a-z][^>]*>/i', $content)) {
            return Str::markdown($content, ['max_nesting_level' => 100]);
        }

        return \Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer::make($content)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->highlightCode()
            ->toHtml();
    }

    private function resolveLocalImages(string $html): string
    {
        $disk = Storage::disk('public');
        $diskUrl = rtrim($disk->url(''), '/');
        $diskUrlParts = parse_url($diskUrl) ?: [];
        $diskPath = rtrim((string) ($diskUrlParts['path'] ?? ''), '/') . '/';
        $root = realpath(config('filesystems.disks.public.root', storage_path('app/public')));

        if ($root === false) {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );

            foreach ($document->getElementsByTagName('img') as $image) {
                if (! $image instanceof DOMElement) {
                    continue;
                }

                $source = trim($image->getAttribute('src'));
                $parts = parse_url($source);

                if (! is_array($parts)) {
                    $image->removeAttribute('src');
                    continue;
                }

                if (isset($parts['host']) && strcasecmp((string) $parts['host'], (string) ($diskUrlParts['host'] ?? '')) !== 0) {
                    $image->removeAttribute('src');
                    continue;
                }

                $sourcePath = (string) ($parts['path'] ?? '');

                if (! str_starts_with($sourcePath, $diskPath)) {
                    $image->removeAttribute('src');
                    continue;
                }

                $relativePath = rawurldecode(substr($sourcePath, strlen($diskPath)));

                if ($relativePath === '' || str_contains($relativePath, '\\') || str_contains($relativePath, "\0")) {
                    $image->removeAttribute('src');
                    continue;
                }

                $segments = explode('/', $relativePath);

                if (in_array('..', $segments, true) || ! $disk->exists($relativePath)) {
                    $image->removeAttribute('src');
                    continue;
                }

                $localPath = realpath($disk->path($relativePath));

                if ($localPath === false || ! str_starts_with($localPath, $root . DIRECTORY_SEPARATOR)) {
                    $image->removeAttribute('src');
                    continue;
                }

                $mimeType = function_exists('mime_content_type') ? mime_content_type($localPath) : false;

                if (! in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/bmp'], true)) {
                    $image->removeAttribute('src');
                    continue;
                }

                $image->setAttribute('src', $localPath);
                $image->removeAttribute('srcset');
                $image->removeAttribute('sizes');
                $image->removeAttribute('loading');
            }

            $body = $document->getElementsByTagName('body')->item(0);

            if (! $body) {
                return '';
            }

            $rendered = '';

            foreach ($body->childNodes as $child) {
                $rendered .= $document->saveHTML($child);
            }

            return $rendered;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }
}
