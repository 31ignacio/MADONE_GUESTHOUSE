@extends('layouts.admin')
@section('title', 'Check-in · ' . $res->reference)
@section('content')
@php $paid = $res->verifiedPaid(); @endphp
<div class="row row-cards">
    <div class="col-lg-5"><div class="card"><div class="card-body">
        <div class="stat-label">Client</div><div class="h3">{{ $res->customer->full_name }}</div>
        <div class="text-secondary mb-3">{{ $res->customer->phone }}</div>
        <div class="d-flex justify-content-between"><span>Arrivée prévue</span><span>{{ $res->check_in_date->format('d/m/Y') }}</span></div>
        <div class="d-flex justify-content-between"><span>Départ prévu</span><span>{{ $res->check_out_at->format('d/m/Y H:i') }}</span></div>
        <div class="d-flex justify-content-between"><span>Nuitées</span><span>{{ $res->nights }}</span></div>
        <div class="d-flex justify-content-between"><span>Tarif / nuit (figé)</span><span>@money($res->unit_price)</span></div>
        <hr class="my-2"><div class="d-flex justify-content-between"><strong>Total</strong><strong>@money($res->total_amount)</strong></div>
        <div class="d-flex justify-content-between"><span>Déjà payé</span><span class="text-success">@money($paid)</span></div>
        <div class="d-flex justify-content-between"><span>Reste à régler</span><strong>@money($res->total_amount - $paid)</strong></div>
        @if($res->status !== 'confirmed')<div class="alert alert-warning mt-3 mb-0">Statut : {{ \App\Support\Status::label($res->status) }}. Le check-in n'est possible que pour une réservation confirmée.</div>@endif
    </div></div></div>
    <div class="col-lg-7"><form method="POST" action="{{ route('admin.reservations.checkin.store', $res) }}" class="card">@csrf
        <div class="card-header"><h3 class="card-title">Validation de l'arrivée</h3></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label">Chambre attribuée</label><select name="room_id" class="form-select">@foreach($rooms as $room)<option value="{{ $room->id }}" @selected($room->id === $res->room_id)>{{ $room->number }} · {{ $room->type->name }} · {{ \App\Support\Status::label($room->operational_state) }}</option>@endforeach</select><div class="form-hint">La chambre doit être « propre ». Le tarif réservé est conservé.</div></div>
            @for($i = 1; $i < $res->guests_count; $i++)<div class="col-md-6"><label class="form-label">Occupant supplémentaire {{ $i }}</label><input name="occupants[]" class="form-control"></div>@endfor
            <div class="col-12"><label class="form-label">Observations</label><textarea name="notes" rows="2" class="form-control"></textarea></div>
        </div></div>
        <div class="card-footer text-end"><a class="btn" href="{{ route('admin.reservations.show', $res) }}">Retour</a> <button class="btn btn-primary" @disabled($res->status !== 'confirmed')>Valider le check-in et imprimer le ticket</button></div>
    </form></div>
</div>
@endsection
