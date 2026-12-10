@extends('layouts.admin')
@section('title', 'Séjour ' . $stay->code)
@section('actions')
    @can('stays.reprint')<a href="{{ route('admin.stays.ticket', $stay) }}" target="_blank" class="btn"><i class="ti ti-printer me-1"></i>Ticket</a>@endcan
    <a href="{{ route('admin.stays.folio', $stay) }}" target="_blank" class="btn"><i class="ti ti-file-text me-1"></i>Compte détaillé</a>
    @if($stay->isActive())<a href="{{ route('admin.stays.checkout', $stay) }}" class="btn btn-primary"><i class="ti ti-door-exit me-1"></i>Départ</a>@endif
    @if($invoice)<a href="{{ route('admin.invoices.show', $invoice) }}" class="btn btn-outline-primary"><i class="ti ti-file-invoice me-1"></i>Facture {{ $invoice->number }}</a>
    @elseif(!$stay->isActive())@can('invoices.manage')<form method="POST" action="{{ route('admin.invoices.issue', $stay) }}">@csrf<button class="btn btn-outline-primary"><i class="ti ti-file-invoice me-1"></i>Émettre la facture</button></form>@endcan @endif
@endsection

@section('content')
@php
    $extensionRooms = $extensionRooms ?? collect();
    $active = $stay->isActive();
    $balance = (int) $folio['balance'];
    $net = (int) ($folio['paid'] - $folio['refunded']);

    // Progression du séjour (en nuits)
    $totalN = max(1, (int) $stay->nights_booked);
    $elapsed = $active
        ? min($totalN, max(0, \App\Support\StayMath::nights($stay->start_date->toDateString(), today()->toDateString())))
        : min($totalN, (int) ($stay->nights_consumed ?? $totalN));
    $pct = $active ? (int) round($elapsed / $totalN * 100) : 100;
    $dueIn = $active ? (int) round(today()->diffInDays($stay->end_date, false)) : null;
    $dueLabel = null;
    if ($active) {
        $dueLabel = match (true) {
            $dueIn < 0   => ['Départ dépassé de ' . abs($dueIn) . ' j', 'red'],
            $dueIn === 0 => ["Départ aujourd'hui", 'orange'],
            $dueIn === 1 => ['Départ demain', 'azure'],
            default      => ['Départ dans ' . $dueIn . ' jours', 'secondary'],
        };
    }
    $tone = $active ? ($dueIn !== null && $dueIn <= 0 ? 'warn' : 'live') : 'done';
    $initials = mb_strtoupper(mb_substr((string) $stay->customer->first_name, 0, 1) . mb_substr((string) $stay->customer->last_name, 0, 1));
    $methodIcon = ['cash' => 'ti-cash', 'card' => 'ti-credit-card'];
    $consIcon = ['bar' => 'ti-glass-full', 'minibar' => 'ti-bottle', 'service' => 'ti-bell-ringing'];
    $open = old('new_end') ? 'ext' : (old('description') ? 'svc' : (old('reason') ? 'room' : null));
    $balanceTone = $balance > 0 ? 'due' : ($balance < 0 ? 'refund' : 'ok');
    $balanceLabel = $balance < 0 ? 'À rembourser au client' : ($balance === 0 ? 'Compte soldé' : 'Solde restant dû');
    $nightsShown = (int) ($stay->nights_consumed ?? $stay->nights_booked);
@endphp

