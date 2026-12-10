@php
    $bnItem = fn (bool $active) => 'bn-item' . ($active ? ' is-active' : '');
@endphp

<style>
    .bn { display: inline-flex; align-items: center; gap: .15rem; max-width: 100%; padding: .25rem; border-radius: 999px; background: var(--tblr-bg-surface-secondary, #f1f3f6); border: 1px solid var(--tblr-border-color, #e6e7e9); overflow-x: auto; scrollbar-width: none; }
    .bn::-webkit-scrollbar { display: none; }
    .bn-item { display: inline-flex; align-items: center; gap: .45rem; flex-shrink: 0; padding: .45rem .95rem; border-radius: 999px; color: var(--tblr-body-color, #1d273b); font-weight: 600; font-size: .9rem; line-height: 1.2; text-decoration: none; white-space: nowrap; transition: background .15s, color .15s, box-shadow .15s; }
    .bn-item i { font-size: 1.1rem; }
    .bn-item:hover { background: color-mix(in srgb, var(--tblr-primary, #206bc4) 10%, transparent); color: var(--tblr-primary, #206bc4); }
    .bn-item.is-active { background: var(--tblr-primary, #206bc4); color: #fff; box-shadow: 0 4px 12px -6px var(--tblr-primary, #206bc4); }
    .bn-item:focus-visible { outline: 3px solid var(--tblr-primary, #206bc4); outline-offset: 2px; }
    .bn-sep { flex-shrink: 0; width: 1px; height: 1.3rem; margin: 0 .25rem; background: var(--tblr-border-color, #dadde3); }
    @media (max-width: 575.98px) {
        .bn { display: flex; width: 100%; }
        .bn-item { flex: 1; justify-content: center; padding: .55rem .6rem; }
        .bn-item:not(.is-active) span { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    }
    @media (prefers-reduced-motion: reduce) { .bn-item { transition: none; } }
</style>

<nav class="bn" aria-label="Navigation du bar">
    @can('bar.sell')
        <a href="{{ route('admin.bar') }}" class="{{ $bnItem(request()->routeIs('admin.bar')) }}" @if(request()->routeIs('admin.bar')) aria-current="page" @endif><i class="ti ti-glass-full"></i><span>Commandes</span></a>
        <a href="{{ route('admin.bar.orders') }}" class="{{ $bnItem(request()->routeIs('admin.bar.orders*')) }}" @if(request()->routeIs('admin.bar.orders*')) aria-current="page" @endif><i class="ti ti-receipt"></i><span>Historique</span></a>
    @endcan
    @can('cashier.use')
        <a href="{{ route('admin.bar.refrigerator') }}" class="{{ $bnItem(request()->routeIs('admin.bar.refrigerator')) }}" @if(request()->routeIs('admin.bar.refrigerator')) aria-current="page" @endif><i class="ti ti-bottle"></i><span>Réfrigérateur</span></a>
    @endcan
    @canany(['bar.sell', 'cashier.use'])@can('bar.manage')<span class="bn-sep" aria-hidden="true"></span>@endcan @endcanany
    @can('bar.manage')
        <a href="{{ route('admin.bar.products') }}" class="{{ $bnItem(request()->routeIs('admin.bar.products*')) }}" @if(request()->routeIs('admin.bar.products*')) aria-current="page" @endif><i class="ti ti-bottle"></i><span>Produits</span></a>
        <a href="{{ route('admin.bar.stock') }}" class="{{ $bnItem(request()->routeIs('admin.bar.stock*')) }}" @if(request()->routeIs('admin.bar.stock*')) aria-current="page" @endif><i class="ti ti-packages"></i><span>Stock</span></a>
    @endcan
</nav>