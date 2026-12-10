@extends('layouts.public')
@section('title', 'Réserver')
@section('content')
@php $m = \App\Support\Money::class; @endphp
<div class="container py-5">
    <div class="d-flex gap-4 mb-4 flex-wrap"><span class="step"><b>1</b> Chambre & dates</span><span class="step on"><b>2</b> Vos informations</span><span class="step"><b>3</b> Paiement</span></div>
    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('public.book.store') }}" enctype="multipart/form-data" class="panel">
                @csrf
                <input type="hidden" name="room_id" value="{{ $room->id }}">
                <input type="hidden" name="check_in_date" value="{{ $q['arrivee'] }}">
                <input type="hidden" name="check_out_date" value="{{ $q['depart'] }}">
                <h2 class="h4 mb-3">Vos informations</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nom *</label><input name="last_name" class="form-control" value="{{ old('last_name') }}" required maxlength="100"></div>
                    <div class="col-md-6"><label class="form-label">Prénom *</label><input name="first_name" class="form-control" value="{{ old('first_name') }}" required maxlength="100"></div>
                    <div class="col-md-6"><label class="form-label">Téléphone *</label><input name="phone" type="tel" class="form-control" placeholder="+229 ..." value="{{ old('phone') }}" required></div>
                    <div class="col-md-6"><label class="form-label">E-mail <span class="text-secondary small">(facultatif)</span></label><input name="email" type="email" class="form-control" value="{{ old('email') }}"></div>
                    <div class="col-md-6">
                        <label class="form-label">Nombre de personnes *</label>
                        <select name="guests_count" class="form-select">@foreach(range(1, $room->capacity) as $n)<option value="{{ $n }}" @selected(old('guests_count', $q['personnes'] ?? 1) == $n)>{{ $n }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pièce d'identité <span class="text-secondary small">(si demandée)</span></label>
                        <select name="id_type" class="form-select"><option value="">—</option>@foreach(['CNI', 'Passeport', 'Permis de conduire', 'Carte d\'électeur', 'Autre'] as $t)<option @selected(old('id_type') === $t)>{{ $t }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Numéro de la pièce</label><input name="id_number" class="form-control" value="{{ old('id_number') }}"></div>
                    <div class="col-md-6"><label class="form-label">Photo / scan de la pièce</label><input type="file" name="id_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
                    <div class="col-12"><label class="form-label">Observations</label><textarea name="special_requests" rows="3" class="form-control" maxlength="1000">{{ old('special_requests') }}</textarea></div>
                </div>
                <button class="btn btn-gh mt-4 w-100">Continuer vers le paiement</button>
                <div class="small text-secondary mt-2">Vos données servent uniquement à gérer votre séjour.</div>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="panel">
                <div class="small text-uppercase text-secondary">{{ $room->type->name }}</div>
                <h2 class="h4">{{ $room->name ?: 'Chambre ' . $room->number }}</h2>
                <div class="recap-row"><span>Arrivée</span><span>{{ \Carbon\Carbon::parse($q['arrivee'])->format('d/m/Y') }} dès {{ \App\Models\Setting::get('checkin_hour') }}h00</span></div>
                <div class="recap-row"><span>Départ</span><span>{{ $quote['check_out']->format('d/m/Y \à H\hi') }}</span></div>
                <div class="recap-row"><span>Nombre de nuits</span><span>{{ $quote['nights'] }}</span></div>
                <div class="recap-row"><span>Prix par nuit</span><span>{{ $m::fmt($quote['rate']) }}</span></div>
                <div class="recap-row recap-total"><span>Montant total</span><span>{{ $m::fmt($quote['total']) }}</span></div>
                <div class="recap-row"><span>À verser maintenant ({{ $m::pct($quote['deposit_pct']) }} %)</span><strong>{{ $m::fmt($quote['deposit']) }}</strong></div>
                <div class="recap-row"><span>Solde à régler à la réception</span><span>{{ $m::fmt($quote['balance']) }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
