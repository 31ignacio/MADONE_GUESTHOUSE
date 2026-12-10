@extends('layouts.admin')
@section('title', 'Rapports')
@section('actions')
    <div class="btn-group">@foreach(['today' => 'Aujourd\'hui', 'week' => 'Semaine', 'month' => 'Mois'] as $k => $l)<a href="{{ route('admin.reports', ['periode' => $k]) }}" class="btn btn-sm {{ $key === $k ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $l }}</a>@endforeach</div>
    <form class="d-flex gap-1" method="GET"><input type="hidden" name="periode" value="custom"><input type="date" name="du" class="form-control form-control-sm" value="{{ $from->toDateString() }}"><input type="date" name="au" class="form-control form-control-sm" value="{{ $to->toDateString() }}"><button class="btn btn-sm">OK</button></form>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports.export', request()->query()) }}"><i class="ti ti-download me-1"></i>Export CSV</a>
@endsection
@section('content')
<div class="text-secondary small mb-3">Période : <strong>{{ $label }}</strong>. Le chiffre d'affaires correspond aux factures émises (hors annulées) et aux ventes du bar encaissées sur place ; l'encaissé correspond aux paiements validés ; les créances sont les soldes restant dus.</div>
<div class="row row-cards mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="stat-label">CA total</div><div class="stat-value">@money($revenue['total'])</div><div class="small text-secondary">Hébergement @money($revenue['lodging']) · Réfrigérateur @money($revenue['minibar']) · Bar @money($revenue['bar'])</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="stat-label">Encaissé net</div><div class="stat-value">@money($cash['net'])</div><div class="small text-secondary">Remboursé : @money($cash['refunded'])</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="stat-label">Créances (cumul)</div><div class="stat-value text-danger">@money($recv['total'])</div></div></div></div>
</div>
<div class="row row-cards">
    <div class="col-md-6"><div class="card"><div class="card-header"><h3 class="card-title">Encaissements par moyen</h3></div><div class="list-group list-group-flush">
        @forelse($cash['by_method'] as $m => $v)<div class="list-group-item d-flex justify-content-between"><span>@pm($m)</span><strong>@money($v)</strong></div>@empty<div class="list-group-item text-secondary">Aucun encaissement.</div>@endforelse</div></div></div>
    <div class="col-md-6"><div class="card"><div class="card-header"><h3 class="card-title">Activité</h3></div><div class="list-group list-group-flush">
        <div class="list-group-item d-flex justify-content-between"><span>Séjours terminés</span><strong>{{ $stays }}</strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Pénalités de départ anticipé</span><strong>@money($penalties)</strong></div></div></div></div>
</div>
@endsection
