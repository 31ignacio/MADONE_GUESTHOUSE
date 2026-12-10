@php $cover = $room->coverUrl(); $link = route('public.room', array_filter(['room' => $room->id, 'arrivee' => $q['arrivee'] ?? null, 'depart' => $q['depart'] ?? null, 'personnes' => $q['personnes'] ?? null])); @endphp
<div class="room-card">
    <a href="{{ $link }}" class="photo" aria-label="Voir {{ $room->name ?: 'la chambre ' . $room->number }}">
        @if($cover)
            <img src="{{ $cover }}" alt="Chambre {{ $room->number }} à {{ \App\Models\Setting::get('guesthouse_name') }}" loading="lazy">
        @else
            <span class="photo-empty"><span class="photo-empty-mark" aria-hidden="true"></span>Photos à ajouter</span>
        @endif
    </a>
    <div class="body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="small text-uppercase text-secondary">{{ $room->type->name }}</div>
                <h3 class="h5 mb-1"><a href="{{ $link }}" class="text-decoration-none text-reset">{{ $room->name ?: 'Chambre ' . $room->number }}</a></h3>
            </div>
            <div class="text-end"><div class="price">{{ \App\Support\Money::fmt($room->currentRate()) }}</div><div class="small text-secondary">/ nuit</div></div>
        </div>
        <div class="my-2">
            <span class="chip">{{ $room->capacity }} pers. max</span>
            @foreach(array_slice($room->amenities ?? [], 0, 3) as $a)<span class="chip">{{ $a }}</span>@endforeach
        </div>
        <div class="mt-auto pt-2">
            @isset($quote)
                <div class="small text-secondary mb-2">{{ $quote['nights'] }} nuit(s) · total <strong>{{ \App\Support\Money::fmt($quote['total']) }}</strong></div>
                <a class="btn btn-gh w-100" href="{{ route('public.book', ['room' => $room->id, 'arrivee' => $q['arrivee'], 'depart' => $q['depart'], 'personnes' => $q['personnes'] ?? 1]) }}">Réserver cette chambre</a>
            @else
                <a class="btn btn-outline-gh w-100" href="{{ $link }}">Voir la chambre</a>
            @endisset
        </div>
    </div>
</div>
