{{-- Shared A4 report frame. Header/footer coordinates are measured from the physical page edge. --}}
<style>
@page { size: A4 portrait; margin: 28mm 18mm 22mm 18mm; }
html, body { margin: 0; padding: 0; width: 100%; max-width: 100%; }
body { font-family: 'Instrument Sans'; color: #20252b; font-size: 8.5pt; line-height: 1.42; }
.page-header {
    position: fixed;
    top: 7mm;
    left: 18mm;
    right: 18mm;
    height: 12mm;
    border-bottom: 0.5pt solid #d9e0e7;
}
.page-header table { width: 100%; border-collapse: collapse; margin: 0; table-layout: fixed; }
.page-header td { border: 0; padding: 0 0 2mm; vertical-align: middle; }
.page-header .logo-cell { width: 38%; text-align: left; }
.page-header .brand-cell {
    width: 62%;
    text-align: right;
    color: #243244;
    font-family: 'Instrument Sans';
    font-size: 9pt;
    font-weight: 700;
    letter-spacing: .2pt;
}
.page-header .logo { max-width: 82px; max-height: 11mm; }
.footer {
    position: fixed;
    bottom: 8mm;
    left: 18mm;
    right: 18mm;
    min-height: 5mm;
    border-top: 0.5pt solid #d9e0e7;
    padding-top: 2mm;
    color: #64748b;
    font-size: 7pt;
}
.footer .right { float: right; }
.page-number:before { content: counter(page); }
.cover {
    height: 245mm;
    width: 100%;
    display: table;
    table-layout: fixed;
    page-break-after: always;
}
.cover-inner { display: table-cell; vertical-align: middle; text-align: center; }
.cover-rule { width: 64px; border-top: 3px solid {{ $primaryColor }}; margin: 8mm auto; }
.cover-kicker {
    color: {{ $primaryColor }};
    font-size: 8pt;
    font-weight: 700;
    letter-spacing: 1.5pt;
    text-transform: uppercase;
}
.cover h1 { font-size: 25pt; line-height: 1.18; font-weight: 600; margin: 0 0 5mm; color: #17212b; }
.cover-meta { color: #64748b; font-size: 10pt; line-height: 1.8; }
.cover-subscriptions {
    margin: 4mm auto;
    max-width: 145mm;
    color: #475569;
    font-size: 8.5pt;
    line-height: 1.55;
}
.cover-subscriptions-title { font-weight: 600; color: #334155; margin-bottom: 1mm; }
.cover-subscriptions ul { list-style: none; margin: 0; padding: 0; }
.cover-subscriptions li { margin: 0; padding: 0; }
</style>