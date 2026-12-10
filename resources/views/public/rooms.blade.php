@extends('layouts.public')
@section('title', 'Nos chambres')
@section('content')
<div class="container py-5">
    <h1 class="mb-4">Nos chambres</h1>
    @include('public.partials.search')
    <div class="mt-4">
        @if($searched)
            <p class="text-secondary">{{ $rooms->count() }} chambre(s) disponible(s) du {{ \Carbon\Carbon::parse($q['arrivee'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($q['depart'])->format('d/m/Y') }}.</p>
        @else
            <p class="text-secondary">Indiquez vos dates pour voir uniquement les chambres réellement disponibles.</p>
        @endif
        <div class="row g-4">
            @forelse($rooms as $room)
                <div class="col-md-6 col-lg-4">
                    @if($searched) @php $quote = $quotes[$room->id]; @endphp @include('public.partials.room-card', ['quote' => $quote]) @else @include('public.partials.room-card') @endif
                </div>
            @empty
                <div class="col-12"><div class="panel text-center">Aucune chambre disponible pour ces dates. Essayez d'autres dates ou réduisez le nombre de personnes.</div></div>
            @endforelse
        </div>
    </div>
</div>
@endsection
