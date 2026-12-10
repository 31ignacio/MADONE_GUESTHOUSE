<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    <meta name="theme-color" content="#0f3d3a">
    <meta name="description" content="@yield('meta_description', 'Réservez votre chambre en ligne, sans compte, avec paiement Mobile Money. ' . \App\Models\Setting::get('guesthouse_name'))">
    <title>@yield('title', \App\Models\Setting::get('guesthouse_name'))</title>
    <script>document.documentElement.classList.add('pl-js');</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/public.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/public-live.css') }}?v=1">
</head>
<body class="pl-body @hasSection('hero') has-hero @endif">
@php
    $gh = \App\Models\Setting::class;
    $wa = preg_replace('/\D+/', '', (string) ($gh::get('whatsapp_number') ?: $gh::get('whatsapp') ?: $gh::get('phone')));
@endphp

<div class="pl-progress" aria-hidden="true"><span></span></div>

<div class="public-shell">
<header class="site-header pl-header" id="plHeader">
    <div class="container public-header-inner">
        <a href="{{ route('home') }}" class="site-brand">
            <img src="{{ $gh::logoUrl() }}" width="38" height="38" alt="Logo de {{ $gh::get('guesthouse_name') }}">
            <span class="site-brand-copy">
                <span class="brand">{{ $gh::get('guesthouse_name') }}</span>
                <span class="site-location">{{ $gh::get('address', 'Ouidah, Bénin') }}</span>
            </span>
        </a>

        <button class="pl-burger" type="button" id="plBurger" aria-expanded="false" aria-controls="plNav" aria-label="Ouvrir le menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="site-nav" id="plNav" aria-label="Navigation principale">
            <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Accueil</a>
            <a class="nav-link {{ request()->routeIs('public.rooms*') ? 'active' : '' }}" href="{{ route('public.rooms') }}">Nos chambres</a>
            <a class="nav-link {{ request()->routeIs('public.track*') ? 'active' : '' }}" href="{{ route('public.track') }}">Ma réservation</a>
            <a class="pl-cta" href="{{ route('public.rooms') }}">Réserver</a>
        </nav>
    </div>
</header>

<main class="public-main">@yield('content')</main>

<footer class="site-footer pl-footer">
    <div class="container footer-inner">
        <div class="pl-foot-brand">
            <div class="footer-brand">{{ $gh::get('guesthouse_name') }}</div>
            <div class="footer-location">{{ $gh::get('address', 'Ouidah, Bénin') }}</div>
            @if($gh::get('phone'))<div class="mt-1">Tél. <a href="tel:{{ preg_replace('/\s+/', '', $gh::get('phone')) }}">{{ $gh::get('phone') }}</a></div>@endif
        </div>
        <div class="pl-foot-links">
            <div class="pl-foot-title">Navigation</div>
            <a href="{{ route('public.rooms') }}">Nos chambres</a>
            <a href="{{ route('public.track') }}">Suivre ma réservation</a>
        </div>
        <div class="footer-hours">
            <div class="pl-foot-title">Horaires</div>
            <div>Arrivée à partir de {{ $gh::get('checkin_hour') }}h00</div>
            <div>Départ avant {{ $gh::get('checkout_hour') }}h00</div>
            <a href="{{ route('login') }}" class="small opacity-75">Espace personnel</a>
        </div>
    </div>
    <div class="container pl-foot-bottom">© {{ date('Y') }} {{ $gh::get('guesthouse_name') }}. Tous droits réservés.</div>
</footer>

@if($wa)
    <a class="pl-wa" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="Nous écrire sur WhatsApp">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 5v2h10V8H7zm0 4v2h7v-2H7z"/></svg>
    </a>
@endif

<div id="flash" hidden data-success="{{ session('success') }}" data-error="{{ session('error') }}" @if($errors->any()) data-errors="{{ json_encode($errors->all()) }}" @endif></div>
@stack('scripts')
<script src="{{ asset('js/public-live.js') }}?v=1" defer></script>
</div>
</body>
</html>
