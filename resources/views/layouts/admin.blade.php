<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') · {{ \App\Models\Setting::get('guesthouse_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $user = auth()->user();
    $toVerify = $user->can('reservations.verify_payment') ? \App\Models\Payment::where('status', 'declared')->count() : 0;
    $barRoute = $user->can('bar.sell') ? 'admin.bar' : 'admin.bar.refrigerator';
    $barPermission = $user->can('bar.sell') ? 'bar.sell' : 'cashier.use';
    $menu = [
        ['Pilotage', [
            ['Tableau de bord', 'admin.dashboard', 'ti-layout-dashboard', 'dashboard.view', 'admin.dashboard'],
        ]],
        ['Hébergement', [
            ['Réservations', 'admin.reservations', 'ti-calendar-event', 'reservations.view', 'admin.reservations*'],
            ['Chambres', 'admin.rooms', 'ti-bed', 'rooms.view', 'admin.rooms*'],
            ['Réfrigérateur', 'admin.minibar', 'ti-bottle', 'minibar.manage', 'admin.minibar*'],
            ['Clients', 'admin.customers', 'ti-users', 'stays.manage', 'admin.customers*'],
        ]],
        ['Ventes', [
            ['Caisse', 'admin.cashier', 'ti-cash', 'cashier.use', 'admin.cashier*'],
            ['Factures', 'admin.invoices', 'ti-file-invoice', 'invoices.view', 'admin.invoices*'],
            ['Bar – commandes', $barRoute, 'ti-glass-full', $barPermission, 'admin.bar*'],
        ]],
        ['Administration', [
            ['Utilisateurs', 'admin.users', 'ti-user-cog', 'users.manage', 'admin.users*'],
            ['Rôles & permissions', 'admin.roles', 'ti-shield-lock', 'users.manage', 'admin.roles*'],
            ['Paramètres', 'admin.settings', 'ti-settings', 'settings.manage', 'admin.settings*'],
            ['Journal d\'audit', 'admin.audit', 'ti-history', 'audit.view', 'admin.audit'],
        ]],
    ];
@endphp
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
            <h1 class="navbar-brand navbar-brand-autodark">
                <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">
                    <img src="{{ \App\Models\Setting::logoUrl() }}" width="30" height="30" alt="" class="me-2">
                    <span style="font-size:1rem">{{ \App\Models\Setting::get('guesthouse_name') }}</span>
                </a>
            </h1>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-2">
                    @foreach($menu as [$group, $items])
                        @php $visible = collect($items)->filter(fn ($i) => $user->can($i[3])); @endphp
                        @if($visible->isNotEmpty())
                            <li class="nav-section">{{ $group }}</li>
                            @foreach($visible as [$label, $route, $icon, $perm, $pattern])
                                <li class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                                    <a class="nav-link" href="{{ route($route) }}">
                                        <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti {{ $icon }}"></i></span>
                                        <span class="nav-link-title">{{ $label }}</span>
                                        @if($route === 'admin.reservations' && $toVerify)<span class="badge bg-yellow ms-auto">{{ $toVerify }}</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none bg-white border-bottom">
        <div class="container-fluid">
                <div class="ms-auto d-flex align-items-center gap-3">
                    <a href="{{ route('home') }}" target="_blank" class="text-secondary small text-decoration-none"><i class="ti ti-external-link"></i> Site public</a>
                    <div class="dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown">
                            <span class="avatar avatar-sm bg-primary-lt">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <div class="d-none d-xl-block ps-2 text-start"><div>{{ $user->name }}</div><div class="mt-1 small text-secondary">{{ $user->role?->label }}</div></div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="ti ti-logout me-2"></i>Se déconnecter</button></form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-header d-print-none">
            <div class="container-fluid">
                <div class="row g-2 align-items-center">
                    <div class="col"><h2 class="page-title">@yield('title', 'Tableau de bord')</h2></div>
                    <div class="col-auto ms-auto d-flex gap-2">@yield('actions')</div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-fluid">@yield('content')</div>
        </div>
    </div>
</div>

<div id="flash" hidden
     data-success="{{ session('success') }}" data-error="{{ session('error') }}"
     @if($errors->any()) data-errors="{{ json_encode($errors->all()) }}" @endif></div>
@if(session('ticket_url'))
    <script>document.addEventListener('DOMContentLoaded',()=>{const a=document.createElement('a');a.href=@json(session('ticket_url'));a.target='_blank';a.textContent='Imprimer le ticket';a.className='btn btn-sm btn-light ms-2';const z=document.createElement('div');z.className='position-fixed bottom-0 end-0 p-3';z.style.zIndex=1900;z.innerHTML='<div class="alert alert-important alert-success mb-0 d-flex align-items-center"><i class="ti ti-printer me-2"></i>Ticket prêt</div>';z.firstChild.appendChild(a);document.body.appendChild(z);setTimeout(()=>z.remove(),20000);});</script>
@endif
@stack('scripts')
</body>
</html>
