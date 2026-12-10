@extends('layouts.admin')
@section('title', 'Bar – prise de commande')
@section('actions')
    @include('admin.bar._navigation')
@endsection
@section('content')

<style>
    .pos { --pos-line: var(--tblr-border-color, #e6e7e9); --pos-muted: var(--tblr-secondary, #667382);
           --pos-surface: var(--tblr-bg-surface, #fff); --pos-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
           --pos-accent: var(--tblr-primary, #206bc4); --pos-gap: clamp(.75rem, .5rem + 1vw, 1.25rem); }

    .pos-layout { display: grid; gap: var(--pos-gap); grid-template-columns: minmax(0, 1fr); align-items: start; }
    @media (min-width: 992px) { .pos-layout { grid-template-columns: minmax(0, 1fr) 380px; } }

    /* Recherche + catégories */
    .pos-tools { position: sticky; top: 0; z-index: 4; padding: .6rem 0 .75rem; margin-top: -.25rem; background: var(--tblr-body-bg, #f6f8fb); }
    #pos-search { min-height: 46px; border-radius: 12px; }
    .pos-chips { display: flex; gap: .4rem; margin-top: .6rem; overflow-x: auto; scrollbar-width: none; padding-bottom: .15rem; }
    .pos-chips::-webkit-scrollbar { display: none; }
    .pos-chips a { flex-shrink: 0; padding: .35rem .85rem; border-radius: 999px; border: 1px solid var(--pos-line); background: var(--pos-surface); color: inherit; font-size: .85rem; font-weight: 600; text-decoration: none; }
    .pos-chips a:hover { border-color: var(--pos-accent); color: var(--pos-accent); }

    .pos-toolbar { display: flex; align-items: center; gap: .6rem; margin-top: .6rem; }
    .pos-toolbar .pos-chips { flex: 1; min-width: 0; margin-top: 0; }
    .pos-toolbar .pos-fold { display: flex; gap: .35rem; flex-shrink: 0; }
    .pos-toolbar .btn { white-space: nowrap; }

    .pos-cat { margin-bottom: .75rem; scroll-margin-top: 9rem; }
    .pos-cat-toggle { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .8rem 1rem; background: var(--pos-surface); border: 1px solid var(--pos-line); border-radius: 12px; color: inherit; font: inherit; text-align: left; cursor: pointer; transition: border-color .15s, background .15s; }
    .pos-cat-toggle:hover { border-color: var(--pos-accent); }
    .pos-cat-toggle:focus-visible { outline: 3px solid var(--pos-accent); outline-offset: 2px; }
    .pos-cat-name { flex: 1; min-width: 0; font-weight: 700; overflow-wrap: anywhere; }
    .pos-cat-n { font-size: .8rem; color: var(--pos-muted); white-space: nowrap; }
    .pos-cat-badge { min-width: 24px; height: 24px; padding: 0 .5rem; border-radius: 99px; background: var(--pos-accent); color: #fff; font-size: .78rem; font-weight: 700; display: inline-grid; place-items: center; }
    .pos-cat-badge:empty { display: none; }
    .pos-cat-chev { font-size: 1.1rem; color: var(--pos-muted); transition: transform .25s; }
    .pos-cat-toggle:not(.collapsed) .pos-cat-chev { transform: rotate(180deg); }
    .pos-cat-toggle:not(.collapsed) { border-color: color-mix(in srgb, var(--pos-accent) 45%, var(--pos-line)); }
    .pos-grid { display: grid; gap: .65rem; padding-top: .75rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 150px), 1fr)); }
    /* Pendant une recherche, les catégories contenant un résultat s'affichent ouvertes */
    .pos-cats.searching .collapse:not(.show) { display: block; }
    .pos-cats.searching .pos-cat-chev { transform: rotate(180deg); }

    /* Produit */
    .pos-product { position: relative; display: flex; flex-direction: column; justify-content: space-between; gap: .5rem; min-height: 98px; padding: .8rem .85rem; background: var(--pos-surface); border: 1.5px solid var(--pos-line); border-radius: 14px; cursor: pointer; user-select: none; -webkit-tap-highlight-color: transparent; transition: border-color .15s, box-shadow .15s, transform .1s; }
    .pos-product:hover { border-color: var(--pos-accent); box-shadow: 0 6px 18px -12px var(--pos-accent); }
    .pos-product:active { transform: scale(.97); }
    .pos-product:focus-visible { outline: 3px solid var(--pos-accent); outline-offset: 2px; }
    .pos-product.in-cart { border-color: var(--pos-accent); background: color-mix(in srgb, var(--pos-accent) 6%, var(--pos-surface)); }
    .pos-product.disabled { opacity: .45; cursor: not-allowed; }
    .pos-name { font-weight: 700; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; padding-right: 1.6rem; }
    .pos-meta { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; }
    .pos-price { font-weight: 700; font-variant-numeric: tabular-nums; }
    .pos-stock { font-size: .76rem; white-space: nowrap; }
    .pos-qty { position: absolute; top: .55rem; right: .55rem; min-width: 24px; height: 24px; padding: 0 .35rem; border-radius: 99px; background: var(--pos-accent); color: #fff; font-size: .78rem; font-weight: 700; display: none; place-items: center; }
    .pos-product.in-cart .pos-qty { display: grid; }

    /* Panier */
    .pos-cart { background: var(--pos-surface); border: 1px solid var(--pos-line); border-radius: 16px; overflow: hidden; }
    @media (min-width: 992px) { .pos-cart { position: sticky; top: 1rem; } }
    .pos-cart-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1.1rem; border-bottom: 1px solid var(--pos-line); }
    .pos-cart-head h3 { margin: 0; font-size: 1.05rem; font-weight: 700; }
    .pos-cart-count { margin-left: .4rem; font-size: .75rem; font-weight: 700; padding: .1rem .5rem; border-radius: 99px; background: var(--pos-alt); color: var(--pos-muted); }
    #cart { max-height: 38vh; overflow-y: auto; }
    @media (min-width: 992px) { #cart { max-height: 42vh; } }
    #cart .list-group-item { padding: .7rem 1.1rem; }
    #cart .btn-icon { width: 34px; height: 34px; padding: 0; display: inline-grid; place-items: center; border-radius: 10px; font-size: 1.1rem; }
    #cart strong { min-width: 1.6rem; text-align: center; font-variant-numeric: tabular-nums; }
    .pos-pay { padding: 1rem 1.1rem 1.15rem; border-top: 1px solid var(--pos-line); background: var(--pos-alt); }
    .pos-total { display: flex; justify-content: space-between; align-items: baseline; font-size: 1.5rem; font-weight: 800; margin-bottom: 1rem; font-variant-numeric: tabular-nums; }
    .pos-total span:first-child { font-size: 1rem; font-weight: 600; color: var(--pos-muted); }
    #pos-submit { min-height: 52px; font-weight: 700; font-size: 1.02rem; border-radius: 12px; }
    .pos .form-select, .pos .form-control { min-height: 44px; }

    /* Barre de total (mobile) */
    .pos-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 20; display: none; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 1rem calc(.7rem + env(safe-area-inset-bottom)); background: var(--pos-surface); border-top: 1px solid var(--pos-line); box-shadow: 0 -8px 24px -16px rgba(15,23,42,.4); }
    .pos-bar .t { font-size: .78rem; color: var(--pos-muted); line-height: 1.2; }
    .pos-bar .v { font-size: 1.2rem; font-weight: 800; font-variant-numeric: tabular-nums; line-height: 1.2; }
    @media (max-width: 991.98px) { .pos-bar.has-items { display: flex; } .pos { padding-bottom: 5rem; } }
    @media (max-width: 575.98px) { .pos .form-control, .pos .form-select { font-size: 16px; } .pos-toolbar { flex-direction: column; align-items: stretch; } .pos-toolbar .pos-fold .btn { flex: 1; } .pos-cat-n { display: none; } }
    @media (prefers-reduced-motion: reduce) { .pos-product, .pos-cat-chev, .pos-cat-toggle { transition: none; } .pos-product:active { transform: none; } }
</style>

<form id="pos" method="POST" action="{{ route('admin.bar.orders.store') }}" class="pos">
    @csrf
    <input type="hidden" name="client_token" value="{{ $token }}">
    <div id="hidden-items"></div>

    <div class="pos-layout">

        {{-- ═══════ Produits ═══════ --}}
        <div>
            <div class="pos-tools">
                <input type="search" id="pos-search" class="form-control" placeholder="Filtrer les produits…" aria-label="Filtrer les produits" autocomplete="off">
                @if($categories->count() > 1)
                    <div class="pos-toolbar">
                        <nav class="pos-chips" aria-label="Catégories">
                            @foreach($categories as $cat)<a href="#cat-{{ $cat->id }}">{{ $cat->name }}</a>@endforeach
                        </nav>
                        <div class="pos-fold">
                            <button type="button" class="btn btn-sm" id="pos-open-all">Tout ouvrir</button>
                            <button type="button" class="btn btn-sm" id="pos-close-all">Tout fermer</button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pos-cats" id="pos-cats">
            @forelse($categories as $cat)
                <section class="pos-cat" id="cat-{{ $cat->id }}">
                    <button type="button" class="pos-cat-toggle {{ $loop->first ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#cat-body-{{ $cat->id }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="cat-body-{{ $cat->id }}">
                        <span class="pos-cat-name">{{ $cat->name }}</span>
                        <span class="pos-cat-n">{{ $cat->products->count() }} produit(s)</span>
                        <span class="pos-cat-badge" aria-hidden="true"></span>
                        <i class="ti ti-chevron-down pos-cat-chev" aria-hidden="true"></i>
                    </button>
                    <div id="cat-body-{{ $cat->id }}" class="collapse {{ $loop->first ? 'show' : '' }}">
                        <div class="pos-grid">
                            @foreach($cat->products as $p)
                                <div class="pos-item" data-search="{{ mb_strtolower($p->name) }}">
                                    <div class="pos-product {{ $p->stock_qty < 1 ? 'disabled' : '' }}" role="button" tabindex="0" aria-label="Ajouter {{ $p->name }}" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ (int) $p->price }}" data-stock="{{ $p->stock_qty }}">
                                        <span class="pos-qty" aria-hidden="true"></span>
                                        <div class="pos-name">{{ $p->name }}</div>
                                        <div class="pos-meta"><span class="pos-price">@money($p->price)</span><span class="pos-stock {{ $p->isLow() ? 'text-danger' : 'text-secondary' }}">stock {{ $p->stock_qty }}</span></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @empty
                <div class="card"><div class="card-body text-secondary text-center">Aucun produit actif. Un gérant peut en ajouter dans « Bar – produits ».</div></div>
            @endforelse
            </div>
        </div>

        {{-- ═══════ Commande ═══════ --}}
        <div class="pos-cart" id="pos-cart">
            <div class="pos-cart-head">
                <h3>Commande <span class="pos-cart-count" id="pos-count">0</span></h3>
                <button type="button" class="btn btn-sm" id="pos-clear">Vider</button>
            </div>
            <div class="list-group list-group-flush" id="cart"><div class="list-group-item text-secondary">Touchez un produit pour l'ajouter.</div></div>
            <div class="pos-pay">
                <div class="pos-total"><span>Total</span><span id="total">0 FCFA</span></div>
                @if($stays->isNotEmpty())
                <div class="btn-group w-100 mb-3" role="group" aria-label="Mode de règlement">
                    <input type="radio" class="btn-check" name="mode" id="m1" value="paid_now" checked><label class="btn btn-outline-primary" for="m1">Payer à la caisse</label>
                    <input type="radio" class="btn-check" name="mode" id="m2" value="charged_to_stay"><label class="btn btn-outline-primary" for="m2">Sur la chambre</label>
                </div>
                <div id="room-box" class="mb-3 d-none"><select name="stay_id" class="form-select" aria-label="Chambre occupée"><option value="">Chambre occupée…</option>@foreach($stays as $s)<option value="{{ $s->id }}">Ch. {{ $s->room->number }} — {{ $s->customer->full_name }}</option>@endforeach</select>
                    <div class="form-hint">La consommation s'ajoute au compte du séjour ; elle n'est pas encaissée maintenant.</div></div>
                @else<input type="hidden" name="mode" value="paid_now">@endif
                <div id="pay-box">
                    <select name="method" class="form-select mb-2" id="pay-method" aria-label="Mode de paiement">@foreach(\App\Support\Status::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    <input name="transaction_reference" id="pay-tx" class="form-control d-none" placeholder="Référence de transaction" aria-label="Référence de transaction">
                </div>
                <button class="btn btn-primary w-100 mt-3" id="pos-submit" disabled><i class="ti ti-check me-1"></i>Valider la commande</button>
            </div>
        </div>
    </div>

    {{-- Barre de total (mobile) --}}
    <div class="pos-bar" id="pos-bar">
        <div><div class="t"><span id="bar-count">0</span> article(s)</div><div class="v" id="bar-total">0 FCFA</div></div>
        <a href="#pos-cart" class="btn btn-primary">Voir la commande</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const cart = {};
    const $ = (s) => document.querySelector(s);
    const form = $('#pos');
    function render() {
        const ids = Object.keys(cart).filter((k) => cart[k].qty > 0);
        let total = 0;
        $('#cart').innerHTML = ids.length ? '' : '<div class="list-group-item text-secondary">Touchez un produit pour l\'ajouter.</div>';
        $('#hidden-items').innerHTML = '';
        ids.forEach((id, i) => {
            const c = cart[id]; total += c.qty * c.price;
            const row = document.createElement('div');
            row.className = 'list-group-item d-flex align-items-center gap-2';
            row.innerHTML = `<div class="flex-fill"><div class="fw-semibold"></div><div class="small text-secondary">${fcfa(c.price)}</div></div>
                <button type="button" class="btn btn-sm btn-icon" data-d="-1" aria-label="Retirer un">−</button><strong>${c.qty}</strong><button type="button" class="btn btn-sm btn-icon" data-d="1" aria-label="Ajouter un">+</button>`;
            row.querySelector('.fw-semibold').textContent = c.name;
            row.querySelectorAll('[data-d]').forEach((b) => b.addEventListener('click', () => change(id, +b.dataset.d)));
            $('#cart').appendChild(row);
            $('#hidden-items').insertAdjacentHTML('beforeend', `<input type="hidden" name="items[${i}][product_id]" value="${id}"><input type="hidden" name="items[${i}][qty]" value="${c.qty}">`);
        });
        $('#total').textContent = fcfa(total);
        $('#pos-submit').disabled = !ids.length;

        /* Affichage uniquement : pastilles de quantité, compteur, barre mobile */
        const count = ids.reduce((n, id) => n + cart[id].qty, 0);
        $('#pos-count').textContent = count;
        $('#bar-count').textContent = count;
        $('#bar-total').textContent = fcfa(total);
        $('#pos-bar').classList.toggle('has-items', count > 0);
        document.querySelectorAll('.pos-product').forEach((el) => {
            const c = cart[el.dataset.id], q = c && c.qty > 0 ? c.qty : 0;
            el.classList.toggle('in-cart', q > 0);
            el.querySelector('.pos-qty').textContent = q || '';
        });
        document.querySelectorAll('.pos-cat').forEach((cat) => {
            let n = 0;
            cat.querySelectorAll('.pos-product').forEach((el) => { const c = cart[el.dataset.id]; if (c && c.qty > 0) n += c.qty; });
            cat.querySelector('.pos-cat-badge').textContent = n || '';
        });
    }
    function change(id, d) {
        const c = cart[id]; const n = c.qty + d;
        if (n > c.stock) return toast('Stock insuffisant (' + c.stock + ' restant)', 'warning');
        c.qty = Math.max(0, n); render();
    }
    document.querySelectorAll('.pos-product').forEach((el) => {
        el.addEventListener('click', () => {
            const id = el.dataset.id;
            cart[id] ??= { name: el.dataset.name, price: +el.dataset.price, stock: +el.dataset.stock, qty: 0 };
            change(id, 1);
        });
        el.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); } });
    });
    $('#pos-clear').addEventListener('click', () => { Object.keys(cart).forEach((k) => delete cart[k]); render(); });
    $('#pos-search').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        document.querySelectorAll('.pos-item').forEach((i) => i.classList.toggle('d-none', q && !i.dataset.search.includes(q)));
        document.querySelectorAll('.pos-cat').forEach((c) => c.classList.toggle('d-none', !c.querySelector('.pos-item:not(.d-none)')));
        $('#pos-cats').classList.toggle('searching', q !== '');
    });

    /* Catégories repliables : navigation, tout ouvrir / tout fermer (affichage uniquement) */
    const setOpen = (body, open) => {
        const C = window.bootstrap && window.bootstrap.Collapse;
        if (C) { const inst = C.getOrCreateInstance(body, { toggle: false }); open ? inst.show() : inst.hide(); }
        else { body.classList.toggle('show', open); }
    };
    document.querySelectorAll('.pos-chips a').forEach((a) => a.addEventListener('click', (e) => {
        const sec = document.querySelector(a.getAttribute('href'));
        if (!sec) return;
        e.preventDefault();
        setOpen(sec.querySelector('.collapse'), true);
        sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
    $('#pos-open-all')?.addEventListener('click', () => document.querySelectorAll('.pos-cat .collapse').forEach((b) => setOpen(b, true)));
    $('#pos-close-all')?.addEventListener('click', () => document.querySelectorAll('.pos-cat .collapse').forEach((b) => setOpen(b, false)));
    document.querySelectorAll('[name=mode]').forEach((r) => r.addEventListener('change', () => {
        const charged = document.querySelector('[name=mode]:checked').value === 'charged_to_stay';
        $('#room-box')?.classList.toggle('d-none', !charged); $('#pay-box').classList.toggle('d-none', charged);
    }));
    $('#pay-method').addEventListener('change', (e) => $('#pay-tx').classList.toggle('d-none', ['cash', 'card'].includes(e.target.value)));
    form.addEventListener('submit', (e) => {
        const charged = document.querySelector('[name=mode]:checked')?.value === 'charged_to_stay';
        if (charged && !form.stay_id.value) { e.preventDefault(); toast('Sélectionnez la chambre à imputer.', 'warning'); }
    });
    render();
})();
</script>
@endpush