@extends('layouts.admin')
@section('title', 'Bar – historique des commandes')
@section('actions')@include('admin.bar._navigation')@endsection
@section('content')
@php $hasFilter = filled(request('date')) || filled(request('statut')); @endphp

<style>
    .bo { --bo-line: var(--tblr-border-color, #e6e7e9); --bo-muted: var(--tblr-secondary, #667382);
          --bo-surface: var(--tblr-bg-surface, #fff); --bo-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
          --bo-gap: clamp(.8rem, .55rem + 1vw, 1.4rem); }
    .bo .card { margin: 0; }

    .bo-filters { display: grid; gap: .75rem; align-items: end; grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr)); padding: 1rem; margin-bottom: var(--bo-gap); background: var(--bo-surface); border: 1px solid var(--bo-line); border-radius: 12px; }
    .bo-filters .form-label { font-size: .8rem; font-weight: 600; color: var(--bo-muted); margin-bottom: .3rem; }
    .bo-filters-actions { display: flex; gap: .5rem; }
    .bo-filters-actions .btn:first-child { flex: 1; }

    .bo-table { container-type: inline-size; container-name: bo-table; }
    .bo-table table { margin: 0; }
    .bo-num { font-weight: 700; }
    .bo-items { display: flex; flex-wrap: wrap; gap: .3rem; }
    .bo-item { display: inline-flex; align-items: baseline; gap: .3rem; padding: .15rem .55rem; border-radius: 99px; background: var(--bo-alt); font-size: .8rem; line-height: 1.4; }
    .bo-item b { font-variant-numeric: tabular-nums; }
    .bo-mode { display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap; }
    .bo-total { font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .bo-reason { margin-top: .3rem; font-size: .8rem; color: var(--bo-muted); max-width: 26ch; }
    tr.bo-cancelled td { color: var(--bo-muted); }
    tr.bo-cancelled .bo-total { text-decoration: line-through; }
    .bo-actions { display: inline-flex; gap: .4rem; justify-content: flex-end; white-space: nowrap; }
    .bo-actions form { margin: 0; }

    .bo-empty { text-align: center; color: var(--bo-muted); padding: 3rem 1rem !important; }
    .bo-empty i { display: block; font-size: 2.2rem; margin-bottom: .5rem; opacity: .6; }

    @container bo-table (max-width: 760px) {
        .bo-table thead { display: none; }
        .bo-table table, .bo-table tbody, .bo-table tr, .bo-table td { display: block; width: 100%; }
        .bo-table tbody tr { width: auto; margin: .7rem; padding: .1rem .95rem .6rem; border: 1px solid var(--bo-line); border-radius: 12px; background: var(--bo-surface); }
        .bo-table td { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .5rem 0 !important; border: 0 !important; border-bottom: 1px dashed var(--bo-line) !important; text-align: right; }
        .bo-table td::before { content: attr(data-label); flex-shrink: 0; text-align: left; font-size: .78rem; font-weight: 600; color: var(--bo-muted); }
        .bo-table td.bo-cell-main { justify-content: space-between; text-align: left; padding-top: .8rem !important; }
        .bo-table td.bo-cell-main::before, .bo-table td.bo-cell-act::before { display: none; }
        .bo-table td.bo-cell-items { align-items: flex-start; }
        .bo-items { justify-content: flex-end; }
        .bo-table td.bo-cell-act { border-bottom: 0 !important; padding-top: .7rem !important; }
        .bo-actions { width: 100%; }
        .bo-actions > *, .bo-actions form, .bo-actions .btn { flex: 1; width: 100%; }
        .bo-actions .btn { min-height: 42px; }
        .bo-reason { max-width: none; text-align: right; }
        .bo-table tbody tr.bo-empty-row { margin: 0; padding: 0; border: 0; border-radius: 0; }
        .bo-table tr.bo-empty-row td { display: block; border: 0 !important; }
        .bo-table tr.bo-empty-row td::before { display: none; }
    }
    @media (max-width: 575.98px) { .bo .form-control, .bo .form-select { font-size: 16px; min-height: 44px; } }
</style>

<div class="bo">

    {{-- Filtres --}}
    <form class="bo-filters" method="GET" aria-label="Filtrer les commandes">
        <div><label class="form-label" for="bo-date">Date</label><input id="bo-date" type="date" name="date" class="form-control" value="{{ request('date') }}"></div>
        <div><label class="form-label" for="bo-statut">Statut</label><select id="bo-statut" name="statut" class="form-select"><option value="">Tous</option><option value="completed" @selected(request('statut') === 'completed')>Validées</option><option value="cancelled" @selected(request('statut') === 'cancelled')>Annulées</option></select></div>
        <div class="bo-filters-actions">
            <button class="btn btn-primary"><i class="ti ti-filter me-1"></i>Filtrer</button>
            @if($hasFilter)<a href="{{ request()->url() }}" class="btn" title="Réinitialiser" aria-label="Réinitialiser les filtres"><i class="ti ti-x"></i></a>@endif
        </div>
    </form>

    <div class="card">
        <div class="bo-table">
            <table class="table card-table table-vcenter">
                <thead><tr><th scope="col">N°</th><th scope="col">Date</th><th scope="col">Articles</th><th scope="col">Mode</th><th scope="col" class="text-end">Total</th><th scope="col">Statut</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                @forelse($orders as $o)
                    <tr class="{{ $o->status === 'cancelled' ? 'bo-cancelled' : '' }}">
                        <td class="bo-cell-main" data-label="N°"><div><span class="bo-num">{{ $o->number }}</span><div class="small text-secondary">{{ $o->creator?->name }}</div></div></td>
                        <td data-label="Date" class="text-nowrap">{{ $o->created_at->format('d/m H:i') }}</td>
                        <td class="bo-cell-items" data-label="Articles">
                            <div class="bo-items">@foreach($o->items as $i)<span class="bo-item"><b>{{ $i->qty }}×</b>{{ $i->name }}</span>@endforeach</div>
                        </td>
                        <td data-label="Mode"><span class="bo-mode">@if($o->mode === 'charged_to_stay')<i class="ti ti-bed"></i>@else<i class="ti ti-cash"></i>@endif{{ $o->mode === 'charged_to_stay' ? 'Chambre ' . $o->stay?->room?->number : 'Payée' }}</span></td>
                        <td class="text-end" data-label="Total"><span class="bo-total">@money($o->total)</span></td>
                        <td data-label="Statut"><div>{!! $o->status === 'completed' ? '<span class="badge bg-green-lt">Validée</span>' : '<span class="badge bg-red-lt">Annulée</span>' !!}@if($o->cancel_reason)<div class="bo-reason">{{ $o->cancel_reason }}</div>@endif</div></td>
                        <td class="text-end bo-cell-act" data-label="Actions">
                            <div class="bo-actions">
                                <a href="{{ route('admin.bar.orders.ticket', $o) }}" target="_blank" class="btn btn-sm" title="Imprimer le ticket" aria-label="Imprimer le ticket {{ $o->number }}"><i class="ti ti-printer"></i></a>
                                @can('bar.manage')@if($o->status === 'completed')<form method="POST" action="{{ route('admin.bar.orders.cancel', $o) }}" class="d-inline" data-confirm="Annuler cette commande ? Le stock sera remis et la consommation retirée du compte." data-title="Annulation" data-reason data-danger>@csrf<button class="btn btn-sm btn-outline-danger">Annuler</button></form>@endif @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="bo-empty-row"><td colspan="7" class="bo-empty"><i class="ti ti-receipt-off"></i>Aucune commande.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $orders->links() }}</div>
    </div>
</div>
@endsection