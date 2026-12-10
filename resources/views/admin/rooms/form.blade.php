@extends('layouts.admin')
@section('title', $room->exists ? 'Chambre ' . $room->number : 'Nouvelle chambre')
@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <form method="POST" class="card" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}">
            @csrf @if($room->exists) @method('PUT') @endif
            <div class="card-body"><div class="row g-3">
                <div class="col-md-4"><label class="form-label">Numéro *</label><input name="number" class="form-control" value="{{ old('number', $room->number) }}" required></div>
                <div class="col-md-8"><label class="form-label">Nom (facultatif)</label><input name="name" class="form-control" value="{{ old('name', $room->name) }}"></div>
                <div class="col-md-6"><label class="form-label">Catégorie *</label><select name="room_type_id" class="form-select">@foreach($types as $t)<option value="{{ $t->id }}" @selected(old('room_type_id', $room->room_type_id) == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Capacité maximale *</label><input name="capacity" type="number" min="1" max="20" class="form-control" value="{{ old('capacity', $room->capacity) }}" required></div>
                <div class="col-md-6"><label class="form-label">Prix par nuit (FCFA) *</label><input name="price_per_night" type="number" min="0" class="form-control" value="{{ old('price_per_night', (int) $room->price_per_night) }}" required></div>
                <div class="col-md-6"><label class="form-label">Tarif spécial (FCFA)</label><input name="special_price" type="number" min="0" class="form-control" value="{{ old('special_price', $room->special_price !== null ? (int) $room->special_price : '') }}"><div class="form-hint">S'il est renseigné, il remplace le prix normal pour les nouvelles réservations.</div></div>
                <div class="col-12"><label class="form-label">Équipements (séparés par des virgules)</label><input name="amenities" class="form-control" value="{{ old('amenities', implode(', ', $room->amenities ?? [])) }}" placeholder="Climatisation, Wi-Fi, TV, Douche chaude"></div>
                <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control">{{ old('description', $room->description) }}</textarea></div>
                <div class="col-12"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active))><span class="form-check-label">Chambre active (visible à la réservation)</span></label></div>
            </div></div>
            <div class="card-footer text-end"><a href="{{ route('admin.rooms') }}" class="btn">Retour</a> <button class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
    <div class="col-lg-5">
        @if($room->exists)
        <div class="card"><div class="card-header"><h3 class="card-title">Photos</h3></div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    @forelse($room->images as $img)
                        <div class="col-6"><div class="position-relative"><img src="{{ $img->url() }}" class="rounded w-100 room-image-preview" alt="Photo de la chambre {{ $room->number }}">
                            <div class="mt-1 d-flex gap-1">
                                @if($img->is_cover)<span class="badge bg-green-lt">Couverture</span>@else<form method="POST" action="{{ route('admin.rooms.images.cover', $img) }}">@csrf<button class="btn btn-sm btn-outline-secondary py-0">Couverture</button></form>@endif
                                <form method="POST" action="{{ route('admin.rooms.images.destroy', $img) }}" data-confirm="Supprimer cette photo ?" data-danger>@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0"><i class="ti ti-trash"></i></button></form>
                            </div></div></div>
                    @empty<div class="col-12 text-secondary">Aucune photo.</div>@endforelse
                </div>
                <form method="POST" action="{{ route('admin.rooms.images.store', $room) }}" enctype="multipart/form-data">@csrf
                    <label class="form-label" for="room-photos">Ajouter plusieurs photos</label>
                    <input id="room-photos" type="file" name="photos[]" class="form-control mb-2" multiple accept="image/jpeg,image/png,image/webp" required>
                    <div class="form-hint mb-2">Jusqu’à 10 images par envoi (JPG, PNG ou WebP, 4 Mo maximum chacune). La première devient la couverture si aucune n’est définie.</div>
                    @error('photos')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-primary btn-sm">Ajouter les photos</button></form>
            </div></div>
        @else<div class="alert alert-info">Vous pourrez ajouter des photos après la création.</div>@endif
    </div>
</div>
@endsection
