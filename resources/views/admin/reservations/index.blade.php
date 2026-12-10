@extends('layouts.admin')
@section('title', 'Réservations')
@section('actions')
    @can('reservations.manage')
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rv-new"><i class="ti ti-plus me-1"></i>Nouvelle réservation</button>
    @endcan
@endsection

@section('content')
@php
    // Compteurs par statut (une seule requête)
    $counts = \App\Models\Reservation::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
    $all = (int) $counts->sum();
    $current = (string) request('statut', '');
    $keep = request()->only(['q', 'date']);   // les onglets conservent la recherche et la date

    $tabs = [
        ''                  => ['Toutes', null],
        'payment_to_verify' => ['À vérifier', 'yellow'],
        'pending_payment'   => ['En attente', 'orange'],
        'confirmed'         => ['Confirmées', 'green'],
        'checked_in'        => ['Arrivés', 'blue'],
        'completed'         => ['Terminées', 'secondary'],
        'cancelled'         => ['Annulées', 'red'],
        'expired'           => ['Expirées', 'secondary'],
    ];

    // Étiquette d'arrivée pour les réservations encore à venir
    $when = function ($r) {
        if (!in_array($r->status, ['pending_payment', 'payment_to_verify', 'confirmed'], true)) return null;
        $d = (int) round(today()->diffInDays($r->check_in_date, false));
        return match (true) {
            $d < 0   => ['Arrivée dépassée', 'red'],
            $d === 0 => ["Arrive aujourd'hui", 'green'],
            $d === 1 => ['Arrive demain', 'azure'],
            default  => ['Dans ' . $d . ' jours', 'secondary'],
        };
    };
    $initials = fn ($c) => mb_strtoupper(mb_substr((string) $c->first_name, 0, 1) . mb_substr((string) $c->last_name, 0, 1));
    $filtered = trim((string) request('q')) !== '' || $current !== '' || (string) request('date') !== '';
@endphp

