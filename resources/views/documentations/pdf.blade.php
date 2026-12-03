<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentation->title }}</title>
    <style>
        @page {
            size: A4;
            margin: 22mm 18mm 17mm;
        }

        @font-face {
            font-family: "Instrument Sans";
            font-style: normal;
            font-weight: 400 700;
            src: url("{{ public_path('fonts/instrument_sans/InstrumentSans-VariableFont_wdth,wght.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: "Instrument Sans";
            font-style: italic;
            font-weight: 400 700;
            src: url("{{ public_path('fonts/instrument_sans/InstrumentSans-Italic-VariableFont_wdth,wght.ttf') }}") format("truetype");
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: #202938;
            font-family: "Instrument Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.48;
        }

        .document-header {
            margin-bottom: 8pt;
            padding-bottom: 8pt;
            border-bottom: 2px solid {{ $accentColor }};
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
            color: {{ $accentColor }};
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: .4pt;
        }

        .document-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            padding-top: 4pt;
            border-top: 1px solid #d7dde5;
            color: #64748b;
            font-size: 7.5pt;
            letter-spacing: .25pt;
        }

        .document-footer .footer-brand {
            color: {{ $accentColor }};
            font-weight: bold;
            text-transform: uppercase;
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

        .document-content { overflow-wrap: break-word; }

        .document-content h1,
        .document-content h2,
        .document-content h3,
        .document-content h4,
        .document-content h5,
        .document-content h6 {
            margin: 18pt 0 8pt;
            color: #111827;
            line-height: 1.25;
            page-break-after: avoid;
        }

        .document-content h1 { font-size: 16pt; }
        .document-content h2 { font-size: 13pt; }
        .document-content h3 { font-size: 11pt; }
        .document-content h4,
        .document-content h5,
        .document-content h6 { font-size: 9.5pt; }

        .document-content p { margin: 0 0 8pt; }
        .document-content ul,
        .document-content ol { margin: 5pt 0 10pt; padding-left: 22pt; }
        .document-content li { margin-bottom: 3pt; }

        .document-content blockquote {
            margin: 12pt 0;
            padding: 3pt 0 3pt 12pt;
            border-left: 3px solid #94a3b8;
            color: #475569;
        }

        .document-content img {
            max-width: 100%;
            height: auto;
        }

        .document-content figure {
            margin: 12pt 0;
            text-align: center;
            page-break-inside: avoid;
        }

        .document-content figcaption {
            margin-top: 5pt;
            color: #64748b;
            font-size: 8pt;
            text-align: center;
        }

        .document-content table {
            width: 100%;
            margin: 12pt 0;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        .document-content tr { page-break-inside: avoid; }

        .document-content th,
        .document-content td {
            padding: 6pt;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .document-content th {
            background: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
        }

        .document-content pre {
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

        .document-content code {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8.5pt;
        }

        .document-content a { color: {{ $accentColor }}; text-decoration: underline; }

        .document-content hr {
            margin: 14pt 0;
            border: 0;
            border-top: 1px solid #cbd5e1;
        }

        /*
         * Advanced Rich Editor content support.
         *
         * Keep the legacy document shell above unchanged. These rules cover only the
         * additional markup emitted by AdvancedRichContentRenderer and use CSS supported
         * by DomPDF (no flexbox, CSS variables, masks or logical properties).
         */

        /* Inline toolbar formatting is stored as validated inline CSS. */
        .document-content span[style*="font-family"] { font-family: inherit; }
        .document-content span[style*="font-size"] { line-height: inherit; }
        .document-content span[style*="color"] { }
        .document-content span[style*="background-color"] { }
        .document-content [style*="text-align"] { }
        .document-content [style*="line-height"] { }

        .document-content s,
        .document-content del,
        .document-content strike { text-decoration: line-through; }

        .document-content mark {
            padding: 0 1pt;
            color: inherit;
            background: #fff2a8;
        }

        .document-content sup { vertical-align: super; font-size: 75%; }
        .document-content sub { vertical-align: sub; font-size: 75%; }

        /* Checklist markup: flex-based editor layout is replaced with a print-safe list. */
        .document-content .fi-arte-task-list {
            margin: 5pt 0 10pt;
            padding-left: 0;
            list-style: none;
        }

        .document-content .fi-arte-task-item {
            display: block;
            margin: 0 0 4pt;
            padding: 0;
            list-style: none;
        }

        .document-content .fi-arte-task-item-control {
            display: inline-block;
            width: 12pt;
            margin-right: 4pt;
            vertical-align: top;
        }

        .document-content .fi-arte-task-item-box {
            display: inline-block;
            width: 8pt;
            height: 8pt;
            border: 1px solid #64748b;
            vertical-align: middle;
        }

        .document-content .fi-arte-task-item-checked > .fi-arte-task-item-control > .fi-arte-task-item-box {
            background: #64748b;
        }

        .document-content .fi-arte-task-item-content {
            display: inline;
        }

        .document-content .fi-arte-task-item-checked > .fi-arte-task-item-content {
            color: #64748b;
            text-decoration: line-through;
        }

        /* Callouts retain their meaning without relying on unsupported CSS masks/variables. */
        .document-content .fi-arte-callout {
            margin: 10pt 0;
            padding: 8pt 10pt;
            border: 1px solid #cbd5e1;
            border-left: 3px solid #64748b;
            background: #f8fafc;
            page-break-inside: avoid;
        }

        .document-content .fi-arte-callout-note {
            border-left-color: #2563eb;
            background: #eff6ff;
        }

        .document-content .fi-arte-callout-tip {
            border-left-color: #16a34a;
            background: #f0fdf4;
        }

        .document-content .fi-arte-callout-warning {
            border-left-color: #ca8a04;
            background: #fffbeb;
        }

        .document-content .fi-arte-callout-danger {
            border-left-color: #dc2626;
            background: #fef2f2;
        }

        .document-content .fi-arte-callout > :first-child { margin-top: 0; }
        .document-content .fi-arte-callout > :last-child { margin-bottom: 0; }

        /* Footnotes and image captions emitted by the plugin renderer. */
        .document-content .fi-arte-footnote-ref {
            font-size: 7pt;
            vertical-align: super;
        }

        .document-content .fi-arte-footnotes {
            margin-top: 16pt;
            padding-top: 8pt;
            border-top: 1px solid #cbd5e1;
            font-size: 8pt;
        }

        .document-content .fi-arte-footnote { margin: 0 0 3pt; }
        .document-content .fi-arte-footnote > p { margin: 0; }
        .document-content .fi-arte-footnote-back { text-decoration: none; }

        .document-content .fi-arte-figure {
            margin: 12pt auto;
            text-align: center;
            page-break-inside: avoid;
        }

        .document-content .fi-arte-figure img {
            display: block;
            max-width: 100%;
            height: auto;
            margin: 0 auto;
        }

        .document-content .fi-arte-figure > figcaption {
            margin-top: 5pt;
            color: #64748b;
            font-size: 8pt;
            line-height: 1.4;
            text-align: center;
        }

        /* Native details blocks are printed expanded so their content is not lost. */
        .document-content details {
            display: block;
            margin: 10pt 0;
            padding: 6pt 8pt;
            border: 1px solid #cbd5e1;
            page-break-inside: avoid;
        }

        .document-content summary {
            display: block;
            margin-bottom: 5pt;
            color: #111827;
            font-weight: bold;
        }

        /* Rich code highlighting writes token colours inline; retain the old code-block shell. */
        .document-content .fi-arte-code-block pre {
            padding: 9pt;
        }

        .document-content .fi-arte-code-block-language {
            display: none;
        }

        .document-content .fi-arte-embed,
        .document-content .fi-arte-media-block {
            margin: 10pt 0;
            page-break-inside: avoid;
        }

        .document-content .fi-arte-embed-card {
            display: block;
            margin: 8pt 0;
            padding: 7pt 9pt;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }

        .document-content .fi-arte-file {
            display: inline-block;
            margin: 3pt 0;
            padding: 5pt 7pt;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
    </style>
</head>
<body>
    <header class="document-header">
        <div class="brand-row">
            @if ($logoPath)
                <img class="brand-logo" src="{{ $logoPath }}" alt="{{ $brandName }}">
            @else
                <div class="brand-name">{{ $brandName }}</div>
            @endif
        </div>
        <h1 class="document-title">{{ $documentation->title }}</h1>
        <div class="document-meta">
            @if ($documentation->author?->name)
                By {{ $documentation->author->name }} ·
            @endif
            Published {{ optional($documentation->created_at)->format('d M Y') }}
            @if ($documentation->updated_at && $documentation->updated_at->ne($documentation->created_at))
                · Updated {{ $documentation->updated_at->format('d M Y') }}
            @endif
        </div>
    </header>

    <main class="document-content">
        {!! $content !!}
    </main>

    <footer class="document-footer">
        <span class="footer-brand">SX/EAL2-MM · {{ $brandName }}</span>
        <span> · Documentation</span>
    </footer>
</body>
</html>
