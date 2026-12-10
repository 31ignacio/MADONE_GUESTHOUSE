@extends('layouts.admin')
@section('title', 'Factures')

@section('content')
@php
    // Indicateurs (requêtes légères, indépendantes de la pagination)
    $stats = \App\Models\Invoice::query()->selectRaw('type, status, COUNT(*) as c')->groupBy('type', 'status')->get();
    $nInvoices = (int) $stats->where('type', 'invoice')->sum('c');
    $nCredit = (int) $stats->where('type', 'credit_note')->sum('c');
    $nVoid = (int) $stats->where('type', 'invoice')->where('status', 'void')->sum('c');
    $monthQ = \App\Models\Invoice::query()->where('type', 'invoice')->where('status', 'issued')->whereBetween('issued_at', [now()->startOfMonth(), now()->endOfMonth()]);
    $monthCount = (int) (clone $monthQ)->count();
    $monthTotal = (int) round((float) (clone $monthQ)->sum('total'));

    $current = (string) request('type', '');
    $keep = request()->only(['q']);
    $tabs = ['' => ['Tout', $nInvoices + $nCredit], 'invoice' => ['Factures', $nInvoices], 'credit_note' => ['Avoirs', $nCredit]];
    $filtered = trim((string) request('q')) !== '' || $current !== '';
    $initials = fn ($c) => mb_strtoupper(mb_substr((string) $c->first_name, 0, 1) . mb_substr((string) $c->last_name, 0, 1));
@endphp

