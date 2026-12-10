@extends('layouts.admin')
@section('title', 'Clients')

@section('content')
@php
    // Indicateurs (indépendants de la pagination)
    $totalClients = \App\Models\Customer::count();
    $newThisMonth = \App\Models\Customer::where('created_at', '>=', now()->startOfMonth())->count();
    $withStay = \App\Models\Customer::has('stays')->count();

    $filtered = trim((string) request('q')) !== '';
    $initials = fn ($c) => mb_strtoupper(mb_substr((string) $c->first_name, 0, 1) . mb_substr((string) $c->last_name, 0, 1));
    $tel = fn ($c) => preg_replace('/[^\d+]/', '', (string) $c->phone);
@endphp

<style>
    .cl-kpi { display: flex; align-items: center; gap: 1rem; }
    .cl-kpi .ic { width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; background: #e6f0ef; color: #165450; flex: 0 0 auto; }
    .cl-kpi .ic.gold { background: #fff1d6; color: #8a5a00; }
    .cl-kpi .ic.blue { background: #e7effa; color: #1f4a77; }
    .cl-kpi .lbl { font-size: .7rem; letter-spacing: .09em; text-transform: uppercase; color: #8a9894; font-weight: 700; }
    .cl-kpi .val { font-size: 1.6rem; font-weight: 800; line-height: 1.15; color: #165450; }
    .cl-kpi .sub { font-size: .82rem; color: #6b7a76; }

    .cl-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin: 0 0 1rem; }
    .cl-search { position: relative; flex: 1 1 300px; max-width: 520px; }
    .cl-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #8a9894; }
    .cl-search input { padding-left: 2.4rem; }
    .cl-count { font-size: .88rem; color: #6b7a76; }

    .cl-table thead th { font-size: .7rem; letter-spacing: .07em; text-transform: uppercase; color: #6b7a76; background: #f7f9f8; white-space: nowrap; }
    .cl-table tbody tr { transition: background .12s; }
    .cl-table tbody tr:hover { background: #f7faf9; }
    .cl-avatar { width: 40px; height: 40px; border-radius: 50%; background: #e6f0ef; color: #165450; font-size: .85rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .cl-name { font-weight: 700; color: #1d2b29; text-decoration: none; }
    .cl-name:hover { color: #165450; text-decoration: underline; }
    .cl-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .2rem .65rem; border-radius: 999px; font-size: .82rem; font-weight: 700; background: #eef2f1; color: #33403d; }
    .cl-pill.on { background: #e6f0ef; color: #165450; }
    .cl-pill.zero { color: #9aa7a3; font-weight: 600; }

    .cl-card { display: block; padding: 1rem; border-bottom: 1px solid #e6ebea; color: inherit; text-decoration: none; }
    .cl-card:last-child { border-bottom: 0; }
    .cl-card:hover { background: #f7faf9; color: inherit; }
    .cl-card-top { display: flex; align-items: center; gap: .8rem; }
    .cl-card-foot { display: flex; gap: .5rem; margin-top: .7rem; flex-wrap: wrap; }

    .cl-empty { text-align: center; padding: 3.5rem 1rem; color: #6b7a76; }
    .cl-empty i { font-size: 2.6rem; color: #b5c4c0; display: block; margin-bottom: .5rem; }
</style>

{{-- ───────── Indicateurs ───────── --}}
<div class="row row-cards mb-3">
    <div class="col-sm-4"><div class="card"><div class="card-body cl-kpi">
        <span class="ic"><i class="ti ti-users"></i></span>
        <div><div class="lbl">Clients enregistrés</div><div class="val">{{ $totalClients }}</div></div>
    </div></div></div>
    <div class="col-sm-4"><div class="card"><div class="card-body cl-kpi">
        <span class="ic blue"><i class="ti ti-user-plus"></i></span>
        <div><div class="lbl">Nouveaux ce mois</div><div class="val">{{ $newThisMonth }}</div></div>
    </div></div></div>
    <div class="col-sm-4"><div class="card"><div class="card-body cl-kpi">
        <span class="ic gold"><i class="ti ti-bed"></i></span>
        <div><div class="lbl">Ont déjà séjourné</div><div class="val">{{ $withStay }}</div><div class="sub">{{ $totalClients ? round($withStay / $totalClients * 100) : 0 }} % des clients</div></div>
    </div></div></div>
</div>

{{-- ───────── Recherche ───────── --}}
<form class="cl-bar" method="GET" action="{{ route('admin.customers') }}">
    <div class="cl-search">
        <i class="ti ti-search"></i>
        <input name="q" class="form-control" placeholder="Nom, prénom ou téléphone…" value="{{ request('q') }}" autocomplete="off">
    </div>
    <div class="d-flex align-items-center gap-2">
        @if($filtered)<span class="cl-count">{{ $customers->total() }} résultat{{ $customers->total() > 1 ? 's' : '' }}</span>@endif
        <button class="btn btn-primary"><i class="ti ti-search me-1"></i>Rechercher</button>
        @if($filtered)<a href="{{ route('admin.customers') }}" class="btn" title="Réinitialiser"><i class="ti ti-x"></i></a>@endif
    </div>
</form>

{{-- ───────── Liste ───────── --}}
<div class="card">
    @if($customers->count())

        {{-- Ordinateur / tablette --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-vcenter card-table cl-table">
                <thead><tr><th>Client</th><th>Contact</th><th class="text-center">Séjours</th><th class="text-center">Réservations</th><th>Client depuis</th><th></th></tr></thead>
                <tbody>
                @foreach($customers as $c)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <span class="cl-avatar">{{ $initials($c) }}</span>
                                <div class="lh-sm">
                                    <a class="cl-name" href="{{ route('admin.customers.show', $c) }}">{{ $c->full_name }}</a>
                                    @if($c->stays_count >= 3)<span class="badge bg-yellow-lt ms-1" title="3 séjours ou plus">Habitué</span>@endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="tel:{{ $tel($c) }}" class="text-reset"><i class="ti ti-phone me-1 text-secondary"></i>{{ $c->phone }}</a>
                            @if($c->email)<div class="small text-secondary text-truncate" style="max-width:220px"><i class="ti ti-mail me-1"></i>{{ $c->email }}</div>@endif
                        </td>
                        <td class="text-center"><span class="cl-pill {{ $c->stays_count ? 'on' : 'zero' }}"><i class="ti ti-bed"></i>{{ $c->stays_count }}</span></td>
                        <td class="text-center"><span class="cl-pill {{ $c->reservations_count ? 'on' : 'zero' }}"><i class="ti ti-calendar-event"></i>{{ $c->reservations_count }}</span></td>
                        <td class="text-secondary">{{ $c->created_at->format('d/m/Y') }}</td>
                        <td class="text-end"><a class="btn btn-sm" href="{{ route('admin.customers.show', $c) }}">Fiche <i class="ti ti-arrow-right ms-1"></i></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <div class="d-md-none">
            @foreach($customers as $c)
                <a href="{{ route('admin.customers.show', $c) }}" class="cl-card">
                    <div class="cl-card-top">
                        <span class="cl-avatar">{{ $initials($c) }}</span>
                        <div class="lh-sm flex-fill" style="min-width:0">
                            <div class="cl-name">{{ $c->full_name }}@if($c->stays_count >= 3) <span class="badge bg-yellow-lt ms-1">Habitué</span>@endif</div>
                            <div class="small text-secondary"><i class="ti ti-phone me-1"></i>{{ $c->phone }}</div>
                        </div>
                        <i class="ti ti-chevron-right text-secondary"></i>
                    </div>
                    <div class="cl-card-foot">
                        <span class="cl-pill {{ $c->stays_count ? 'on' : 'zero' }}"><i class="ti ti-bed"></i>{{ $c->stays_count }} séjour{{ $c->stays_count > 1 ? 's' : '' }}</span>
                        <span class="cl-pill {{ $c->reservations_count ? 'on' : 'zero' }}"><i class="ti ti-calendar-event"></i>{{ $c->reservations_count }} réservation{{ $c->reservations_count > 1 ? 's' : '' }}</span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-secondary">{{ $customers->firstItem() }}–{{ $customers->lastItem() }} sur {{ $customers->total() }} client{{ $customers->total() > 1 ? 's' : '' }}</div>
            {{ $customers->links() }}
        </div>

    @else
        <div class="cl-empty">
            <i class="ti ti-user-search"></i>
            <div class="fw-semibold mb-1">{{ $filtered ? 'Aucun client ne correspond à votre recherche' : 'Aucun client pour le moment' }}</div>
            <div class="small mb-3">{{ $filtered ? 'Vérifiez l\'orthographe ou essayez un autre numéro.' : 'Les clients sont créés automatiquement à chaque réservation ou arrivée.' }}</div>
            @if($filtered)<a href="{{ route('admin.customers') }}" class="btn">Réinitialiser la recherche</a>@endif
        </div>
    @endif
</div>
@endsection