<style>
    .sj { --sj-green: #165450; --sj-green-soft: color-mix(in srgb, #165450 11%, transparent);
          --sj-line: var(--tblr-border-color, #e6e7e9); --sj-muted: var(--tblr-secondary, #6c7a91);
          --sj-surface: var(--tblr-bg-surface, #fff); --sj-alt: var(--tblr-bg-surface-secondary, #f6f8fb);
          --sj-gap: clamp(.8rem, .55rem + 1vw, 1.4rem); }
    .sj .card { margin: 0; }
    .sj-stack { display: grid; gap: var(--sj-gap); min-width: 0; }
    .sj-layout { display: grid; gap: var(--sj-gap); grid-template-columns: minmax(0, 1fr); align-items: start; }
    @media (min-width: 992px) { .sj-layout { grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr); } }
    .sj-side { display: grid; gap: var(--sj-gap); min-width: 0; }
    @media (min-width: 992px) { .sj-side { position: sticky; top: 1rem; } }

    /* Alerte */
    .sj-alert { display: flex; gap: .8rem; align-items: flex-start; padding: .85rem 1.1rem; border-radius: 8px; background: #fff6e0; border: 1px solid #f3d98f; color: #7a4f00; }
    .sj-alert i { font-size: 1.3rem; flex-shrink: 0; }

    /* En-tête du séjour */
    .sj-hero { border-left: 4px solid var(--sj-tone, var(--sj-green)); }
    .sj-hero.live { --sj-tone: #206bc4; } .sj-hero.warn { --sj-tone: #f76707; } .sj-hero.done { --sj-tone: #8a9894; }
    .sj-hero-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem; }
    .sj-code { font-size: clamp(1.3rem, 1rem + 1.4vw, 1.8rem); font-weight: 700; color: var(--sj-green); line-height: 1.15; margin: .35rem 0 .1rem; overflow-wrap: anywhere; }
    .sj-meta { display: flex; flex-wrap: wrap; gap: .25rem 1.1rem; color: var(--sj-muted); font-size: .88rem; }
    .sj-meta i { margin-right: .3rem; }
    .sj-room { display: inline-flex; flex-direction: column; align-items: center; justify-content: center; min-width: 76px; padding: .5rem .9rem; border-radius: 10px; background: var(--sj-green); color: #fff; line-height: 1.1; }
    .sj-room small { font-size: .65rem; letter-spacing: .08em; text-transform: uppercase; opacity: .8; }
    .sj-room strong { font-size: 1.55rem; }
    .sj-mobile-balance { display: none; margin-top: .9rem; padding: .6rem .85rem; border-radius: 8px; font-size: .9rem; align-items: center; justify-content: space-between; gap: .75rem; }
    .sj-mobile-balance.due { background: #fdecec; color: #b42318; } .sj-mobile-balance.ok { background: #e7f6ec; color: #1b7a3d; } .sj-mobile-balance.refund { background: #fff1d6; color: #8a5a00; }
    @media (max-width: 991.98px) { .sj-mobile-balance { display: flex; } }

    .sj-prog { margin-top: 1.1rem; padding-top: 1rem; border-top: 1px solid var(--sj-line); }
    .sj-prog-top { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .25rem .75rem; font-size: .88rem; margin-bottom: .5rem; }
    .sj-bar { height: 10px; border-radius: 999px; background: var(--sj-alt); overflow: hidden; }
    .sj-bar i { display: block; height: 100%; border-radius: 999px; background: var(--sj-tone, var(--sj-green)); transition: width .6s ease; }
    .sj-nights { display: flex; gap: 3px; margin-top: .55rem; }
    .sj-nights span { flex: 1; height: 5px; border-radius: 3px; background: var(--sj-alt); }
    .sj-nights span.on { background: var(--sj-tone, var(--sj-green)); }

    /* Titres de cartes */
    .sj-sec { display: flex; align-items: center; gap: .6rem; }
    .sj-ic { width: 32px; aspect-ratio: 1; border-radius: 8px; background: var(--sj-green-soft); color: var(--sj-green); display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }

    /* Informations */
    .sj-grid { display: grid; gap: 1.1rem 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr)); }
    .sj-full { grid-column: 1 / -1; }
    .sj-k { font-size: .72rem; font-weight: 600; color: var(--sj-muted); margin-bottom: .2rem; }
    .sj-v { font-weight: 600; overflow-wrap: anywhere; }
    .sj-v small { display: block; font-weight: 400; color: var(--sj-muted); }
    .sj-avatar { width: 42px; aspect-ratio: 1; border-radius: 50%; background: var(--sj-green-soft); color: var(--sj-green); font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }

    /* Compte */
    .sj-line { display: flex; align-items: flex-start; gap: .8rem; padding: .8rem 1.25rem; border-bottom: 1px solid var(--sj-line); }
    .sj-line .sj-ic { background: var(--sj-alt); }
    .sj-line-main { flex: 1; min-width: 0; }
    .sj-line-amount { font-weight: 700; white-space: nowrap; text-align: right; font-variant-numeric: tabular-nums; }
    .sj-line.voided { color: var(--sj-muted); }
    .sj-line.voided .sj-line-main > .t, .sj-line.voided .sj-line-amount { text-decoration: line-through; }
    .sj-sum { padding: .9rem 1.25rem 1rem; background: var(--sj-alt); }
    .sj-sum-row { display: flex; justify-content: space-between; gap: 1rem; padding: .25rem 0; font-size: .95rem; font-variant-numeric: tabular-nums; }
    .sj-sum-row.total { font-weight: 700; font-size: 1.05rem; padding-top: .6rem; margin-top: .3rem; border-top: 2px solid var(--sj-line); }

    /* Paiements & historique */
    .sj-pay { display: flex; gap: .8rem; padding: .85rem 1.25rem; border-bottom: 1px solid var(--sj-line); }
    .sj-pay:last-child { border-bottom: 0; }
    .sj-tx { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; background: var(--sj-alt); padding: .05rem .4rem; border-radius: 5px; font-size: .78rem; overflow-wrap: anywhere; }
    .sj-tl { list-style: none; margin: 0; padding: .6rem 1.25rem 1rem; max-height: 340px; overflow-y: auto; }
    .sj-tl li { position: relative; padding: .5rem 0 .5rem 1.3rem; border-left: 2px solid var(--sj-line); margin-left: .35rem; font-size: .88rem; }
    .sj-tl li::before { content: ''; position: absolute; left: -7px; top: .8rem; width: 12px; aspect-ratio: 1; border-radius: 50%; background: var(--sj-surface); border: 3px solid var(--sj-green); }
    .sj-tl li:last-child { border-left-color: transparent; }
    .sj-tl .when { font-size: .74rem; color: var(--sj-muted); }
    .sj-empty { text-align: center; color: var(--sj-muted); padding: 1.6rem 1rem; font-size: .92rem; }

    /* Colonne latérale */
    .sj-balance { border-radius: 10px; padding: 1rem 1.15rem; border: 1px solid; }
    .sj-balance.ok { background: #e7f6ec; border-color: #b6e2c3; color: #1b7a3d; }
    .sj-balance.due { background: #fdecec; border-color: #f4bcbc; color: #b42318; }
    .sj-balance.refund { background: #fff1d6; border-color: #f3d98f; color: #8a5a00; }
    .sj-balance .lbl { font-size: .75rem; font-weight: 700; }
    .sj-balance .val { font-size: clamp(1.6rem, 1.2rem + 1.2vw, 2.1rem); font-weight: 800; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .sj-balance .sub { font-size: .82rem; opacity: .9; }
    .sj-mini { display: flex; justify-content: space-between; gap: .75rem; font-size: .9rem; padding: .45rem 0; border-bottom: 1px dashed var(--sj-line); font-variant-numeric: tabular-nums; }
    .sj-mini:last-child { border-bottom: 0; }

    .sj-acc .accordion-button { font-weight: 600; font-size: .93rem; padding: .85rem 1rem; }
    .sj-acc .accordion-button:not(.collapsed) { background: var(--sj-green-soft); color: var(--sj-green); box-shadow: none; }
    .sj-acc .accordion-button i { margin-right: .55rem; color: var(--sj-green); }
    @media (max-width: 575.98px) {
        .sj-line, .sj-pay { padding-left: 1rem; padding-right: 1rem; }
        .sj .form-control, .sj .form-select { font-size: 16px; }
    }
</style>

<div class="sj">
<div class="sj-layout">

    {{-- ═══════════════ COLONNE PRINCIPALE ═══════════════ --}}
    <div class="sj-stack">

        @if($stay->early_departure_reason)
            <div class="sj-alert">
                <i class="ti ti-door-exit"></i>
                <div><strong>Départ anticipé</strong> : {{ $stay->early_departure_reason }}
                    @if($stay->penalty_waived)<span class="badge bg-secondary-lt ms-1">pénalité annulée</span>@endif</div>
            </div>
        @endif

        {{-- En-tête --}}
        <div class="card sj-hero {{ $tone }}">
            <div class="card-body">
                <div class="sj-hero-top">
                    <div style="min-width:0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @status($stay->status)
                            @if($dueLabel)<span class="badge bg-{{ $dueLabel[1] }}-lt">{{ $dueLabel[0] }}</span>@endif
                        </div>
                        <div class="sj-code">{{ $stay->code }}</div>
                        <div class="sj-meta">
                            <span><i class="ti ti-login-2"></i>Arrivégggggggggggggg le {{ $stay->check_in_at->format('d/m/Y à H\hi') }}</span>
                            <span>
                                @if($stay->reservation)<i class="ti ti-calendar-event"></i><a href="{{ route('admin.reservations.show', $stay->reservation) }}" class="text-reset">{{ $stay->reservation->reference }}</a>
                                @else<i class="ti ti-walk"></i>Client de passage @endif
                            </span>
                        </div>
                    </div>
                    <div class="sj-room"><small>Chambre</small><strong>{{ $stay->room->number }}</strong></div>
                </div>

                <div class="sj-mobile-balance {{ $balanceTone }}">
                    <span>{{ $balanceLabel }}</span><strong>@money(abs($balance))</strong>
                </div>

                <div class="sj-prog">
                    <div class="sj-prog-top">
                        @if($active)
                            <span><strong>Nuit {{ min($elapsed + 1, $totalN) }}</strong> sur {{ $totalN }}</span>
                            <span class="text-secondary">Départ prévu le {{ $stay->expected_check_out_at->format('d/m/Y à H\hi') }}</span>
                        @else
                            <span><strong>{{ $nightsShown }} {{ $nightsShown > 1 ? 'nuits' : 'nuit' }}</strong> facturée{{ $nightsShown > 1 ? 's' : '' }}</span>
                            <span class="text-secondary">Parti le {{ $stay->actual_check_out_at?->format('d/m/Y à H\hi') }}</span>
                        @endif
                    </div>
                    <div class="sj-bar" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avancement du séjour"><i style="width: {{ $pct }}%"></i></div>
                    @if($totalN <= 31)
                        <div class="sj-nights" aria-hidden="true">@for($i = 0; $i < $totalN; $i++)<span class="{{ $i < $elapsed ? 'on' : '' }}"></span>@endfor</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Informations --}}
        <div class="card">
            <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-info-circle"></i></span><h3 class="card-title mb-0">Informations du séjour</h3></div></div>
            <div class="card-body">
                <div class="sj-grid">
                    <div class="sj-full">
                        <div class="sj-k">Client</div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="sj-avatar">{{ $initials }}</span>
                            <div class="sj-v">
                                <a href="{{ route('admin.customers.show', $stay->customer) }}">{{ $stay->customer->full_name }}</a>
                                <small><a href="tel:{{ preg_replace('/[^\d+]/', '', $stay->customer->phone) }}" class="text-reset"><i class="ti ti-phone me-1"></i>{{ $stay->customer->phone }}</a></small>
                            </div>
                        </div>
                    </div>
                    <div><div class="sj-k">Chambre</div><div class="sj-v">{{ $stay->room->label }}<small>{{ $stay->room->type->name }} · @money($stay->rate) / nuit</small></div></div>
                    <div><div class="sj-k">Arrivée</div><div class="sj-v">{{ $stay->check_in_at->format('d/m/Y') }}<small>à {{ $stay->check_in_at->format('H\hi') }}</small></div></div>
                    <div><div class="sj-k">Départ {{ $active ? 'prévu' : 'effectif' }}</div>
                        @php $outAt = $stay->actual_check_out_at ?? $stay->expected_check_out_at; @endphp
                        <div class="sj-v">{{ $outAt->format('d/m/Y') }}<small>à {{ $outAt->format('H\hi') }}</small></div></div>
                    <div><div class="sj-k">Nuitées</div><div class="sj-v">{{ $stay->nights_consumed ?? $stay->nights_booked }}<small>{{ $stay->nights_booked }} prévue{{ $stay->nights_booked > 1 ? 's' : '' }}</small></div></div>
                    <div><div class="sj-k">Occupants</div><div class="sj-v">{{ $stay->guests_count }} {{ $stay->guests_count > 1 ? 'personnes' : 'personne' }}
                        @if($stay->occupants->isNotEmpty())<small>{{ $stay->occupants->pluck('full_name')->join(', ') }}</small>@endif</div></div>
                    <div><div class="sj-k">Origine</div><div class="sj-v">@if($stay->reservation)Réservation<small>{{ $stay->reservation->reference }}</small>@else Client de passage @endif</div></div>
                </div>
            </div>
        </div>

        {{-- Compte du séjour --}}
        <div class="card">
            <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-receipt-2"></i></span><h3 class="card-title mb-0">Compte du séjour</h3></div></div>

            <div class="sj-line">
                <span class="sj-ic"><i class="ti ti-bed"></i></span>
                <div class="sj-line-main">
                    <div class="fw-semibold t">Hébergement</div>
                    <div class="small text-secondary">
                        @forelse($stay->history as $h)<div>ch. {{ $h->room->number }} : {{ $h->nights }} n. × @money($h->rate)</div>@empty
                            {{ $stay->nights_consumed ?? $stay->nights_booked }} n. × @money($stay->rate)@endforelse
                        @if($stay->history->isNotEmpty())<div>ch. {{ $stay->room->number }} (actuelle) : tarif @money($stay->rate) / nuit</div>@endif
                    </div>
                </div>
                <div class="sj-line-amount">@money($folio['accommodation'])</div>
            </div>

            @foreach($stay->consumptions()->orderBy('id')->get() as $c)
                <div class="sj-line {{ $c->status === 'voided' ? 'voided' : '' }}">
                    <span class="sj-ic"><i class="ti {{ $consIcon[$c->source] ?? 'ti-receipt' }}"></i></span>
                    <div class="sj-line-main">
                        <div class="t">{{ $c->source === 'minibar' ? 'Réfrigérateur – ' : '' }}{{ $c->description }}</div>
                        @if($c->source === 'minibar')<div class="small text-secondary">{{ $c->qty }} × @money($c->unit_price)</div>@endif
                        <div class="mt-1">
                            @if($c->status === 'voided')<span class="badge bg-secondary-lt">annulée : {{ $c->void_reason }}</span>@endif
                            @if($c->invoice_id)<span class="badge bg-blue-lt">facturée</span>@endif
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <div class="sj-line-amount">@money($c->total)</div>
                        @if($c->status === 'active' && $c->source === 'service' && !$c->invoice_id)
                            <form method="POST" action="{{ route('admin.stays.services.void', $c) }}" data-confirm="Annuler cette ligne ?" data-title="Annulation" data-reason data-danger>@csrf<button class="btn btn-sm btn-outline-danger py-0 px-1" title="Annuler cette ligne" aria-label="Annuler cette ligne"><i class="ti ti-x"></i></button></form>
                        @endif
                    </div>
                </div>
            @endforeach

            @if($folio['penalty'] > 0)
                <div class="sj-line">
                    <span class="sj-ic" style="background:#fff1d6;color:#8a5a00"><i class="ti ti-door-exit"></i></span>
                    <div class="sj-line-main"><div class="fw-semibold t">Pénalité de départ anticipé</div><div class="small text-secondary">{{ \App\Support\Money::pct($stay->penalty_pct_applied) }} % de la valeur des nuits restantes</div></div>
                    <div class="sj-line-amount">@money($folio['penalty'])</div>
                </div>
            @endif

            <div class="sj-sum">
                <div class="sj-sum-row total"><span>Total facturé</span><span>@money($folio['billed'])</span></div>
                <div class="sj-sum-row"><span>Payé</span><span class="text-success">− @money($folio['paid'])</span></div>
                @if($folio['refunded'])<div class="sj-sum-row"><span>Remboursé</span><span>+ @money($folio['refunded'])</span></div>@endif
                <div class="sj-sum-row fw-bold {{ $balance > 0 ? 'text-danger' : 'text-success' }}"><span>{{ $balanceLabel }}</span><span>@money(abs($balance))</span></div>
            </div>
        </div>

        {{-- Paiements + historique --}}
        <div class="row row-cards">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-cash"></i></span><h3 class="card-title mb-0">Paiements</h3></div></div>
                    @forelse($payments as $p)
                        <div class="sj-pay">
                            <span class="sj-ic"><i class="ti {{ $methodIcon[$p->method] ?? 'ti-device-mobile' }}"></i></span>
                            <div class="flex-fill" style="min-width:0">
                                <div class="d-flex justify-content-between gap-2"><span>@pm($p->method)</span><strong>@money($p->amount)</strong></div>
                                <div class="small text-secondary">{{ $p->paid_at?->format('d/m/Y H\hi') }}@if($p->receiver) · {{ $p->receiver->name }}@endif</div>
                                @if($p->transaction_reference)<div class="mt-1"><span class="sj-tx">{{ $p->transaction_reference }}</span></div>@endif
                            </div>
                        </div>
                    @empty
                        <div class="sj-empty"><i class="ti ti-receipt-off d-block fs-1 mb-1"></i>Aucun paiement enregistré.</div>
                    @endforelse
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-history"></i></span><h3 class="card-title mb-0">Historique</h3></div></div>
                    <ul class="sj-tl">
                        @foreach($stay->events as $e)
                            <li><div class="when">{{ $e->created_at->format('d/m/Y H\hi') }}@if($e->user) · {{ $e->user->name }}@endif</div>{{ $e->description }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════ COLONNE LATÉRALE ═══════════════ --}}
    <div class="sj-side">

        {{-- Solde --}}
        <div class="card">
            <div class="card-body">
                <div class="sj-balance {{ $balanceTone }}">
                    <div class="lbl">{{ $balanceLabel }}</div>
                    <div class="val">@money(abs($balance))</div>
                    <div class="sub">{{ $balance === 0 ? 'Rien à encaisser pour le moment.' : ($balance > 0 ? 'À encaisser avant le départ.' : 'Trop-perçu à rendre.') }}</div>
                </div>
                <div class="mt-3">
                    <div class="sj-mini"><span>Total facturé</span><strong>@money($folio['billed'])</strong></div>
                    <div class="sj-mini"><span>Payé (net)</span><strong class="text-success">@money($net)</strong></div>
                    <div class="sj-mini"><span>Consommations bar</span><span>@money($folio['bar'])</span></div>
                    <div class="sj-mini"><span>Réfrigérateur</span><span>@money($folio['minibar'])</span></div>
                    <div class="sj-mini"><span>Prestations</span><span>@money($folio['services'])</span></div>
                </div>
            </div>
        </div>

        @can('cashier.use')@if($balance > 0)
            <div class="card">
                <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-cash-register"></i></span><h3 class="card-title mb-0">Encaisser</h3></div></div>
                <div class="card-body">@include('admin.partials.pay-form', ['action' => route('admin.stays.pay', $stay), 'default' => $folio['balance'], 'max' => $folio['balance']])</div>
            </div>
        @endif @endcan

        @can('refunds.create')@if($folio['paid'] - $folio['refunded'] > 0)
            <div class="card">
                <div class="card-header"><div class="sj-sec"><span class="sj-ic"><i class="ti ti-arrow-back-up"></i></span><h3 class="card-title mb-0">Remboursement</h3></div></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.stays.refund', $stay) }}" class="row g-2" data-confirm="Enregistrer ce remboursement ? Il sera tracé en sortie de caisse." data-title="Remboursement">@csrf
                        <div class="col-6"><input type="number" name="amount" min="1" max="{{ $folio['paid'] - $folio['refunded'] }}" value="{{ $folio['balance'] < 0 ? -$folio['balance'] : '' }}" class="form-control form-control-sm" placeholder="Montant" aria-label="Montant" required></div>
                        <div class="col-6"><select name="method" class="form-select form-select-sm" aria-label="Mode de remboursement">@foreach(\App\Support\Status::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="col-12"><input name="reason" class="form-control form-control-sm" placeholder="Motif *" aria-label="Motif" required></div>
                        <div class="col-12"><button class="btn btn-outline-danger btn-sm w-100">Rembourser</button></div>
                    </form>
                </div>
            </div>
        @endif @endcan

        {{-- Actions sur le séjour en cours --}}
        @if($active)
        <div class="accordion sj-acc" id="sj-acc">

            @can('cashier.use')
            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sj-minibar"><i class="ti ti-bottle"></i>Ajouter une boisson du réfrigérateur</button></h2>
                <div id="sj-minibar" class="accordion-collapse collapse" data-bs-parent="#sj-acc"><div class="accordion-body">
                    <p class="small text-secondary mt-0">Vérifiez la consommation dans le réfrigérateur avant de l'ajouter au compte.</p>
                    @if($minibarProducts->isNotEmpty())
                        <form method="POST" action="{{ route('admin.stays.minibar.store', $stay) }}" class="row g-2">@csrf
                            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                            <div class="col-12"><select name="product_id" class="form-select form-select-sm" required><option value="">Choisir une boisson…</option>
                                @foreach($minibarProducts as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} — @money($product->price) (stock : {{ $product->roomStocks->first()->quantity }})</option>
                                @endforeach
                            </select></div>
                            <div class="col-5"><input name="quantity" type="number" min="1" max="9999" value="1" class="form-control form-control-sm" aria-label="Quantité" required></div>
                            <div class="col-7"><button class="btn btn-sm btn-outline-primary w-100">Ajouter après vérification</button></div>
                        </form>
                    @else
                        <div class="small text-secondary">Aucune boisson disponible dans le stock de cette chambre.</div>
                    @endif
                </div></div>
            </div>
            @endcan

            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button {{ $open === 'svc' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sj-svc"><i class="ti ti-bell-plus"></i>Ajouter une prestation</button></h2>
                <div id="sj-svc" class="accordion-collapse collapse {{ $open === 'svc' ? 'show' : '' }}" data-bs-parent="#sj-acc"><div class="accordion-body">
                    <form method="POST" action="{{ route('admin.stays.services.store', $stay) }}" class="row g-2">@csrf
                        <div class="col-12"><select class="form-select form-select-sm" aria-label="Prestation" onchange="const o=this.selectedOptions[0];this.form.description.value=o.dataset.n||'';this.form.unit_price.value=o.dataset.p||''"><option value="">Choisir…</option>@foreach($services as $sv)<option data-n="{{ $sv->name }}" data-p="{{ (int) $sv->price }}">{{ $sv->name }} — {{ (int) $sv->price }}</option>@endforeach</select></div>
                        <div class="col-12"><input name="description" class="form-control form-control-sm" placeholder="Désignation" value="{{ old('description') }}" required></div>
                        <div class="col-5"><input name="qty" type="number" min="1" value="1" class="form-control form-control-sm" aria-label="Quantité" required></div><div class="col-7"><input name="unit_price" type="number" min="0" class="form-control form-control-sm" placeholder="Prix unitaire" value="{{ old('unit_price') }}" required></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Ajouter au compte</button></div>
                    </form>
                </div></div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button {{ $open === 'ext' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sj-ext"><i class="ti ti-calendar-plus"></i>Prolonger le séjour</button></h2>
                <div id="sj-ext" class="accordion-collapse collapse {{ $open === 'ext' ? 'show' : '' }}" data-bs-parent="#sj-acc"><div class="accordion-body">
                    <form method="POST" action="{{ route('admin.stays.extend', $stay) }}" class="row g-2" data-confirm="Prolonger le séjour ? La disponibilité de la chambre sera vérifiée." data-title="Prolongation">@csrf
                        <div class="col-12"><label class="form-label small mb-1" for="extension-new-end">Nouvelle date de départ</label>
                            <input id="extension-new-end" type="date" name="new_end" class="form-control form-control-sm" min="{{ $stay->end_date->copy()->addDay()->toDateString() }}" value="{{ old('new_end') }}" required></div>
                        @if($extensionRooms->isNotEmpty())
                            <div class="col-12">
                                <label class="form-label small mb-1" for="extension-room">Chambre disponible pour toute la période</label>
                                <select id="extension-room" name="room_id" class="form-select form-select-sm" required>
                                    <option value="">Choisir une chambre de remplacement…</option>
                                    @foreach($extensionRooms as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>{{ $room->number }} · {{ $room->type->name }} · {{ (int) $room->currentRate() }}/nuit</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 small text-secondary">La chambre actuelle n'est pas libre jusqu'à la date choisie. Le séjour sera transféré dans la chambre sélectionnée dès validation.</div>
                        @endif
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Prolonger le séjour</button></div>
                    </form>
                    <div class="small text-secondary mt-2">Départ actuel : {{ $stay->end_date->format('d/m/Y') }}</div>
                </div></div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button {{ $open === 'room' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sj-room"><i class="ti ti-arrows-exchange"></i>Changer de chambre</button></h2>
                <div id="sj-room" class="accordion-collapse collapse {{ $open === 'room' ? 'show' : '' }}" data-bs-parent="#sj-acc"><div class="accordion-body">
                    <form method="POST" action="{{ route('admin.stays.change-room', $stay) }}" class="row g-2" data-confirm="Changer de chambre ? Les nuits passées restent facturées au tarif de l'ancienne chambre." data-title="Changement de chambre">@csrf
                        <div class="col-12"><select name="room_id" class="form-select form-select-sm" aria-label="Nouvelle chambre" required><option value="">Chambre libre et propre…</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->number }} · {{ $room->type->name }} · {{ (int) $room->currentRate() }}/nuit</option>@endforeach</select></div>
                        <div class="col-12"><input name="reason" class="form-control form-control-sm" placeholder="Motif" value="{{ old('reason') }}"></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100" @disabled($rooms->isEmpty())>Changer de chambre</button></div>
                    </form>
                </div></div>
            </div>
        </div>
        @endif
    </div>
</div>
</div>
@endsection