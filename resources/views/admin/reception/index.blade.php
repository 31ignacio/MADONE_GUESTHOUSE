@extends('layouts.admin')
@section('title', 'Réception')
@section('actions')<a href="{{ route('admin.reception.walkin') }}" class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Client de passage</a>@can('reservations.manage')<a href="{{ route('admin.reservations.create') }}" class="btn">Nouvelle réservation</a>@endcan @endsection
@section('content')
<form method="GET" class="mb-3"><div class="input-group input-group-lg"><span class="input-group-text"><i class="ti ti-search"></i></span><input name="q" class="form-control" placeholder="Rechercher : référence, nom, téléphone, n° de chambre…" value="{{ $term }}" autofocus><button class="btn btn-primary">Rechercher</button></div></form>

@if($found)
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Résultats</h3></div><div class="list-group list-group-flush">
    @foreach($found['reservations'] as $r)
        <div class="list-group-item d-flex justify-content-between align-items-center"><div><a href="{{ route('admin.reservations.show', $r) }}">{{ $r->reference }}</a> · {{ $r->customer->full_name }} <span class="text-secondary small">ch. {{ $r->room->number }} · {{ $r->check_in_date->format('d/m') }}→{{ $r->check_out_date->format('d/m') }}</span></div>
            <div class="d-flex gap-2 align-items-center">@status($r->status)@if($r->status === 'confirmed')<a class="btn btn-sm btn-primary" href="{{ route('admin.reservations.checkin', $r) }}">Check-in</a>@endif</div></div>
    @endforeach
    @foreach($found['stays'] as $s)
        <div class="list-group-item d-flex justify-content-between align-items-center"><div><a href="{{ route('admin.stays.show', $s) }}">{{ $s->code }}</a> · {{ $s->customer->full_name }} <span class="text-secondary small">ch. {{ $s->room->number }}</span></div>@status($s->status)</div>
    @endforeach
    @if($found['reservations']->isEmpty() && $found['stays']->isEmpty())<div class="list-group-item text-secondary">Aucun résultat.</div>@endif
</div></div>
@endif

<div class="row row-cards">
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Arrivées ({{ $arrivals->count() }})</h3></div><div class="list-group list-group-flush">
        @forelse($arrivals as $r)
            <div class="list-group-item d-flex justify-content-between align-items-center"><div><a href="{{ route('admin.reservations.show', $r) }}">{{ $r->customer->full_name }}</a><div class="small text-secondary">ch. {{ $r->room->number }} · {{ $r->nights }} n. · {{ $r->reference }}</div></div>
                <div class="d-flex gap-2 align-items-center">@status($r->status)@if($r->status === 'confirmed')<a class="btn btn-sm btn-primary" href="{{ route('admin.reservations.checkin', $r) }}">Check-in</a>@endif</div></div>
        @empty<div class="list-group-item text-secondary">Aucune arrivée attendue.</div>@endforelse</div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">En séjour ({{ $inHouse->count() }})</h3></div><div class="list-group list-group-flush">
        @forelse($inHouse as $s)
            <div class="list-group-item d-flex justify-content-between align-items-center"><div><a href="{{ route('admin.stays.show', $s) }}">{{ $s->customer->full_name }}</a><div class="small text-secondary">ch. {{ $s->room->number }} · départ {{ $s->end_date->format('d/m') }}</div></div>
                <div class="d-flex gap-2">@if($s->end_date->lte(today()))<span class="badge bg-orange-lt">Départ dû</span>@endif<a class="btn btn-sm" href="{{ route('admin.stays.checkout', $s) }}">Départ</a></div></div>
        @empty<div class="list-group-item text-secondary">Aucun séjour en cours.</div>@endforelse</div></div></div>
</div>
@endsection
