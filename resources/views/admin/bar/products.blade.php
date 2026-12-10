@extends('layouts.admin')
@section('title', 'Bar – produits & stock')
@section('actions')
    @include('admin.bar._navigation')
    <button class="btn" data-bs-toggle="modal" data-bs-target="#cat-new">Nouvelle catégorie</button>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#p-new"><i class="ti ti-plus me-1"></i>Nouveau produit</button>
@endsection
@section('content')
@php
    $list = $products instanceof \Illuminate\Pagination\AbstractPaginator ? $products->getCollection() : collect($products);
    $nbTotal = $list->count();
    $nbLow = $list->filter(fn ($p) => $p->is_active && $p->isLow())->count();
    $nbInactive = $list->filter(fn ($p) => ! $p->is_active)->count();
@endphp

<style>
    .bp { --bp-line: var(--tblr-border-color, #e6e7e9); --bp-muted: var(--tblr-secondary, #667382);
          --bp-surface: var(--tblr-bg-surface, #fff); --bp-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
          --bp-gap: clamp(.8rem, .55rem + 1vw, 1.4rem); }
    .bp .card { margin: 0; }

    .bp-stats { display: grid; gap: var(--bp-gap); margin-bottom: var(--bp-gap); grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr)); }
    .bp-stat { display: flex; align-items: center; gap: .85rem; padding: .85rem 1rem; background: var(--bp-surface); border: 1px solid var(--bp-line); border-radius: 12px; }
    .bp-stat-ico { width: 42px; aspect-ratio: 1; border-radius: 11px; display: grid; place-items: center; font-size: 1.2rem; flex-shrink: 0; background: color-mix(in srgb, var(--c) 14%, transparent); color: var(--c); }
    .bp-stat-val { font-size: 1.5rem; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .bp-stat-lbl { font-size: .82rem; color: var(--bp-muted); }

    .bp-tools { display: flex; flex-wrap: wrap; gap: .6rem; padding: .85rem 1rem; border-bottom: 1px solid var(--bp-line); }
    .bp-tools .search { flex: 1 1 220px; min-width: 0; }
    .bp-tools .form-select { flex: 0 1 220px; }
    .bp-count { padding: .55rem 1rem; border-top: 1px solid var(--bp-line); font-size: .85rem; color: var(--bp-muted); }

    .bp-table { container-type: inline-size; container-name: bp-table; }
    .bp-table table { margin: 0; }
    .bp-name { font-weight: 600; }
    .bp-stock { display: inline-flex; flex-direction: column; align-items: flex-end; gap: .3rem; min-width: 84px; }
    .bp-meter { width: 84px; height: 5px; border-radius: 99px; background: var(--bp-alt); overflow: hidden; }
    .bp-meter i { display: block; height: 100%; border-radius: 99px; background: #2fb344; }
    .bp-meter.low i { background: #d63939; }
    tr.bp-off td { color: var(--bp-muted); }
    tr[hidden] { display: none; }
    .bp-empty { display: none; padding: 2.5rem 1rem; text-align: center; color: var(--bp-muted); }

    @container bp-table (max-width: 640px) {
        .bp-table thead { display: none; }
        .bp-table table, .bp-table tbody, .bp-table tr, .bp-table td { display: block; width: 100%; }
        .bp-table tbody tr { margin: .7rem; width: auto; padding: .1rem .95rem .6rem; border: 1px solid var(--bp-line); border-radius: 12px; }
        .bp-table td { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .5rem 0 !important; border: 0 !important; border-bottom: 1px dashed var(--bp-line) !important; text-align: right; }
        .bp-table td::before { content: attr(data-label); flex-shrink: 0; text-align: left; font-size: .78rem; font-weight: 600; color: var(--bp-muted); }
        .bp-table td.bp-cell-main { justify-content: flex-start; text-align: left; padding-top: .8rem !important; }
        .bp-table td.bp-cell-main::before, .bp-table td.bp-cell-act::before { display: none; }
        .bp-table td.bp-cell-act { border-bottom: 0 !important; padding-top: .7rem !important; }
        .bp-table td.bp-cell-act .btn { width: 100%; min-height: 42px; }
        .bp-stock { align-items: flex-end; }
    }

    /* Fenêtres modales */
    .bp-modal .modal-header { border-bottom: 1px solid var(--bp-line); }
    .bp-modal .form-label { font-size: .85rem; font-weight: 600; margin-bottom: .3rem; }
    .bp-sec { font-weight: 700; margin: 0 0 .75rem; display: flex; align-items: center; gap: .5rem; }
    .bp-sec i { color: var(--bp-muted); }
    .bp-box { padding: 1rem; border: 1px solid var(--bp-line); border-radius: 10px; background: var(--bp-alt); }
    .bp-stock-now { margin-left: auto; font-weight: 700; font-size: .9rem; padding: .15rem .6rem; border-radius: 99px; background: var(--bp-surface); border: 1px solid var(--bp-line); }
    @media (max-width: 575.98px) { .bp .form-control, .bp .form-select, .bp-modal .form-control, .bp-modal .form-select { font-size: 16px; min-height: 44px; } }
</style>

<div class="bp">

    {{-- Aperçu --}}
    <section class="bp-stats" aria-label="Aperçu du stock">
        <div class="bp-stat" style="--c:#206bc4"><span class="bp-stat-ico"><i class="ti ti-glass-full"></i></span><div><div class="bp-stat-val">{{ $nbTotal }}</div><div class="bp-stat-lbl">Produits</div></div></div>
        <div class="bp-stat" style="--c:{{ $nbLow ? '#d63939' : '#2fb344' }}"><span class="bp-stat-ico"><i class="ti ti-alert-triangle"></i></span><div><div class="bp-stat-val">{{ $nbLow }}</div><div class="bp-stat-lbl">Sous le seuil d'alerte</div></div></div>
        <div class="bp-stat" style="--c:#8a94a3"><span class="bp-stat-ico"><i class="ti ti-eye-off"></i></span><div><div class="bp-stat-val">{{ $nbInactive }}</div><div class="bp-stat-lbl">Inactifs</div></div></div>
    </section>

    <div class="card">
        <div class="bp-tools">
            <input type="search" class="form-control search" id="bpSearch" placeholder="Rechercher un produit…" aria-label="Rechercher un produit" autocomplete="off">
            <select class="form-select" id="bpCat" aria-label="Filtrer par catégorie">
                <option value="">Toutes les catégories</option>
                @foreach($categories as $c)<option value="{{ $c->name }}">{{ $c->name }}</option>@endforeach
            </select>
            <label class="form-check form-switch m-0 d-flex align-items-center gap-2">
                <input class="form-check-input" type="checkbox" id="bpLow"><span class="form-check-label">Stock bas uniquement</span>
            </label>
        </div>

        <div class="bp-table">
            <table class="table card-table table-vcenter" id="bpTable">
                <thead><tr><th scope="col">Produit</th><th scope="col">Catégorie</th><th scope="col" class="text-end">Prix</th><th scope="col" class="text-end">Stock</th><th scope="col">Seuil</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                @foreach($products as $p)
                    @php $low = $p->isLow(); $ratio = $p->alert_threshold > 0 ? min(100, (int) round($p->stock_qty / ($p->alert_threshold * 3) * 100)) : ($p->stock_qty > 0 ? 100 : 0); @endphp
                    <tr class="{{ !$p->is_active ? 'bp-off' : '' }}" data-name="{{ mb_strtolower($p->name) }}" data-cat="{{ $p->category->name }}" data-low="{{ $low ? 1 : 0 }}">
                        <td class="bp-cell-main" data-label="Produit"><span class="bp-name">{{ $p->name }}</span> @if(!$p->is_active)<span class="badge bg-secondary-lt">inactif</span>@endif</td>
                        <td data-label="Catégorie">{{ $p->category->name }}</td>
                        <td class="text-end" data-label="Prix">@money($p->price)</td>
                        <td class="text-end" data-label="Stock">
                            <span class="bp-stock">
                                <span class="badge {{ $low ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $p->stock_qty }}</span>
                                <span class="bp-meter {{ $low ? 'low' : '' }}" aria-hidden="true"><i style="width: {{ max(4, $ratio) }}%"></i></span>
                            </span>
                        </td>
                        <td data-label="Seuil">{{ $p->alert_threshold }}</td>
                        <td class="text-end bp-cell-act" data-label="Actions"><button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#p-{{ $p->id }}">Gérer</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="bp-empty" id="bpEmpty">Aucun produit ne correspond à votre recherche.</div>
        </div>
        <div class="bp-count"><span id="bpShown">{{ $nbTotal }}</span> produit(s) affiché(s)</div>
    </div>
</div>

{{-- ═══════ Fenêtres de gestion d'un produit ═══════ --}}
@foreach($products as $p)
<div class="modal fade bp-modal" id="p-{{ $p->id }}" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">{{ $p->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
    <div class="modal-body">
        <div class="bp-sec"><i class="ti ti-edit"></i>Informations</div>
        <form method="POST" action="{{ route('admin.bar.products.update', $p) }}" class="row g-2 mb-3">@csrf @method('PUT')
            <div class="col-12"><label class="form-label" for="pn-{{ $p->id }}">Nom</label><input id="pn-{{ $p->id }}" name="name" class="form-control" value="{{ $p->name }}" required></div>
            <div class="col-md-5"><label class="form-label" for="pc-{{ $p->id }}">Catégorie</label><select id="pc-{{ $p->id }}" name="bar_category_id" class="form-select">@foreach($categories as $c)<option value="{{ $c->id }}" @selected($p->bar_category_id == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-6 col-md-3"><label class="form-label" for="pp-{{ $p->id }}">Prix</label><input id="pp-{{ $p->id }}" name="price" type="number" min="0" class="form-control" value="{{ (int) $p->price }}" required></div>
            <div class="col-6 col-md-4"><label class="form-label" for="pt-{{ $p->id }}">Seuil d'alerte</label><input id="pt-{{ $p->id }}" name="alert_threshold" type="number" min="0" class="form-control" value="{{ $p->alert_threshold }}" title="Seuil d'alerte" required></div>
            <div class="col-8"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($p->is_active)><span class="form-check-label">Actif</span></label></div>
            <div class="col-4 text-end"><button class="btn btn-primary btn-sm">Enregistrer</button></div></form>

        <div class="bp-box">
            <div class="bp-sec"><i class="ti ti-packages"></i>Mouvement de stock <span class="bp-stock-now">actuel : {{ $p->stock_qty }}</span></div>
            <form method="POST" action="{{ route('admin.bar.products.stock', $p) }}" class="row g-2">@csrf
                <div class="col-12 col-sm-5"><label class="form-label" for="st-{{ $p->id }}">Type</label><select id="st-{{ $p->id }}" name="type" class="form-select"><option value="in">Entrée</option><option value="out">Sortie (perte/casse)</option><option value="adjust">Inventaire (nouveau total)</option></select></div>
                <div class="col-6 col-sm-3"><label class="form-label" for="sq-{{ $p->id }}">Quantité</label><input id="sq-{{ $p->id }}" name="qty" type="number" min="0" class="form-control" required></div>
                <div class="col-6 col-sm-4 d-flex align-items-end"><button class="btn btn-outline-primary w-100">Appliquer</button></div>
                <div class="col-12"><label class="form-label" for="sr-{{ $p->id }}">Motif / fournisseur</label><input id="sr-{{ $p->id }}" name="reason" class="form-control" placeholder="Motif / fournisseur"></div></form>
        </div>
    </div></div></div></div>
@endforeach

{{-- ═══════ Nouveau produit ═══════ --}}
<div class="modal fade bp-modal" id="p-new" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down"><form method="POST" action="{{ route('admin.bar.products.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Nouveau produit</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
    <div class="modal-body row g-2"><div class="col-12"><label class="form-label" for="pnew-name">Nom</label><input id="pnew-name" name="name" class="form-control" placeholder="Nom" required></div>
        <div class="col-md-6"><label class="form-label" for="pnew-cat">Catégorie</label><select id="pnew-cat" name="bar_category_id" class="form-select" required>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="pnew-price">Prix de vente</label><input id="pnew-price" name="price" type="number" min="0" class="form-control" placeholder="Prix de vente" required></div>
        <div class="col-md-6"><label class="form-label" for="pnew-stock">Stock initial</label><input id="pnew-stock" name="initial_stock" type="number" min="0" class="form-control" placeholder="Stock initial"></div><div class="col-md-6"><label class="form-label" for="pnew-thr">Seuil d'alerte</label><input id="pnew-thr" name="alert_threshold" type="number" min="0" value="5" class="form-control" placeholder="Seuil d'alerte" required></div></div>
    <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Créer</button></div></form></div></div>

{{-- ═══════ Nouvelle catégorie ═══════ --}}
<div class="modal fade bp-modal" id="cat-new" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-sm modal-dialog-centered"><form method="POST" action="{{ route('admin.bar.categories.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Nouvelle catégorie</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
    <div class="modal-body"><label class="form-label" for="cat-name">Nom de la catégorie</label><input id="cat-name" name="name" class="form-control" placeholder="Ex. Softs, Bières…" required></div><div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Créer</button></div></form></div></div>

<script>
(function () {
    var rows = [].slice.call(document.querySelectorAll('#bpTable tbody tr'));
    var q = document.getElementById('bpSearch'), cat = document.getElementById('bpCat'), low = document.getElementById('bpLow');
    var shown = document.getElementById('bpShown'), empty = document.getElementById('bpEmpty');
    function apply() {
        var term = q.value.trim().toLowerCase(), c = cat.value, onlyLow = low.checked, n = 0;
        rows.forEach(function (r) {
            var ok = (!term || r.dataset.name.indexOf(term) !== -1) && (!c || r.dataset.cat === c) && (!onlyLow || r.dataset.low === '1');
            r.hidden = !ok; if (ok) n++;
        });
        shown.textContent = n; empty.style.display = n ? 'none' : 'block';
    }
    q.addEventListener('input', apply); cat.addEventListener('change', apply); low.addEventListener('change', apply);
})();
</script>
@endsection