@extends('layouts.admin')
@section('title', 'Nouvelle réservation')
@section('content')
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label">Arrivée</label><input type="date" name="arrivee" class="form-control" min="{{ today()->toDateString() }}" value="{{ $q['arrivee'] ?? '' }}" required></div>
    <div class="col-6 col-md-3"><label class="form-label">Départ</label><input type="date" name="depart" class="form-control" min="{{ today()->addDay()->toDateString() }}" value="{{ $q['depart'] ?? '' }}" required></div>
    <div class="col-6 col-md-3"><label class="form-label">Personnes</label><input type="number" name="personnes" min="1" max="20" class="form-control" value="{{ $q['personnes'] ?? 1 }}"></div>
    <div class="col-6 col-md-3"><button class="btn btn-primary w-100">Chercher les chambres libres</button></div>
</div></form>

@if(!empty($q['arrivee']) && !empty($q['depart']))
<form method="POST" action="{{ route('admin.reservations.store') }}" enctype="multipart/form-data" class="row row-cards">
    @csrf
    <input type="hidden" name="check_in_date" value="{{ $q['arrivee'] }}"><input type="hidden" name="check_out_date" value="{{ $q['depart'] }}">
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Chambre disponible ({{ $rooms->count() }})</h3></div>
        <div class="list-group list-group-flush">
            @forelse($rooms as $room)
                <label class="list-group-item d-flex gap-3 align-items-center"><input class="form-check-input m-0" type="radio" name="room_id" value="{{ $room->id }}" required @checked(old('room_id') == $room->id)>
                    <span class="flex-fill"><strong>{{ $room->number }}</strong> · {{ $room->type->name }} <span class="text-secondary small">({{ $room->capacity }} pers.)</span></span>
                    <span class="text-end small">{{ $quotes[$room->id]['nights'] }} n. × @money($quotes[$room->id]['rate'])<br><strong>@money($quotes[$room->id]['total'])</strong></span></label>
            @empty<div class="list-group-item text-secondary">Aucune chambre libre sur cette période.</div>@endforelse
        </div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Client</h3></div><div class="card-body"><div class="row g-2">
        <div class="col-md-6"><input name="last_name" class="form-control" placeholder="Nom *" value="{{ old('last_name') }}" required></div>
        <div class="col-md-6"><input name="first_name" class="form-control" placeholder="Prénom *" value="{{ old('first_name') }}" required></div>
        <div class="col-md-6"><input name="phone" class="form-control" placeholder="Téléphone *" value="{{ old('phone') }}" required></div>
        <div class="col-md-6"><input name="email" type="email" class="form-control" placeholder="E-mail" value="{{ old('email') }}"></div>
        <div class="col-md-4"><input name="guests_count" type="number" min="1" class="form-control" placeholder="Personnes" value="{{ old('guests_count', $q['personnes'] ?? 1) }}" required></div>
        <div class="col-md-4"><select name="id_type" class="form-select"><option value="">Pièce…</option>@foreach(['CNI', 'Passeport', 'Permis', 'Carte d\'électeur', 'Autre'] as $t)<option>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-4"><input name="id_number" class="form-control" placeholder="N° pièce"></div>
        <div class="col-12"><input type="file" name="id_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
        <div class="col-12"><textarea name="special_requests" rows="2" class="form-control" placeholder="Observations"></textarea></div>
    </div></div>
    <div class="card-footer"><div class="small text-secondary mb-2">Une réservation créée à la réception est confirmée immédiatement ; l'acompte peut être encaissé ensuite depuis sa fiche.</div><button class="btn btn-primary w-100">Enregistrer la réservation</button></div></div></div>
</form>
@endif
@endsection
