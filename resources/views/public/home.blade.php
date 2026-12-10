@extends('layouts.public')
@section('content')
@php $q = []; @endphp
<section class="hero">
    <div class="container">
        <p class="hero-location">{{ \App\Models\Setting::get('address', 'Ouidah, Bénin') }}</p>
        <h1 class="mb-3">{{ \App\Models\Setting::get('guesthouse_name') }}</h1>
        <p class="hero-intro mb-4">Profitez d’un séjour paisible à Ouidah, au Bénin. Réservez votre chambre en quelques minutes, sans créer de compte.</p>
        @include('public.partials.search')
    </div>
</section>

<section class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h2 class="mb-0">Nos chambres</h2>
        <a href="{{ route('public.rooms') }}" class="small">Toutes les chambres →</a>
    </div>
    <div class="row g-4">
        @forelse($rooms as $room)
            <div class="col-md-6 col-lg-4">@include('public.partials.room-card')</div>
        @empty
            <p class="text-secondary">Les chambres seront bientôt disponibles à la réservation.</p>
        @endforelse
    </div>
</section>

<section class="container pb-4">
    <div class="row g-4 text-center">
        <div class="col-md-4"><div class="panel h-100"><h3 class="h5">Réservation simple</h3><p class="mb-0 text-secondary">Choisissez vos dates, votre chambre, et payez par Mobile Money.</p></div></div>
        <div class="col-md-4"><div class="panel h-100"><h3 class="h5">Acompte clair</h3><p class="mb-0 text-secondary">1 nuit : paiement intégral. Plusieurs nuits : {{ \App\Models\Setting::get('deposit_multi_pct') }} % à la réservation, le reste à l'arrivée.</p></div></div>
        <div class="col-md-4"><div class="panel h-100"><h3 class="h5">Confirmation rapide</h3><p class="mb-0 text-secondary">Notre équipe vérifie votre paiement puis confirme votre réservation.</p></div></div>
    </div>
</section>
@endsection
