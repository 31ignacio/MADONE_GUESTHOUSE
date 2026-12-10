@extends('layouts.admin')
@section('title', 'Bar – mouvements de stock')
@section('actions')@include('admin.bar._navigation')@endsection
@section('content')
@php
    $typeLabels = ['in' => 'Entrée', 'out' => 'Sortie', 'sale' => 'Vente', 'sale_cancel' => 'Annulation vente', 'adjust' => 'Inventaire'];
    $typeTones  = ['in' => 'green', 'out' => 'orange', 'sale' => 'blue', 'sale_cancel' => 'purple', 'adjust' => 'secondary'];
    $typeIcons  = ['in' => 'ti-arrow-down-left', 'out' => 'ti-arrow-up-right', 'sale' => 'ti-shopping-cart', 'sale_cancel' => 'ti-arrow-back-up', 'adjust' => 'ti-clipboard-check'];
    $hasFilter  = filled(request('produit'));
@endphp

<style>
    .bm { --bm-line: var(--tblr-border-color, #e6e7e9); --bm-muted: var(--tblr-secondary, #667382);
          --bm-surface: var(--tblr-bg-surface, #fff); --bm-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
          --bm-gap: clamp(.8rem, .55rem + 1vw, 1.4rem); }
    .bm .card { margin: 0; }

    .bm-filter { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; padding: 1rem; margin-bottom: var(--bm-gap); background: var(--bm-surface); border: 1px solid var(--bm-line); border-radius: 12px; }
    .bm-filter > div { flex: 1 1 260px; max-width: 360px; }
    .bm-filter .form-label { font-size: .8rem; font-weight: 600; color: var(--bm-muted); margin-bottom: .3rem; }
    @media (max-width: 575.98px) { .bm-filter > div { max-width: none; } .bm .form-select { font-size: 16px; min-height: 44px; } }

    .bm-table { container-type: inline-size; container-name: bm-table; }
    .bm-table table { margin: 0; }
    .bm-prod { font-weight: 600; }
    .bm-type { display: inline-flex; align-items: center; gap: .4rem; }
    .bm-qty { display: inline-flex; align-items: center; gap: .3rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .bm-bal { font-variant-numeric: tabular-nums; font-weight: 600; }
    .bm-date { white-space: nowrap; }
    .bm-reason { max-width: 30ch; color: var(--bm-muted); }
    .bm-empty { text-align: center; color: var(--bm-muted); padding: 3rem 1rem !important; }
    .bm-empty i { display: block; font-size: 2.2rem; margin-bottom: .5rem; opacity: .6; }

    @container bm-table (max-width: 760px) {
        .bm-table thead { display: none; }
        .bm-table table, .bm-table tbody, .bm-table tr, .bm-table td { display: block; width: 100%; }
        .bm-table tbody tr { width: auto; margin: .7rem; padding: .1rem .95rem .5rem; border: 1px solid var(--bm-line); border-radius: 12px; background: var(--bm-surface); }
        .bm-table td { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .5rem 0 !important; border: 0 !important; border-bottom: 1px dashed var(--bm-line) !important; text-align: right; }
        .bm-table td:last-child { border-bottom: 0 !important; }
        .bm-table td::before { content: attr(data-label); flex-shrink: 0; text-align: left; font-size: .78rem; font-weight: 600; color: var(--bm-muted); }
        .bm-table td.bm-cell-main { justify-content: space-between; text-align: left; padding-top: .8rem !important; }
        .bm-table td.bm-cell-main::before { display: none; }
        .bm-reason { max-width: none; }
        .bm-table tbody tr.bm-empty-row { margin: 0; padding: 0; border: 0; border-radius: 0; }
        .bm-table tr.bm-empty-row td { display: block; border: 0 !important; }
        .bm-table tr.bm-empty-row td::before { display: none; }
    }
</style>

<div class="bm">

    {{-- Filtre --}}
    <form class="bm-filter" method="GET" aria-label="Filtrer les mouvements">
        <div>
            <label class="form-label" for="bm-produit">Produit</label>
            <select id="bm-produit" name="produit" class="form-select" onchange="this.form.submit()"><option value="">Tous les produits</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('produit') == $p->id)>{{ $p->name }}</option>@endforeach</select>
        </div>
        @if($hasFilter)<a href="{{ request()->url() }}" class="btn"><i class="ti ti-x me-1"></i>Réinitialiser</a>@endif
    </form>

    <div class="card">
        <div class="bm-table">
            <table class="table card-table table-vcenter">
                <thead><tr><th scope="col">Date</th><th scope="col">Produit</th><th scope="col">Type</th><th scope="col" class="text-end">Quantité</th><th scope="col" class="text-end">Solde</th><th scope="col">Motif</th><th scope="col">Par</th></tr></thead>
                <tbody>
                @forelse($movements as $m)
                    @php $tone = $typeTones[$m->type] ?? 'secondary'; @endphp
                    <tr>
                        <td class="bm-cell-main bm-date" data-label="Date">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td data-label="Produit"><span class="bm-prod">{{ $m->product->name }}</span></td>
                        <td data-label="Type"><span class="badge bg-{{ $tone }}-lt bm-type"><i class="ti {{ $typeIcons[$m->type] ?? 'ti-arrows-exchange' }}"></i>{{ $typeLabels[$m->type] ?? $m->type }}</span></td>
                        <td class="text-end {{ $m->qty < 0 ? 'text-danger' : 'text-success' }}" data-label="Quantité"><span class="bm-qty">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</span></td>
                        <td class="text-end" data-label="Solde"><span class="bm-bal">{{ $m->balance_after }}</span></td>
                        <td class="small" data-label="Motif"><span class="bm-reason">{{ $m->reason }}</span></td>
                        <td class="small" data-label="Par">{{ $m->user?->name }}</td>
                    </tr>
                @empty
                    <tr class="bm-empty-row"><td colspan="7" class="bm-empty"><i class="ti ti-packages"></i>Aucun mouvement de stock.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $movements->links() }}</div>
    </div>
</div>
@endsection