<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentation->title }}</title>
    <style>
        @page {
            size: A4;
            margin: 22mm 18mm 22mm;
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
            font-size: 10pt;
            line-height: 1.55;
        }

        .document-header {
            margin-bottom: 22pt;
            padding-bottom: 13pt;
            border-bottom: 1px solid #d7dde5;
        }

        .document-title {
            margin: 0 0 8pt;
            color: #111827;
            font-size: 22pt;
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

        .document-content h1 { font-size: 18pt; }
        .document-content h2 { font-size: 15pt; }
        .document-content h3 { font-size: 12pt; }
        .document-content h4,
        .document-content h5,
        .document-content h6 { font-size: 10.5pt; }

        .document-content p { margin: 0 0 9pt; }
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

        .document-content a { color: #1d4ed8; text-decoration: underline; }

        .document-content hr {
            margin: 14pt 0;
            border: 0;
            border-top: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>
    <header class="document-header">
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
</body>
</html>
