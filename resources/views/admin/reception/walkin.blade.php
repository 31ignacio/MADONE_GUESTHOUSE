@extends('layouts.admin')
@section('title', 'Client de passage')
@section('content')
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label">Nombre de nuits</label><input type="number" name="nuits" min="1" max="90" value="{{ $nights }}" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label">Personnes</label><input type="number" name="personnes" min="1" max="20" value="{{ $guests }}" class="form-control"></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Chambres prêtes</button></div>
    <div class="col-md-3 small text-secondary">Du {{ today()->format('d/m/Y') }} au {{ today()->addDays($nights)->format('d/m/Y') }} · seules les chambres propres et libres sont proposées.</div>
</div></form>
<form method="POST" action="{{ route('admin.reception.walkin.store') }}" enctype="multipart/form-data" class="row row-cards">
    @csrf <input type="hidden" name="nights" value="{{ $nights }}"><input type="hidden" name="guests_count" value="{{ $guests }}">
    <div class="col-lg-5"><div class="card"><div class="card-header"><h3 class="card-title">Chambre</h3></div><div class="list-group list-group-flush">
        @forelse($rooms as $room)<label class="list-group-item d-flex gap-3 align-items-center"><input type="radio" class="form-check-input m-0" name="room_id" value="{{ $room->id }}" required><span class="flex-fill"><strong>{{ $room->number }}</strong> · {{ $room->type->name }}</span><span class="small text-end">@money($room->currentRate())/nuit<br><strong>@money($room->currentRate() * $nights)</strong></span></label>
        @empty<div class="list-group-item text-secondary">Aucune chambre prête et libre. Vérifiez l'état de nettoyage.</div>@endforelse</div></div></div>
    <div class="col-lg-7"><div class="card"><div class="card-header"><h3 class="card-title">Client</h3></div><div class="card-body"><div class="row g-2">
        <div class="col-md-6"><input name="last_name" class="form-control" placeholder="Nom *" required value="{{ old('last_name') }}"></div><div class="col-md-6"><input name="first_name" class="form-control" placeholder="Prénom *" required value="{{ old('first_name') }}"></div>
        <div class="col-md-6"><input name="phone" class="form-control" placeholder="Téléphone *" required value="{{ old('phone') }}"></div><div class="col-md-6"><input name="email" type="email" class="form-control" placeholder="E-mail"></div>
        <div class="col-md-6"><select name="id_type" class="form-select"><option value="">Type de pièce…</option>@foreach(['CNI', 'Passeport', 'Permis', 'Carte d\'électeur', 'Autre'] as $t)<option>{{ $t }}</option>@endforeach</select></div><div class="col-md-6"><input name="id_number" class="form-control" placeholder="N° de la pièce"></div>
        <div class="col-12"><input type="file" name="id_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
        @for($i = 1; $i < $guests; $i++)<div class="col-12"><input name="occupants[]" class="form-control" placeholder="Occupant supplémentaire {{ $i }}"></div>@endfor
        <div class="col-12"><textarea name="notes" rows="2" class="form-control" placeholder="Observations"></textarea></div>
    </div></div><div class="card-footer"><div class="small text-secondary mb-2">Le séjour démarre immédiatement. L'encaissement se fait ensuite depuis la fiche du séjour.</div><button class="btn btn-primary w-100" @disabled($rooms->isEmpty())>Enregistrer et imprimer le ticket</button></div></div></div>
</form>
@endsection