<style>
    .rs-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; margin-bottom: 1rem; scrollbar-width: thin; }
    .rs-tab { display: inline-flex; align-items: center; gap: .5rem; padding: .45rem .9rem; border-radius: 999px; border: 1px solid #dbe3e1; background: #fff; color: #33403d; font-size: .86rem; font-weight: 600; text-decoration: none; white-space: nowrap; transition: border-color .15s, background .15s; }
    .rs-tab:hover { border-color: #165450; color: #165450; }
    .rs-tab .n { min-width: 1.5rem; padding: .05rem .45rem; border-radius: 999px; background: #eef2f1; color: #56635f; font-size: .74rem; text-align: center; }
    .rs-tab.on { background: #165450; border-color: #165450; color: #fff; }
    .rs-tab.on .n { background: rgba(255,255,255,.2); color: #fff; }
    .rs-tab.alert-tab:not(.on) .n { background: #f59f00; color: #fff; }

    .rs-filters { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; }
    @media (min-width: 768px) { .rs-filters { grid-template-columns: minmax(0, 1fr) 200px auto; align-items: center; } }
    .rs-search { position: relative; }
    .rs-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #8a9894; }
    .rs-search input { padding-left: 2.4rem; }
    .rs-actions { display: flex; gap: .5rem; }
    .rs-actions .btn { flex: 1; }

    .rs-table thead th { font-size: .7rem; letter-spacing: .07em; text-transform: uppercase; color: #6b7a76; background: #f7f9f8; white-space: nowrap; }
    .rs-table tbody tr { transition: background .12s; }
    .rs-table tbody tr:hover { background: #f7faf9; }
    .rs-table tbody tr.is-verify { box-shadow: inset 4px 0 0 #f59f00; background: #fffcf3; }
    .rs-ref { font-weight: 700; color: #165450; text-decoration: none; letter-spacing: .01em; }
    .rs-ref:hover { text-decoration: underline; }
    .rs-avatar { width: 36px; height: 36px; border-radius: 50%; background: #e6f0ef; color: #165450; font-size: .8rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .rs-room { display: inline-flex; align-items: center; justify-content: center; min-width: 2.4rem; padding: .2rem .55rem; border-radius: 8px; background: #165450; color: #fff; font-weight: 700; font-size: .85rem; }
    .rs-dates { white-space: nowrap; font-weight: 600; }
    .rs-money { font-weight: 700; white-space: nowrap; }

    /* Cartes mobiles */
    .rs-card { display: block; padding: 1rem; border-bottom: 1px solid #e6ebea; color: inherit; text-decoration: none; }
    .rs-card:last-child { border-bottom: 0; }
    .rs-card:hover { background: #f7faf9; color: inherit; }
    .rs-card.is-verify { box-shadow: inset 4px 0 0 #f59f00; background: #fffcf3; }
    .rs-card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: .75rem; }
    .rs-card-mid { display: flex; align-items: center; gap: .65rem; margin: .75rem 0; }
    .rs-card-foot { display: flex; justify-content: space-between; align-items: center; gap: .75rem; font-size: .88rem; }

    .rs-empty { text-align: center; padding: 3.5rem 1rem; color: #6b7a76; }
    .rs-empty i { font-size: 2.6rem; color: #b5c4c0; display: block; margin-bottom: .5rem; }

    /* ───────── Modale « Nouvelle réservation » ───────── */
    #rv-new .modal-header { border-bottom: 1px solid #e6ebea; }
    #rv-new .modal-body { background: #f7f9f8; }
    .rv-loading { opacity: .45; pointer-events: none; transition: opacity .15s; }
    .rv-box { background: #fff; border: 1px solid #e0e7e5; border-radius: 12px; padding: 1.1rem 1.2rem; }
    .rv-search { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .8rem; align-items: end; }
    @media (min-width: 768px) { .rv-search { grid-template-columns: repeat(3, minmax(0, 1fr)) auto; } }
    .rv-search .btn { min-height: 38px; }
    .rv-h { display: flex; align-items: center; gap: .6rem; font-weight: 700; margin-bottom: .8rem; flex-wrap: wrap; }
    .rv-h .n { width: 1.7rem; height: 1.7rem; border-radius: 50%; background: #165450; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; }
    .rv-h .badge { margin-left: auto; }
    .rv-rooms { display: grid; gap: .55rem; max-height: 440px; overflow-y: auto; padding: .15rem; }
    .rv-room-opt { display: block; margin: 0; cursor: pointer; }
    .rv-room-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .rv-room-card { display: flex; align-items: center; gap: .9rem; padding: .7rem .9rem; border: 2px solid #e0e7e5; border-radius: 12px; background: #fff; transition: border-color .15s, box-shadow .15s, background .15s; }
    .rv-room-opt:hover .rv-room-card { border-color: #9fc0bc; }
    .rv-room-opt input:checked + .rv-room-card { border-color: #165450; background: #f0f7f6; box-shadow: 0 0 0 3px rgba(22,84,80,.14); }
    .rv-room-opt input:focus-visible + .rv-room-card { box-shadow: 0 0 0 3px rgba(22,84,80,.35); }
    .rv-room-num { min-width: 3rem; height: 3rem; border-radius: 10px; background: #165450; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; flex: 0 0 auto; }
    .rv-room-info { flex: 1; min-width: 0; line-height: 1.25; }
    .rv-room-info small, .rv-room-price small { display: block; color: #6b7a76; font-size: .78rem; }
    .rv-room-price { text-align: right; white-space: nowrap; line-height: 1.25; }
    .rv-room-price strong { color: #165450; }
    .rv-foot { position: sticky; bottom: 0; z-index: 2; margin-top: 1rem; padding: .85rem 1.1rem; background: #fff; border: 1px solid #e0e7e5; border-radius: 12px; box-shadow: 0 -6px 16px rgba(13,59,56,.08); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
    .rv-recap { font-size: .9rem; color: #56635f; min-width: 0; }
    .rv-recap strong { color: #165450; }
    .rv-hint { text-align: center; color: #6b7a76; padding: 2.2rem 1rem; }
    .rv-hint i { font-size: 2.2rem; display: block; color: #b5c4c0; margin-bottom: .4rem; }
</style>

{{-- ───────── Onglets par statut ───────── --}}
<nav class="rs-tabs" aria-label="Filtrer par statut">
    @foreach($tabs as $key => [$label, $color])
        @php $n = $key === '' ? $all : (int) ($counts[$key] ?? 0); @endphp
        <a href="{{ route('admin.reservations', $key === '' ? $keep : $keep + ['statut' => $key]) }}"
           class="rs-tab {{ $current === (string) $key ? 'on' : '' }} {{ $key === 'payment_to_verify' && $n > 0 ? 'alert-tab' : '' }}">
            {{ $label }} <span class="n">{{ $n }}</span>
        </a>
    @endforeach
</nav>

{{-- ───────── Recherche ───────── --}}
<form class="card card-body mb-3" method="GET" action="{{ route('admin.reservations') }}">
    <input type="hidden" name="statut" value="{{ $current }}">
    <div class="rs-filters">
        <div class="rs-search">
            <i class="ti ti-search"></i>
            <input name="q" class="form-control" placeholder="Référence, nom, téléphone…" value="{{ request('q') }}" autocomplete="off">
        </div>
        <input type="date" name="date" class="form-control" value="{{ request('date') }}" title="Arrivée ou départ à cette date">
        <div class="rs-actions">
            <button class="btn btn-primary"><i class="ti ti-filter me-1"></i>Filtrer</button>
            @if($filtered)<a href="{{ route('admin.reservations') }}" class="btn" title="Réinitialiser les filtres"><i class="ti ti-x"></i></a>@endif
        </div>
    </div>
</form>

{{-- ───────── Résultats ───────── --}}
<div class="card">
    @if($reservations->count())

        {{-- Ordinateur / tablette --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-vcenter card-table rs-table">
                <thead>
                    <tr>
                        <th>Référence</th><th>Client</th><th>Chambre</th><th>Séjour</th>
                        <th class="text-end">Total</th><th>Statut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($reservations as $r)
                    @php $w = $when($r); $verify = $r->status === 'payment_to_verify'; @endphp
                    <tr class="{{ $verify ? 'is-verify' : '' }}">
                        <td>
                            <a class="rs-ref" href="{{ route('admin.reservations.show', $r) }}">{{ $r->reference }}</a>
                            <div class="small text-secondary"><i class="ti {{ $r->source === 'online' ? 'ti-world' : 'ti-building' }} me-1"></i>{{ $r->source === 'online' ? 'En ligne' : 'Réception' }}</div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="rs-avatar">{{ $initials($r->customer) }}</span>
                                <div class="lh-sm"><div class="fw-semibold">{{ $r->customer->full_name }}</div><div class="small text-secondary">{{ $r->customer->phone }}</div></div>
                            </div>
                        </td>
                        <td>
                            <span class="rs-room">{{ $r->room->number }}</span>
                            @if($r->room->type)<div class="small text-secondary mt-1">{{ $r->room->type->name }}</div>@endif
                        </td>
                        <td>
                            <div class="rs-dates">{{ $r->check_in_date->format('d/m') }} <i class="ti ti-arrow-right text-secondary"></i> {{ $r->check_out_date->format('d/m/Y') }}</div>
                            <div class="small text-secondary">{{ $r->nights }} {{ $r->nights > 1 ? 'nuits' : 'nuit' }}@if($w) · <span class="text-{{ $w[1] }}">{{ $w[0] }}</span>@endif</div>
                        </td>
                        <td class="text-end">
                            <div class="rs-money">@money($r->total_amount)</div>
                            <div class="small text-secondary">acompte @money($r->deposit_required)</div>
                        </td>
                        <td>@status($r->status)</td>
                        <td class="text-end">
                            @if($verify)
                                <a href="{{ route('admin.reservations.show', $r) }}" class="btn btn-sm btn-warning"><i class="ti ti-shield-check me-1"></i>Vérifier</a>
                            @else
                                <a href="{{ route('admin.reservations.show', $r) }}" class="btn btn-sm">Ouvrir</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <div class="d-md-none">
            @foreach($reservations as $r)
                @php $w = $when($r); $verify = $r->status === 'payment_to_verify'; @endphp
                <a href="{{ route('admin.reservations.show', $r) }}" class="rs-card {{ $verify ? 'is-verify' : '' }}">
                    <div class="rs-card-top">
                        <div>
                            <div class="rs-ref">{{ $r->reference }}</div>
                            <div class="small text-secondary">{{ $r->source === 'online' ? 'En ligne' : 'Réception' }}</div>
                        </div>
                        @status($r->status)
                    </div>
                    <div class="rs-card-mid">
                        <span class="rs-avatar">{{ $initials($r->customer) }}</span>
                        <div class="lh-sm flex-fill"><div class="fw-semibold">{{ $r->customer->full_name }}</div><div class="small text-secondary">{{ $r->customer->phone }}</div></div>
                        <span class="rs-room">{{ $r->room->number }}</span>
                    </div>
                    <div class="rs-card-foot">
                        <div>
                            <div class="rs-dates">{{ $r->check_in_date->format('d/m') }} → {{ $r->check_out_date->format('d/m/Y') }}</div>
                            <div class="small text-secondary">{{ $r->nights }} {{ $r->nights > 1 ? 'nuits' : 'nuit' }}@if($w) · <span class="text-{{ $w[1] }}">{{ $w[0] }}</span>@endif</div>
                        </div>
                        <div class="rs-money text-end">@money($r->total_amount)</div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-secondary">{{ $reservations->firstItem() }}–{{ $reservations->lastItem() }} sur {{ $reservations->total() }} réservation{{ $reservations->total() > 1 ? 's' : '' }}</div>
            {{ $reservations->links() }}
        </div>

    @else
        <div class="rs-empty">
            <i class="ti ti-calendar-off"></i>
            <div class="fw-semibold mb-1">Aucune réservation{{ $filtered ? ' ne correspond à votre recherche' : '' }}</div>
            <div class="small mb-3">{{ $filtered ? 'Essayez d\'autres mots-clés ou retirez un filtre.' : 'Les réservations du site et de la réception apparaîtront ici.' }}</div>
            @if($filtered)
                <a href="{{ route('admin.reservations') }}" class="btn">Réinitialiser les filtres</a>
            @else
                @can('reservations.manage')<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rv-new"><i class="ti ti-plus me-1"></i>Nouvelle réservation</button>@endcan
            @endif
        </div>
    @endif
</div>

{{-- ═══════════════ MODALE : NOUVELLE RÉSERVATION ═══════════════ --}}
@can('reservations.manage')
@php
    $search = $search ?? [];
    $rooms = $rooms ?? collect();
    $quotes = $quotes ?? [];
    $searchError = $searchError ?? null;
    $searched = !empty($search['arrivee']) && !empty($search['depart']) && !$searchError;
    $nightsN = $searched ? \App\Support\StayMath::nights($search['arrivee'], $search['depart']) : 0;
    $autoOpen = request()->boolean('nouvelle') || ($errors->any() && old('check_in_date'));
    $idTypes = ['CNI', 'Passeport', 'Permis', "Carte d'électeur", 'Autre'];
@endphp
<div class="modal modal-blur fade" id="rv-new" tabindex="-1" aria-labelledby="rv-new-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="rv-new-title">Nouvelle réservation</h5>
                    <div class="small text-secondary">Prise à la réception : elle est confirmée immédiatement.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body" data-rv-body>
                @if($errors->any() && old('check_in_date'))
                    <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif

                {{-- Étape 1 : dates --}}
                <form method="GET" action="{{ route('admin.reservations') }}" class="rv-box" data-rv-search>
                    <input type="hidden" name="nouvelle" value="1">
                    @foreach(request()->only(['q', 'date', 'statut']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <div class="rv-search">
                        <div><label class="form-label">Arrivée</label><input type="date" name="arrivee" class="form-control" min="{{ today()->toDateString() }}" value="{{ $search['arrivee'] ?? '' }}" required data-rv-arr></div>
                        <div><label class="form-label">Départ</label><input type="date" name="depart" class="form-control" min="{{ today()->addDay()->toDateString() }}" value="{{ $search['depart'] ?? '' }}" required data-rv-dep></div>
                        <div><label class="form-label">Personnes</label><input type="number" name="personnes" min="1" max="20" class="form-control" value="{{ $search['personnes'] ?? 1 }}"></div>
                        <button class="btn btn-primary"><i class="ti ti-search me-1"></i>Chercher les chambres libres</button>
                    </div>
                </form>

                @if($searchError)<div class="alert alert-warning mt-3 mb-0">{{ $searchError }}</div>@endif

                @if($searched)
                {{-- Étape 2 : chambre + client --}}
                <form method="POST" action="{{ route('admin.reservations.store') }}" enctype="multipart/form-data" class="mt-3" data-rv-store>
                    @csrf
                    <input type="hidden" name="check_in_date" value="{{ $search['arrivee'] }}">
                    <input type="hidden" name="check_out_date" value="{{ $search['depart'] }}">
                    <div class="row g-3">
                        <div class="col-lg-6">
                            <div class="rv-box h-100">
                                <div class="rv-h"><span class="n">1</span> Choisissez la chambre
                                    <span class="badge bg-green-lt">{{ $rooms->count() }} libre{{ $rooms->count() > 1 ? 's' : '' }} · {{ $nightsN }} nuit{{ $nightsN > 1 ? 's' : '' }}</span></div>
                                <div class="rv-rooms">
                                    @forelse($rooms as $room)
                                        @php $qt = $quotes[$room->id]; @endphp
                                        <label class="rv-room-opt">
                                            <input type="radio" name="room_id" value="{{ $room->id }}" required
                                                   data-label="Chambre {{ $room->number }}" data-total="{{ $qt['total'] }}" data-deposit="{{ $qt['deposit'] }}"
                                                   @checked(old('room_id') == $room->id)>
                                            <span class="rv-room-card">
                                                <span class="rv-room-num">{{ $room->number }}</span>
                                                <span class="rv-room-info"><strong>{{ $room->type->name }}</strong><small>{{ $room->capacity }} pers. max</small></span>
                                                <span class="rv-room-price"><strong>@money($qt['total'])</strong><small>{{ $qt['nights'] }} n. × @money($qt['rate'])</small></span>
                                            </span>
                                        </label>
                                    @empty
                                        <div class="rv-hint"><i class="ti ti-bed-off"></i>Aucune chambre libre sur cette période.<br><span class="small">Essayez d'autres dates ou moins de personnes.</span></div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="rv-box h-100">
                                <div class="rv-h"><span class="n">2</span> Renseignez le client</div>
                                <div class="row g-2">
                                    <div class="col-md-6"><label class="form-label">Nom *</label><input name="last_name" class="form-control" value="{{ old('last_name') }}" required maxlength="100"></div>
                                    <div class="col-md-6"><label class="form-label">Prénom *</label><input name="first_name" class="form-control" value="{{ old('first_name') }}" required maxlength="100"></div>
                                    <div class="col-md-6"><label class="form-label">Téléphone *</label><input name="phone" type="tel" class="form-control" value="{{ old('phone') }}" required></div>
                                    <div class="col-md-6"><label class="form-label">E-mail</label><input name="email" type="email" class="form-control" value="{{ old('email') }}"></div>
                                    <div class="col-md-4"><label class="form-label">Personnes *</label><input name="guests_count" type="number" min="1" max="20" class="form-control" value="{{ old('guests_count', $search['personnes'] ?? 1) }}" required></div>
                                    <div class="col-md-4"><label class="form-label">Pièce d'identité</label><select name="id_type" class="form-select"><option value="">—</option>@foreach($idTypes as $t)<option @selected(old('id_type') === $t)>{{ $t }}</option>@endforeach</select></div>
                                    <div class="col-md-4"><label class="form-label">N° de la pièce</label><input name="id_number" class="form-control" value="{{ old('id_number') }}"></div>
                                    <div class="col-12"><label class="form-label">Scan / photo de la pièce</label><input type="file" name="id_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
                                    <div class="col-12"><label class="form-label">Observations</label><textarea name="special_requests" rows="2" class="form-control" maxlength="1000">{{ old('special_requests') }}</textarea></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rv-foot">
                        <div class="rv-recap" data-recap>Sélectionnez une chambre pour voir le récapitulatif.</div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
                            <button class="btn btn-primary" @disabled($rooms->isEmpty())><i class="ti ti-check me-1"></i>Enregistrer la réservation</button>
                        </div>
                    </div>
                    <div class="small text-secondary mt-2">L'acompte peut être encaissé ensuite depuis la fiche de la réservation.</div>
                </form>
                @else
                    <div class="rv-hint"><i class="ti ti-calendar-search"></i>Indiquez les dates du séjour pour afficher les chambres libres.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endcan
@endsection

@can('reservations.manage')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('rv-new');
    if (!modalEl || !window.bootstrap) return;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const base = @json(route('admin.reservations'));
    const fmt = (n) => new Intl.NumberFormat('fr-FR').format(Math.round(n)).replace(/[\u202f\u00a0]/g, ' ') + ' FCFA';

    @if($autoOpen) modal.show(); @endif

    // À la fermeture : on retire les paramètres de la modale de l'adresse (un rechargement ne la rouvre pas)
    modalEl.addEventListener('hidden.bs.modal', () => {
        const u = new URL(location.href);
        ['nouvelle', 'arrivee', 'depart', 'personnes'].forEach((k) => u.searchParams.delete(k));
        history.replaceState(null, '', u);
    });

    // Recherche des chambres libres sans recharger la page
    document.addEventListener('submit', async (e) => {
        const f = e.target.closest ? e.target.closest('[data-rv-search]') : null;
        if (!f) return;
        e.preventDefault(); e.stopPropagation();
        const url = new URL(base, location.origin);
        new FormData(f).forEach((v, k) => url.searchParams.set(k, v));
        const body = modalEl.querySelector('[data-rv-body]');
        body.classList.add('rv-loading');
        try {
            const res = await fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error(res.status);
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector('[data-rv-body]');
            if (!fresh) throw new Error('fragment');
            body.innerHTML = fresh.innerHTML;
            history.replaceState(null, '', url);        // le « retour » d'une erreur de saisie retombera ici
            recap();
        } catch (_) {
            location.href = url;                        // repli : rechargement classique
        } finally { body.classList.remove('rv-loading'); }
    }, true);

    // Cohérence arrivée / départ
    modalEl.addEventListener('change', (e) => {
        if (e.target.matches('[data-rv-arr]')) {
            const a = e.target, d = modalEl.querySelector('[data-rv-dep]');
            const x = new Date(a.value + 'T00:00:00'); x.setDate(x.getDate() + 1);
            const min = x.toISOString().slice(0, 10);
            d.min = min; if (!d.value || d.value < min) d.value = min;
        }
        if (e.target.matches('input[name="room_id"]')) recap();
    });

    // Récapitulatif de la chambre choisie
    function recap() {
        const box = modalEl.querySelector('[data-recap]');
        const r = modalEl.querySelector('input[name="room_id"]:checked');
        if (!box) return;
        box.innerHTML = r
            ? `<strong></strong> · total <strong>${fmt(r.dataset.total)}</strong> · acompte conseillé <strong>${fmt(r.dataset.deposit)}</strong>`
            : 'Sélectionnez une chambre pour voir le récapitulatif.';
        if (r) box.querySelector('strong').textContent = r.dataset.label;
    }
    modalEl.addEventListener('shown.bs.modal', recap);
    recap();
});
</script>
@endpush
@endcan