@extends('layouts.admin')
@section('title', 'Chambres')
@section('actions')
    @can('rooms.manage')
        <a href="{{ route('admin.room-types') }}" class="btn"><i class="ti ti-category me-1"></i>Catégories</a>
        <a href="{{ route('admin.rooms.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Nouvelle chambre</a>
    @endcan
@endsection
@section('content')
@php
    $list = $rooms instanceof \Illuminate\Pagination\AbstractPaginator ? $rooms->getCollection() : collect($rooms);

    $comOptions = ['available', 'reserved', 'occupied'];
    $opsOptions = ['clean', 'to_clean', 'cleaning', 'maintenance', 'out_of_service'];

    $statusOf  = fn ($room) => $statuses[$room->id] ?? null;
    $countCom  = fn ($s) => $list->filter(fn ($r) => $statusOf($r) === $s)->count();
    $countOps  = fn ($s) => $list->filter(fn ($r) => $r->operational_state === $s)->count();
    $hasFilter = filled(request('statut')) || filled(request('etat'));

    // Lien de filtre : conserve l'autre filtre, retire celui qu'on met à null
    $link = function (array $over) {
        $q = array_filter(array_merge(request()->query(), $over), fn ($v) => $v !== null && $v !== '');
        return request()->url() . ($q ? '?' . http_build_query($q) : '');
    };

    // Couleur de la bande latérale selon le statut commercial
    $tone = ['available' => 'green', 'reserved' => 'yellow', 'occupied' => 'blue'];
@endphp

