<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
@php
    $brandName = \App\Support\FilamentStyling::brandName();
    $lightLogo = \App\Support\FilamentStyling::logoLight();
    $darkLogo = \App\Support\FilamentStyling::logoDark();
    $favicon = \App\Support\FilamentStyling::favicon();
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', $brandName)</title>
    @if ($favicon)<link rel="icon" href="{{ $favicon }}">@endif
    <style>
        @font-face{font-family:'Instrument Sans';src:url('{{ asset('fonts/instrument_sans/InstrumentSans-VariableFont_wdth,wght.ttf') }}') format('truetype');font-style:normal;font-weight:400 700;font-display:swap}
        *{box-sizing:border-box}
        :root{font-family:'Instrument Sans',ui-sans-serif,system-ui,sans-serif;color-scheme:light dark;--page:#f3f4f6;--surface:#fff;--surface-soft:#f9fafb;--text:#18181b;--muted:#71717a;--border:#e4e4e7;--primary:#d97706;--primary-hover:#b45309;--focus:rgba(217,119,6,.18);--danger:#dc2626;--shadow:0 12px 36px rgba(24,24,27,.08)}
        @media(prefers-color-scheme:dark){:root{--page:#09090b;--surface:#18181b;--surface-soft:#202024;--text:#f4f4f5;--muted:#a1a1aa;--border:#3f3f46;--primary:#f59e0b;--primary-hover:#fbbf24;--focus:rgba(245,158,11,.2);--danger:#f87171;--shadow:0 16px 42px rgba(0,0,0,.3)}}
        body{margin:0;min-height:100%;background:var(--page);color:var(--text);font:14px/1.55 'Instrument Sans',ui-sans-serif,system-ui,sans-serif}
        .inv-shell{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px}
        .inv-brand{display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:24px;font-size:17px;font-weight:650;letter-spacing:-.02em}
        .inv-brand img{display:block;max-width:190px;max-height:48px;object-fit:contain}
        .inv-brand .logo-dark{display:none}
        @media(prefers-color-scheme:dark){.inv-brand .logo-light{display:none}.inv-brand .logo-dark{display:block}}
        .inv-card{width:min(100%,520px);padding:28px;background:var(--surface);border:1px solid var(--border);border-radius:10px;box-shadow:var(--shadow)}
        .inv-title{margin:0;font-size:22px;line-height:1.3;font-weight:650;letter-spacing:-.025em}
        .inv-description{margin:7px 0 24px;color:var(--muted);font-size:13px}
        .inv-field{margin-top:17px}
        .inv-label{display:block;margin-bottom:6px;font-size:13px;font-weight:550}
        .inv-input{display:block;width:100%;min-height:40px;padding:9px 12px;border:1px solid var(--border);border-radius:7px;background:var(--surface);color:var(--text);font:inherit;outline:none;transition:border-color .15s,box-shadow .15s}
        .inv-input:focus{border-color:var(--primary);box-shadow:0 0 0 3px var(--focus)}
        .inv-input[readonly]{background:var(--surface-soft);color:var(--muted)}
        .inv-hint{margin:6px 0 0;color:var(--muted);font-size:12px}
        .inv-error{margin-top:5px;color:var(--danger);font-size:12px}
        .inv-button{display:inline-flex;align-items:center;justify-content:center;min-height:40px;width:100%;margin-top:24px;padding:9px 16px;border:1px solid transparent;border-radius:7px;background:var(--primary);color:#fff;font:600 13px 'Instrument Sans',sans-serif;text-decoration:none;cursor:pointer;transition:background .15s}
        .inv-button:hover{background:var(--primary-hover)}
        .inv-footer{margin-top:22px;color:var(--muted);font-size:11px;text-align:center}
        .inv-link{color:var(--primary);font-weight:550;text-decoration:none}.inv-link:hover{text-decoration:underline}
        .inv-status{display:flex;align-items:center;justify-content:center;width:42px;height:42px;margin:0 auto 16px;border-radius:999px;background:var(--surface-soft);color:var(--primary);font-size:20px}
        @media(max-width:520px){.inv-shell{padding:24px 14px}.inv-card{padding:22px 18px}.inv-title{font-size:20px}}
    </style>
</head>
<body>
    <main class="inv-shell">
        <div class="inv-brand">
            @if($lightLogo)<img class="logo-light" src="{{ $lightLogo }}" alt="{{ $brandName }}">@endif
            @if($darkLogo)<img class="logo-dark" src="{{ $darkLogo }}" alt="{{ $brandName }}">@endif
            @if(!$lightLogo && !$darkLogo)<span>{{ $brandName }}</span>@endif
        </div>
        @yield('content')
        <footer class="inv-footer">{{ $brandName }} · Secure account registration</footer>
    </main>
</body>
</html>