<style>
    .iv-kpi { display: flex; align-items: center; gap: 1rem; }
    .iv-kpi .ic { width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; flex: 0 0 auto; background: #e6f0ef; color: #165450; }
    .iv-kpi .ic.warn { background: #fff1d6; color: #8a5a00; }
    .iv-kpi .ic.blue { background: #e7effa; color: #1f4a77; }
    .iv-kpi .lbl { font-size: .7rem; letter-spacing: .09em; text-transform: uppercase; color: #8a9894; font-weight: 700; }
    .iv-kpi .val { font-size: 1.5rem; font-weight: 800; line-height: 1.15; color: #165450; letter-spacing: -.01em; }
    .iv-kpi .sub { font-size: .82rem; color: #6b7a76; }

    .iv-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; }
    .iv-tab { display: inline-flex; align-items: center; gap: .5rem; padding: .45rem .95rem; border-radius: 999px; border: 1px solid #dbe3e1; background: #fff; color: #33403d; font-size: .86rem; font-weight: 600; text-decoration: none; white-space: nowrap; transition: border-color .15s; }
    .iv-tab:hover { border-color: #165450; color: #165450; }
    .iv-tab .n { min-width: 1.5rem; padding: .05rem .45rem; border-radius: 999px; background: #eef2f1; color: #56635f; font-size: .74rem; text-align: center; }
    .iv-tab.on { background: #165450; border-color: #165450; color: #fff; }
    .iv-tab.on .n { background: rgba(255,255,255,.2); color: #fff; }

    .iv-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin: 1rem 0; }
    .iv-search { position: relative; flex: 1 1 280px; max-width: 460px; }
    .iv-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #8a9894; }
    .iv-search input { padding-left: 2.4rem; }

    .iv-table thead th { font-size: .7rem; letter-spacing: .07em; text-transform: uppercase; color: #6b7a76; background: #f7f9f8; white-space: nowrap; }
    .iv-table tbody tr { transition: background .12s; }
    .iv-table tbody tr:hover { background: #f7faf9; }
    .iv-table tbody tr.is-void { background: #fcf6f6; }
    .iv-num { font-weight: 800; color: #165450; text-decoration: none; letter-spacing: .01em; font-variant-numeric: tabular-nums; }
    .iv-num:hover { text-decoration: underline; }
    .iv-avatar { width: 34px; height: 34px; border-radius: 50%; background: #e6f0ef; color: #165450; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .iv-amount { font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .iv-amount.neg { color: #d9480f; }
    .iv-amount.void { text-decoration: line-through; color: #8a9894; }

    .iv-card { display: block; padding: 1rem; border-bottom: 1px solid #e6ebea; color: inherit; text-decoration: none; }
    .iv-card:last-child { border-bottom: 0; }
    .iv-card:hover { background: #f7faf9; color: inherit; }
    .iv-card.is-void { background: #fcf6f6; }
    .iv-card-top, .iv-card-foot { display: flex; justify-content: space-between; align-items: center; gap: .75rem; }
    .iv-card-mid { display: flex; align-items: center; gap: .65rem; margin: .7rem 0; }

    .iv-empty { text-align: center; padding: 3.5rem 1rem; color: #6b7a76; }
    .iv-empty i { font-size: 2.6rem; color: #b5c4c0; display: block; margin-bottom: .5rem; }
</style>

{{-- ───────── Indicateurs ───────── --}}
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-4"><div class="card"><div class="card-body iv-kpi">
        <span class="ic"><i class="ti ti-receipt-2"></i></span>
        <div><div class="lbl">Facturé ce mois</div><div class="val">@money($monthTotal)</div><div class="sub">{{ $monthCount }} facture{{ $monthCount > 1 ? 's' : '' }} émise{{ $monthCount > 1 ? 's' : '' }}</div></div>
    </div></div></div>
    <div class="col-sm-6 col-lg-4"><div class="card"><div class="card-body iv-kpi">
        <span class="ic blue"><i class="ti ti-file-invoice"></i></span>
        <div><div class="lbl">Factures au total</div><div class="val">{{ $nInvoices }}</div><div class="sub">depuis l'ouverture</div></div>
    </div></div></div>
    <div class="col-sm-12 col-lg-4"><div class="card"><div class="card-body iv-kpi">
        <span class="ic warn"><i class="ti ti-receipt-refund"></i></span>
        <div><div class="lbl">Avoirs &amp; annulations</div><div class="val">{{ $nCredit }}</div><div class="sub">{{ $nVoid }} facture{{ $nVoid > 1 ? 's' : '' }} annulée{{ $nVoid > 1 ? 's' : '' }}</div></div>
    </div></div></div>
</div>

{{-- ───────── Onglets + recherche ───────── --}}
<nav class="iv-tabs" aria-label="Filtrer par type">
    @foreach($tabs as $key => [$label, $n])
        <a href="{{ route('admin.invoices', $key === '' ? $keep : $keep + ['type' => $key]) }}" class="iv-tab {{ $current === (string) $key ? 'on' : '' }}">{{ $label }} <span class="n">{{ $n }}</span></a>
    @endforeach
</nav>

<form class="iv-bar" method="GET" action="{{ route('admin.invoices') }}">
    <input type="hidden" name="type" value="{{ $current }}">
    <div class="iv-search">
        <i class="ti ti-search"></i>
        <input name="q" class="form-control" placeholder="N° de facture ou nom du client…" value="{{ request('q') }}" autocomplete="off">
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary"><i class="ti ti-filter me-1"></i>Filtrer</button>
        @if($filtered)<a href="{{ route('admin.invoices') }}" class="btn" title="Réinitialiser"><i class="ti ti-x"></i></a>@endif
    </div>
</form>

{{-- ───────── Liste ───────── --}}
<div class="card">
    @if($invoices->count())

        {{-- Ordinateur / tablette --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-vcenter card-table iv-table">
                <thead><tr><th>Numéro</th><th>Date</th><th>Client</th><th>Séjour</th><th class="text-end">Total</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                @foreach($invoices as $i)
                    @php $credit = $i->type === 'credit_note'; $void = $i->status === 'void'; @endphp
                    <tr class="{{ $void ? 'is-void' : '' }}">
                        <td>
                            <a href="{{ route('admin.invoices.show', $i) }}" class="iv-num">{{ $i->number }}</a>
                            @if($credit)<span class="badge bg-orange-lt ms-1">Avoir</span>@endif
                        </td>
                        <td>{{ $i->issued_at->format('d/m/Y') }}<div class="small text-secondary">{{ $i->issued_at->format('H\hi') }}</div></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="iv-avatar">{{ $initials($i->customer) }}</span>
                                <span class="fw-semibold">{{ $i->customer->full_name }}</span>
                            </div>
                        </td>
                        <td>@if($i->stay)<a href="{{ route('admin.stays.show', $i->stay) }}" class="small text-secondary">{{ $i->stay->code }}</a>@else<span class="text-secondary">—</span>@endif</td>
                        <td class="text-end"><span class="iv-amount {{ $credit ? 'neg' : '' }} {{ $void ? 'void' : '' }}">@money($i->total)</span></td>
                        <td>
                            @if($void)<span class="badge bg-red-lt">Annulée</span>
                            @elseif($credit)<span class="badge bg-orange-lt">Avoir émis</span>
                            @else<span class="badge bg-green-lt">Émise</span>@endif
                        </td>
                        <td class="text-end"><a href="{{ route('admin.invoices.show', $i) }}" class="btn btn-sm">Ouvrir</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <div class="d-md-none">
            @foreach($invoices as $i)
                @php $credit = $i->type === 'credit_note'; $void = $i->status === 'void'; @endphp
                <a href="{{ route('admin.invoices.show', $i) }}" class="iv-card {{ $void ? 'is-void' : '' }}">
                    <div class="iv-card-top">
                        <div><span class="iv-num">{{ $i->number }}</span>@if($credit)<span class="badge bg-orange-lt ms-1">Avoir</span>@endif</div>
                        @if($void)<span class="badge bg-red-lt">Annulée</span>@elseif($credit)<span class="badge bg-orange-lt">Avoir émis</span>@else<span class="badge bg-green-lt">Émise</span>@endif
                    </div>
                    <div class="iv-card-mid">
                        <span class="iv-avatar">{{ $initials($i->customer) }}</span>
                        <div class="lh-sm"><div class="fw-semibold">{{ $i->customer->full_name }}</div>@if($i->stay)<div class="small text-secondary">Séjour {{ $i->stay->code }}</div>@endif</div>
                    </div>
                    <div class="iv-card-foot">
                        <span class="small text-secondary">{{ $i->issued_at->format('d/m/Y à H\hi') }}</span>
                        <span class="iv-amount {{ $credit ? 'neg' : '' }} {{ $void ? 'void' : '' }}">@money($i->total)</span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-secondary">{{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} sur {{ $invoices->total() }} document{{ $invoices->total() > 1 ? 's' : '' }}</div>
            {{ $invoices->links() }}
        </div>

    @else
        <div class="iv-empty">
            <i class="ti ti-file-off"></i>
            <div class="fw-semibold mb-1">Aucune facture{{ $filtered ? ' ne correspond à votre recherche' : '' }}</div>
            <div class="small mb-3">{{ $filtered ? 'Essayez un autre numéro ou retirez un filtre.' : 'Les factures sont émises automatiquement au départ des clients.' }}</div>
            @if($filtered)<a href="{{ route('admin.invoices') }}" class="btn">Réinitialiser les filtres</a>@endif
        </div>
    @endif
</div>
@endsection