<style>
    .rm { --rm-line: var(--tblr-border-color, #e6e7e9); --rm-muted: var(--tblr-secondary, #667382);
          --rm-surface: var(--tblr-bg-surface, #fff); --rm-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
          --rm-gap: clamp(.8rem, .55rem + 1vw, 1.4rem);
          --rm-green: #2fb344; --rm-yellow: #f59f00; --rm-blue: #206bc4; --rm-gray: #8a94a3; --rm-orange: #f76707; }
    .rm .card { margin: 0; }

    /* Compteurs cliquables */
    .rm-stats { display: grid; gap: var(--rm-gap); margin-bottom: var(--rm-gap); grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr)); }
    @media (min-width: 992px) { .rm-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .rm-stat { display: flex; align-items: center; gap: .85rem; padding: .85rem 1rem; background: var(--rm-surface); border: 1px solid var(--rm-line); border-radius: 12px; color: inherit; text-decoration: none; min-width: 0; transition: border-color .15s, box-shadow .15s; }
    .rm-stat:hover { border-color: var(--c); box-shadow: 0 6px 18px -10px var(--c); color: inherit; }
    .rm-stat-ico { width: 42px; aspect-ratio: 1; border-radius: 11px; display: grid; place-items: center; flex-shrink: 0; font-size: 1.2rem; background: color-mix(in srgb, var(--c) 14%, transparent); color: var(--c); }
    .rm-stat-val { font-size: 1.5rem; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .rm-stat-lbl { font-size: .82rem; color: var(--rm-muted); }

    /* Filtres */
    .rm-filters { display: grid; gap: .6rem; padding: .85rem 1rem; margin-bottom: var(--rm-gap); background: var(--rm-surface); border: 1px solid var(--rm-line); border-radius: 12px; }
    .rm-filter { display: flex; align-items: center; gap: .75rem; }
    .rm-filter + .rm-filter { padding-top: .6rem; border-top: 1px solid var(--rm-line); }
    .rm-filter-label { flex: 0 0 9rem; font-size: .8rem; font-weight: 600; color: var(--rm-muted); }
    .rm-chips { display: flex; gap: .4rem; min-width: 0; padding: .15rem 0; overflow-x: auto; scrollbar-width: none; }
    .rm-chips::-webkit-scrollbar { display: none; }
    .rm-chips .btn { flex-shrink: 0; }
    @media (max-width: 575.98px) { .rm-filter { flex-direction: column; align-items: stretch; gap: .35rem; } .rm-filter-label { flex-basis: auto; } }

    .rm-bar { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .75rem; }

    /* Grille de chambres */
    .rm-grid { display: grid; gap: var(--rm-gap); grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); }
    .rm-card { --c: var(--rm-gray); position: relative; display: flex; flex-direction: column; background: var(--rm-surface); border: 1px solid var(--rm-line); border-left: 4px solid var(--c); border-radius: 12px; transition: box-shadow .2s, transform .2s; }
    .rm-card:hover { box-shadow: 0 10px 26px -16px rgba(15,23,42,.35); transform: translateY(-2px); }
    .rm-card.green { --c: var(--rm-green); } .rm-card.yellow { --c: var(--rm-yellow); } .rm-card.blue { --c: var(--rm-blue); }
    .rm-card.inactive { opacity: .7; --c: var(--rm-gray); }
    .rm-body { padding: 1rem 1.1rem; flex: 1; }
    .rm-top { display: flex; justify-content: space-between; align-items: flex-start; gap: .75rem; }
    .rm-num { font-size: 1.9rem; font-weight: 700; line-height: 1; }
    .rm-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .2rem .9rem; margin-top: .5rem; font-size: .88rem; color: var(--rm-muted); }
    .rm-meta i { margin-right: .25rem; }
    .rm-price { font-size: 1.1rem; font-weight: 700; line-height: 1.15; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rm-price small { font-weight: 400; color: var(--rm-muted); }
    .rm-badges { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .9rem; }
    .rm-foot { display: flex; align-items: center; gap: .5rem; padding: .7rem 1.1rem; border-top: 1px solid var(--rm-line); background: var(--rm-alt); border-radius: 0 0 11px 0; }
    .rm-foot form { flex: 1; margin: 0; min-width: 0; }
    @media (max-width: 575.98px) { .rm .form-select, .rm .form-control { font-size: 16px; } }

    @media (prefers-reduced-motion: reduce) { .rm-card, .rm-stat { transition: none; } .rm-card:hover { transform: none; } }
</style>

<div class="rm">

    {{-- ═══════ Aperçu des chambres affichées ═══════ --}}
    <section class="rm-stats" aria-label="Aperçu">
        <a class="rm-stat" style="--c: var(--rm-green)" href="{{ $link(['statut' => 'available']) }}">
            <span class="rm-stat-ico"><i class="ti ti-circle-check"></i></span>
            <div><div class="rm-stat-val">{{ $countCom('available') }}</div><div class="rm-stat-lbl">Libres</div></div>
        </a>
        <a class="rm-stat" style="--c: var(--rm-yellow)" href="{{ $link(['statut' => 'reserved']) }}">
            <span class="rm-stat-ico"><i class="ti ti-calendar-event"></i></span>
            <div><div class="rm-stat-val">{{ $countCom('reserved') }}</div><div class="rm-stat-lbl">Réservées</div></div>
        </a>
        <a class="rm-stat" style="--c: var(--rm-blue)" href="{{ $link(['statut' => 'occupied']) }}">
            <span class="rm-stat-ico"><i class="ti ti-user"></i></span>
            <div><div class="rm-stat-val">{{ $countCom('occupied') }}</div><div class="rm-stat-lbl">Occupées</div></div>
        </a>
        <a class="rm-stat" style="--c: var(--rm-orange)" href="{{ $link(['etat' => 'to_clean']) }}">
            <span class="rm-stat-ico"><i class="ti ti-brush"></i></span>
            <div><div class="rm-stat-val">{{ $countOps('to_clean') }}</div><div class="rm-stat-lbl">À nettoyer</div></div>
        </a>
    </section>

    {{-- ═══════ Filtres ═══════ --}}
    <section class="rm-filters" aria-label="Filtres">
        <div class="rm-filter">
            <span class="rm-filter-label">Statut commercial</span>
            <div class="rm-chips">
                <a href="{{ $link(['statut' => null]) }}" class="btn btn-sm rounded-pill {{ blank(request('statut')) ? 'btn-primary' : 'btn-outline-secondary' }}">Tous</a>
                @foreach($comOptions as $s)
                    <a href="{{ $link(['statut' => $s]) }}" class="btn btn-sm rounded-pill {{ request('statut') === $s ? 'btn-primary' : 'btn-outline-secondary' }}">{{ \App\Support\Status::label($s) }}</a>
                @endforeach
            </div>
        </div>
        <div class="rm-filter">
            <span class="rm-filter-label">État opérationnel</span>
            <div class="rm-chips">
                <a href="{{ $link(['etat' => null]) }}" class="btn btn-sm rounded-pill {{ blank(request('etat')) ? 'btn-primary' : 'btn-outline-secondary' }}">Tous</a>
                @foreach($opsOptions as $s)
                    <a href="{{ $link(['etat' => $s]) }}" class="btn btn-sm rounded-pill {{ request('etat') === $s ? 'btn-primary' : 'btn-outline-secondary' }}">{{ \App\Support\Status::label($s) }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="rm-bar">
        <div class="text-secondary">{{ $list->count() }} chambre{{ $list->count() > 1 ? 's' : '' }}</div>
        @if($hasFilter)
            <a href="{{ request()->url() }}" class="small"><i class="ti ti-x me-1"></i>Réinitialiser les filtres</a>
        @endif
    </div>

    {{-- ═══════ Chambres ═══════ --}}
    @if($list->isEmpty())
        <div class="card">
            <div class="card-body">
                <div class="empty">
                    <div class="empty-icon"><i class="ti ti-bed" style="font-size:2.5rem"></i></div>
                    <p class="empty-title">Aucune chambre</p>
                    <p class="empty-subtitle text-secondary">
                        {{ $hasFilter ? 'Aucune chambre ne correspond à ces filtres.' : 'Ajoutez votre première chambre pour commencer.' }}
                    </p>
                    <div class="empty-action">
                        @if($hasFilter)
                            <a href="{{ request()->url() }}" class="btn btn-outline-secondary">Réinitialiser les filtres</a>
                        @else
                            @can('rooms.manage')
                                <a href="{{ route('admin.rooms.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Nouvelle chambre</a>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
    <div class="rm-grid">
    @foreach($rooms as $room)
        @php $com = $statusOf($room); @endphp
        <article class="rm-card {{ $room->is_active ? ($tone[$com] ?? '') : 'inactive' }}">
            <div class="rm-body">
                <div class="rm-top">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="rm-num">{{ $room->number }}</span>
                            @if(!$room->is_active)<span class="badge bg-secondary-lt">Inactive</span>@endif
                        </div>
                        <div class="rm-meta">
                            <span><i class="ti ti-bed"></i>{{ $room->type->name }}</span>
                            <span><i class="ti ti-users"></i>{{ $room->capacity }} pers.</span>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="rm-price">@money($room->currentRate()) <small>/ nuit</small></div>
                        @if($room->special_price)<span class="badge bg-orange-lt mt-1">Tarif spécial</span>@endif
                    </div>
                </div>

                <div class="rm-badges">@if($com)@status($com)@endif @status($room->operational_state)</div>
            </div>

            @canany(['rooms.housekeeping', 'rooms.manage'])
                <div class="rm-foot">
                    @can('rooms.housekeeping')
                        <form method="POST" action="{{ route('admin.rooms.state', $room) }}">@csrf
                            <select name="state" class="form-select form-select-sm" aria-label="État opérationnel de la chambre {{ $room->number }}" onchange="this.form.submit()">
                                @foreach($opsOptions as $s)<option value="{{ $s }}" @selected($room->operational_state === $s)>{{ \App\Support\Status::label($s) }}</option>@endforeach
                            </select>
                        </form>
                    @endcan
                    @can('rooms.manage')
                        <a href="{{ route('admin.rooms.edit', $room) }}" class="btn btn-sm btn-outline-secondary"><i class="ti ti-pencil me-1"></i>Modifier</a>
                    @endcan
                </div>
            @endcanany
        </article>
    @endforeach
    </div>
    @endif

    @if(is_object($rooms) && method_exists($rooms, 'hasPages') && $rooms->hasPages())
        <div class="mt-3">{{ $rooms->links() }}</div>
    @endif
</div>
@endsection