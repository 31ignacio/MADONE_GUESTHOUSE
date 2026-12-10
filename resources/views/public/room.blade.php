@extends('layouts.public')
@section('title', ($room->name ?: 'Chambre ' . $room->number))
@section('content')
<div class="container py-5">
    <a href="{{ route('public.rooms', array_filter(['arrivee' => $q['arrivee'] ?? null, 'depart' => $q['depart'] ?? null])) }}" class="small">← Toutes les chambres</a>
    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            @php $imgs = $room->images; @endphp
            @if($imgs->isNotEmpty())
                <div id="gallery" class="carousel slide room-carousel" data-bs-ride="{{ $imgs->count() > 1 ? 'carousel' : 'false' }}" data-bs-interval="4500" data-bs-pause="hover" aria-label="Photos de {{ $room->label }}">
                    <div class="carousel-inner">
                        @foreach($imgs as $i => $img)
                            <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                                <button type="button" class="room-gallery-open" data-bs-toggle="modal" data-bs-target="#room-photo-lightbox" data-photo-url="{{ $img->url() }}" data-photo-alt="Photo {{ $i + 1 }} de la chambre {{ $room->number }}" aria-label="Agrandir la photo {{ $i + 1 }}">
                                    <img src="{{ $img->url() }}" class="d-block w-100 room-gallery-image" alt="Photo {{ $i + 1 }} de la chambre {{ $room->number }}" @if($i > 0) loading="lazy" @endif>
                                    <span class="room-gallery-hint">Cliquer pour agrandir</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    @if($imgs->count() > 1)
                        <div class="carousel-indicators">
                            @foreach($imgs as $i => $img)
                                <button type="button" data-bs-target="#gallery" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" @if($i === 0) aria-current="true" @endif aria-label="Afficher la photo {{ $i + 1 }}"></button>
                            @endforeach
                        </div>
                    @endif
                    @if($imgs->count() > 1)
                        <button class="carousel-control-prev" type="button" data-bs-target="#gallery" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                        <button class="carousel-control-next" type="button" data-bs-target="#gallery" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                    @endif
                </div>
                @if($imgs->isNotEmpty())
                    <div class="modal fade room-lightbox" id="room-photo-lightbox" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-xl room-lightbox-dialog">
                            <div class="modal-content">
                                <button type="button" class="btn-close room-lightbox-close" data-bs-dismiss="modal" aria-label="Fermer la photo"></button>
                                <div class="modal-body p-2 p-md-3">
                                    <img class="room-lightbox-image" src="" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <div class="room-card"><div class="photo photo-detail-empty"><span class="photo-empty"><span class="photo-empty-mark" aria-hidden="true"></span>Photos à ajouter</span></div></div>
            @endif
        </div>
        <div class="col-lg-5">
            <div class="small text-uppercase text-secondary">{{ $room->type->name }}</div>
            <h1 class="h2">{{ $room->name ?: 'Chambre ' . $room->number }}</h1>
            <div class="price mb-3">{{ \App\Support\Money::fmt($room->currentRate()) }} <span class="small text-secondary fw-normal">/ nuit</span></div>
            <p>{{ $room->description }}</p>
            <div class="mb-3"><span class="chip">{{ $room->capacity }} personne(s) maximum</span>@foreach($room->amenities ?? [] as $a)<span class="chip">{{ $a }}</span>@endforeach</div>

            <div class="panel">
                <form method="GET" action="{{ route('public.room', $room) }}" class="row g-2 align-items-end">
                    <div class="col-6"><label class="form-label small">Arrivée</label><input type="date" name="arrivee" class="form-control" min="{{ today()->toDateString() }}" value="{{ $q['arrivee'] ?? '' }}" required></div>
                    <div class="col-6"><label class="form-label small">Départ</label><input type="date" name="depart" class="form-control" min="{{ today()->addDay()->toDateString() }}" value="{{ $q['depart'] ?? '' }}" required></div>
                    <div class="col-12"><button class="btn btn-outline-gh w-100">Vérifier la disponibilité</button></div>
                </form>
                @if($quote)
                    <hr>
                    @if($free)
                        <div class="recap-row"><span>{{ $quote['nights'] }} nuit(s) × {{ \App\Support\Money::fmt($quote['rate']) }}</span><span>{{ \App\Support\Money::fmt($quote['total']) }}</span></div>
                        <div class="recap-row"><span>À verser pour confirmer</span><strong>{{ \App\Support\Money::fmt($quote['deposit']) }}</strong></div>
                        <a class="btn btn-gh w-100 mt-3" href="{{ route('public.book', ['room' => $room->id, 'arrivee' => $q['arrivee'], 'depart' => $q['depart'], 'personnes' => $q['personnes'] ?? 1]) }}">Réserver</a>
                    @else
                        <div class="alert alert-warning mb-0">Cette chambre n'est pas disponible à ces dates.</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
    @if($imgs->isNotEmpty())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const modal = document.getElementById('room-photo-lightbox');
                    const image = modal?.querySelector('.room-lightbox-image');
                    if (!modal || !image) return;

                    modal.addEventListener('show.bs.modal', (event) => {
                        const trigger = event.relatedTarget;
                        if (!(trigger instanceof HTMLElement)) return;
                        image.src = trigger.dataset.photoUrl;
                        image.alt = trigger.dataset.photoAlt || '';
                    });
                    modal.addEventListener('hidden.bs.modal', () => {
                        image.removeAttribute('src');
                        image.alt = '';
                    });
                });
            </script>
        @endpush
    @endif
@endsection
