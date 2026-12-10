<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Ticket')</title>
    <style>
        /* Ticket 80 mm : zone utile 72 mm, marges nulles, aucune décoration. */
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        .t { width: 72mm; margin: 0 auto; padding: 3mm 0 8mm; font-family: 'Courier New', Consolas, monospace; font-size: 12px; line-height: 1.35; }
        .c { text-align: center; } .b { font-weight: 700; } .r { text-align: right; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row > span:first-child { flex: 1; word-break: break-word; }
        .row > span:last-child { white-space: nowrap; text-align: right; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        .big { font-size: 17px; font-weight: 700; letter-spacing: .5px; }
        .xl { font-size: 15px; font-weight: 700; }
        .code { font-size: 20px; font-weight: 700; letter-spacing: 3px; border: 2px solid #000; padding: 4px 0; margin: 4px 0; }
        .logo { max-width: 40mm; max-height: 18mm; filter: grayscale(1) contrast(1.4); }
        .small { font-size: 10.5px; }
        .stamp { border: 1px solid #000; display: inline-block; padding: 1px 8px; font-weight: 700; margin: 3px 0; }
        .toolbar { font-family: system-ui, Arial, sans-serif; padding: 10px; text-align: center; background: #eef0ec; border-bottom: 1px solid #d5d9d0; }
        .toolbar button, .toolbar a { font-size: 14px; padding: 7px 14px; margin: 0 3px; border: 1px solid #1f6f5c; background: #1f6f5c; color: #fff; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .toolbar a.alt { background: #fff; color: #1f6f5c; }
        @media screen { body { background: #e6e8e2; } .t { background: #fff; margin: 14px auto; padding: 4mm 4mm 8mm; box-shadow: 0 1px 8px rgba(0,0,0,.2); } }
        @media print { .toolbar { display: none !important; } .t { margin: 0 auto; padding-bottom: 10mm; } }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Imprimer (80 mm)</button>
    @yield('toolbar')
    <a class="alt" href="javascript:history.length > 1 ? history.back() : window.close()">Retour</a>
</div>
<div class="t">@yield('content')</div>
@if(!empty($auto))
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 350));</script>
@endif
</body>
</html>
