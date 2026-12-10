<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Document')</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; font-size: 12.5px; color: #1d1d1b; background: #e6e8e2; }
        .sheet { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 14mm; box-shadow: 0 1px 8px rgba(0,0,0,.2); position: relative; }
        h1 { font-size: 22px; margin: 0 0 2px; letter-spacing: .02em; }
        .muted { color: #6b6a63; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1f4d41; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 17px; font-weight: 700; color: #1f4d41; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #6b6a63; border-bottom: 1px solid #1d1d1b; padding: 6px 4px; }
        td { padding: 6px 4px; border-bottom: 1px solid #e5e5df; vertical-align: top; }
        .r { text-align: right; } .nw { white-space: nowrap; }
        .totals { margin-left: auto; width: 62%; }
        .totals td { border: 0; padding: 3px 4px; }
        .totals .grand td { border-top: 2px solid #1d1d1b; font-size: 15px; font-weight: 700; padding-top: 7px; }
        .box { border: 1px solid #d9d9d2; padding: 8px 10px; border-radius: 3px; }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .badge { display: inline-block; padding: 1px 8px; border: 1px solid #1d1d1b; font-weight: 700; font-size: 11px; letter-spacing: .06em; }
        .watermark { position: absolute; top: 40%; left: 12%; font-size: 90px; color: rgba(180,0,0,.12); transform: rotate(-25deg); font-weight: 800; pointer-events: none; }
        .foot { margin-top: 26px; font-size: 11px; color: #6b6a63; text-align: center; border-top: 1px solid #e5e5df; padding-top: 8px; }
        .toolbar { font-family: system-ui, Arial, sans-serif; padding: 10px; text-align: center; background: #eef0ec; border-bottom: 1px solid #d5d9d0; position: sticky; top: 0; }
        .toolbar button, .toolbar a { font-size: 14px; padding: 7px 14px; margin: 0 3px; border: 1px solid #1f6f5c; background: #1f6f5c; color: #fff; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .toolbar a.alt { background: #fff; color: #1f6f5c; }
        @media print { body { background: #fff; } .sheet { margin: 0; box-shadow: none; width: auto; min-height: 0; padding: 0; } .toolbar { display: none !important; } }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
    <a class="alt" href="javascript:history.length > 1 ? history.back() : window.close()">Retour</a>
</div>
<div class="sheet">@yield('content')</div>
</body>
</html>
