@extends('layouts.admin')
@section('title', 'Tableau de bord')

@section('actions')
    <div class="d-flex flex-wrap gap-2">
        <div class="btn-group">
            @foreach(['today' => 'Aujourd\'hui', 'week' => 'Semaine', 'month' => 'Mois'] as $k => $l)
                <a href="{{ route('admin.dashboard', ['periode' => $k]) }}" class="btn btn-sm {{ $key === $k ? 'btn-primary' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
        <form method="GET" class="d-flex gap-1">
            <input type="hidden" name="periode" value="custom">
            <input type="date" name="du" class="form-control form-control-sm" style="width:auto" value="{{ $from->toDateString() }}">
            <input type="date" name="au" class="form-control form-control-sm" style="width:auto" value="{{ $to->toDateString() }}">
            <button class="btn btn-sm {{ $key === 'custom' ? 'btn-primary' : '' }}">OK</button>
        </form>
    </div>
@endsection

@section('content')
@php
    $segments = [
        ['available', 'bg-green', 'Disponibles', $counts['available']],
        ['reserved', 'bg-orange', 'Réservées', $counts['reserved']],
        ['occupied', 'bg-blue', 'Occupées', $counts['occupied']],
        ['cleaning', 'bg-azure', 'À nettoyer', $counts['cleaning']],
        ['maintenance', 'bg-red', 'Maintenance', $counts['maintenance']],
    ];
@endphp

<style>
    .room-bar { display: flex; height: 8px; gap: 2px; border-radius: 4px; overflow: hidden; background: #eef0f2; }
    .room-bar span { display: block; min-width: 4px; }
    .legend-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: .35rem; }
</style>

<p class="text-secondary mb-3">Période : <strong>{{ $label }}</strong></p>

@if($toVerify)
    <div class="alert alert-warning py-2">
        {{ $toVerify }} paiement{{ $toVerify > 1 ? 's' : '' }} à vérifier.
        <a href="{{ route('admin.reservations', ['statut' => 'payment_to_verify']) }}" class="alert-link">Voir</a>
    </div>
@endif
@if($lowStock)
    <div class="alert alert-warning py-2">
        {{ $lowStock }} produit{{ $lowStock > 1 ? 's' : '' }} du bar sous le seuil d'alerte.
        @can('bar.manage')<a href="{{ route('admin.bar.products') }}" class="alert-link">Voir le stock</a>@endcan
    </div>
@endif

<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body"><div class="row align-items-center">
            <div class="col-auto"><span class="avatar bg-primary-lt"><i class="ti ti-bed"></i></span></div>
            <div class="col"><div class="subheader">CA hébergement</div><div class="h3 mb-0">@money($revenue['lodging'])</div><div class="text-secondary small">factures émises</div></div>
        </div></div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body"><div class="row align-items-center">
            <div class="col-auto"><span class="avatar bg-primary-lt"><i class="ti ti-glass-full"></i></span></div>
            <div class="col"><div class="subheader">CA bar</div><div class="h3 mb-0">@money($revenue['bar'])</div><div class="text-secondary small">ventes et imputations facturées</div></div>
        </div></div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body"><div class="row align-items-center">
            <div class="col-auto"><span class="avatar bg-green-lt"><i class="ti ti-cash"></i></span></div>
            <div class="col"><div class="subheader">Encaissé (net)</div><div class="h3 mb-0">@money($cash['net'])</div><div class="text-secondary small">dont remboursé : @money($cash['refunded'])</div></div>
        </div></div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body"><div class="row align-items-center">
            <div class="col-auto"><span class="avatar {{ $recv['total'] > 0 ? 'bg-red-lt' : 'bg-secondary-lt' }}"><i class="ti ti-receipt-2"></i></span></div>
            <div class="col"><div class="subheader">Créances clients</div><div class="h3 mb-0 {{ $recv['total'] > 0 ? 'text-danger' : '' }}">@money($recv['total'])</div><div class="text-secondary small">{{ $recv['rows']->count() }} séjour(s) à solder</div></div>
        </div></div></div>
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title">Chambres</h3>
                <div class="card-actions text-secondary small">{{ $counts['total'] }} au total</div>
            </div>
            <div class="card-body">
                <div class="room-bar mb-2">
                    @foreach($segments as [$k, $bg, $l, $n])@if($n > 0)<span class="{{ $bg }}" style="flex: {{ $n }}"></span>@endif @endforeach
                </div>
                <div class="d-flex flex-wrap gap-3 small text-secondary mb-3">
                    @foreach($segments as [$k, $bg, $l, $n])<span><i class="legend-dot {{ $bg }}"></i>{{ $l }} <strong class="text-body">{{ $n }}</strong></span>@endforeach
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($rooms as $room)
                        @php
                            $blocked = in_array($room->operational_state, ['maintenance', 'out_of_service']);
                            $s = $blocked ? 'blocked' : ($statuses[$room->id] ?? 'available');
                        @endphp
                        <div class="room-tile {{ $s }}" title="{{ $room->type->name }}">
                            <strong>{{ $room->number }}</strong>
                            <small>{{ $blocked ? \App\Support\Status::label($room->operational_state) : \App\Support\Status::label($statuses[$room->id] ?? 'available') }}</small>
                            @if(!$blocked && $room->operational_state !== 'clean')<small class="text-orange">{{ \App\Support\Status::label($room->operational_state) }}</small>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Aujourd'hui</h3></div>
            <div class="list-group list-group-flush">
                <a href="{{ route('admin.reception') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Arrivées <span class="badge bg-secondary-lt">{{ $arrivals->count() }}</span></a>
                <a href="{{ route('admin.reception') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Départs <span class="badge bg-secondary-lt">{{ $departures->count() }}</span></a>
                <a href="{{ route('admin.reception') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Séjours en cours <span class="badge bg-secondary-lt">{{ $activeStays }}</span></a>
                <a href="{{ route('admin.reservations', ['statut' => 'pending_payment']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Réservations en attente de paiement <span class="badge bg-secondary-lt">{{ $pending }}</span></a>
                <a href="{{ route('admin.reservations', ['statut' => 'payment_to_verify']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Paiements à vérifier <span class="badge {{ $toVerify ? 'bg-yellow' : 'bg-secondary-lt' }}">{{ $toVerify }}</span></a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Arrivées attendues</h3></div>
            <div class="list-group list-group-flush">
                @forelse($arrivals as $a)
                    <a href="{{ route('admin.reservations.show', $a) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>{{ $a->customer->full_name }} <span class="text-secondary small">· ch. {{ $a->room->number }}</span></span>
                        @status($a->status)
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Aucune arrivée prévue.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Départs à traiter</h3></div>
            <div class="list-group list-group-flush">
                @forelse($departures as $s)
                    <a href="{{ route('admin.stays.show', $s) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>{{ $s->customer->full_name }} <span class="text-secondary small">· ch. {{ $s->room->number }}</span></span>
                        <span class="small text-secondary">{{ $s->end_date->format('d/m') }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Aucun départ en attente.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection