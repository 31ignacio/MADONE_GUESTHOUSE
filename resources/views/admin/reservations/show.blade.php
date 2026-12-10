@extends('layouts.admin')
@section('title', 'Réservation ' . $res->reference)
@section('actions')
    @can('stays.manage')@if($res->status === 'confirmed' && $res->check_in_date->lte(today()))<a href="{{ route('admin.reservations.checkin', $res) }}" class="btn btn-primary"><i class="ti ti-door-enter me-1"></i>Check-in</a>@endif @endcan
    @if($res->stay)<a href="{{ route('admin.stays.show', $res->stay) }}" class="btn"><i class="ti ti-bed me-1"></i>Voir le séjour</a>@endif
    <a href="{{ route('admin.reservations') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Retour</a>
@endsection

@section('content')
@php
    $paid = $res->verifiedPaid();
    $total = (int) round((float) $res->total_amount);
    $deposit = (int) round((float) $res->deposit_required);
    $balance = $total - $paid;
    $pct = $total > 0 ? (int) min(100, round($paid / $total * 100)) : 0;
    $depPct = $total > 0 ? (int) min(100, round($deposit / $total * 100)) : 0;
    $depOk = $paid >= $deposit;

    $stage = ['pending_payment' => 1, 'payment_to_verify' => 2, 'confirmed' => 3, 'checked_in' => 4, 'completed' => 4][$res->status] ?? 0;
    $closed = in_array($res->status, ['cancelled', 'expired'], true);
    $toVerify = $res->payments->where('status', 'declared')->count();

    $accent = ['green' => '#2fb344', 'orange' => '#f76707', 'yellow' => '#f59f00', 'blue' => '#206bc4', 'red' => '#d63939', 'secondary' => '#8a9894', 'azure' => '#4299e1', 'dark' => '#232e3c'][\App\Support\Status::color($res->status)] ?? '#8a9894';

    $when = null;
    if (in_array($res->status, ['pending_payment', 'payment_to_verify', 'confirmed'], true)) {
        $d = (int) round(today()->diffInDays($res->check_in_date, false));
        $when = match (true) {
            $d < 0   => ['Arrivée dépassée de ' . abs($d) . ' j', 'red'],
            $d === 0 => ["Arrive aujourd'hui", 'green'],
            $d === 1 => ['Arrive demain', 'azure'],
            default  => ['Arrive dans ' . $d . ' jours', 'secondary'],
        };
    }
    $initials = mb_strtoupper(mb_substr((string) $res->customer->first_name, 0, 1) . mb_substr((string) $res->customer->last_name, 0, 1));
    $icon = ['cash' => 'ti-cash', 'card' => 'ti-credit-card'];
@endphp

<style>
    .min-w-0 { min-width: 0; }
    .rv-hero { border-top: 4px solid var(--rv-accent); }
    .rv-ref { font-size: clamp(1.4rem, 3.5vw, 1.9rem); font-weight: 800; letter-spacing: .01em; color: #165450; line-height: 1.1; }
    .rv-meta { display: flex; flex-wrap: wrap; gap: .35rem 1.1rem; margin-top: .45rem; color: #6b7a76; font-size: .88rem; }
    .rv-meta i { margin-right: .3rem; }
    .rv-room { display: inline-flex; flex-direction: column; align-items: center; justify-content: center; min-width: 74px; padding: .55rem .9rem; border-radius: 12px; background: #165450; color: #fff; line-height: 1.1; }
    .rv-room small { font-size: .65rem; letter-spacing: .1em; text-transform: uppercase; opacity: .75; }
    .rv-room strong { font-size: 1.6rem; }

    .rv-track { list-style: none; margin: 1.4rem 0 0; padding: 1.1rem 0 0; border-top: 1px solid #e6ebea; display: grid; grid-template-columns: repeat(4, 1fr); }
    .rv-track li { position: relative; display: flex; flex-direction: column; align-items: center; gap: .35rem; text-align: center; }
    .rv-track li::before { content: ''; position: absolute; top: 14px; left: -50%; width: 100%; height: 2px; background: #e1e8e6; }
    .rv-track li:first-child::before { display: none; }
    .rv-track li.done::before, .rv-track li.now::before { background: #165450; }
    .rv-dot { position: relative; z-index: 1; width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700; background: #fff; border: 2px solid #d7dfdd; color: #9aa7a3; }
    .rv-track .done .rv-dot { background: #165450; border-color: #165450; color: #fff; }
    .rv-track .now .rv-dot { border-color: #f59f00; color: #f59f00; box-shadow: 0 0 0 4px rgba(245,159,0,.16); }
    .rv-track .lbl { font-size: .72rem; color: #8a9894; line-height: 1.2; }
    .rv-track .done .lbl, .rv-track .now .lbl { color: #1d2b29; font-weight: 600; }

    .rv-banner { display: flex; gap: .8rem; align-items: flex-start; padding: .9rem 1.1rem; border-radius: 10px; margin-bottom: 1rem; border: 1px solid transparent; }
    .rv-banner i { font-size: 1.4rem; margin-top: .05rem; }
    .rv-banner.warn { background: #fff6e0; border-color: #f6dc9a; color: #7a4f00; }
    .rv-banner.info { background: #e9f1fb; border-color: #cbddf3; color: #1f4a77; }
    .rv-banner.off  { background: #f1f3f2; border-color: #dde3e1; color: #4d5a57; }
    .rv-banner a { color: inherit; font-weight: 700; }

    .rv-sec { display: flex; align-items: center; gap: .6rem; }
    .rv-sec i { width: 34px; height: 34px; border-radius: 9px; background: #e6f0ef; color: #165450; display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; }

    .rv-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem 1.5rem; }
    @media (max-width: 575.98px) { .rv-grid { grid-template-columns: minmax(0, 1fr); } }
    .rv-k { font-size: .68rem; letter-spacing: .09em; text-transform: uppercase; color: #8a9894; font-weight: 700; margin-bottom: .2rem; }
    .rv-v { font-weight: 600; }
    .rv-v small { display: block; font-weight: 400; color: #6b7a76; }
    .rv-avatar { width: 42px; height: 42px; border-radius: 50%; background: #e6f0ef; color: #165450; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .rv-full { grid-column: 1 / -1; }

    .rv-pay { display: flex; gap: .85rem; padding: 1rem 1.25rem; border-bottom: 1px solid #e6ebea; }
    .rv-pay:last-child { border-bottom: 0; }
    .rv-pay.declared { background: #fffcf3; box-shadow: inset 4px 0 0 #f59f00; }
    .rv-pay.rejected { opacity: .7; }
    .rv-pay-ic { width: 40px; height: 40px; border-radius: 10px; background: #e6f0ef; color: #165450; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; flex: 0 0 auto; }
    .rv-pay-main { flex: 1; min-width: 0; }
    .rv-pay-top { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; }
    .rv-pay-amount { font-size: 1.1rem; font-weight: 800; }
    .rv-tx { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; background: #f1f4f3; padding: .05rem .4rem; border-radius: 5px; font-size: .8rem; }
    .rv-pay-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .7rem; }
    .rv-empty { text-align: center; color: #8a9894; padding: 2rem 1rem; }
    .rv-empty i { font-size: 2rem; display: block; margin-bottom: .3rem; color: #b5c4c0; }

    .rv-side { position: sticky; top: 1rem; }
    .rv-total { font-size: 1.9rem; font-weight: 800; color: #165450; line-height: 1.1; letter-spacing: -.01em; }
    .rv-bar { position: relative; height: 12px; border-radius: 999px; background: #e6ece9; margin: 1.15rem 0 .5rem; }
    .rv-bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2c7a74, #165450); transition: width .6s ease; }
    .rv-bar-mark { position: absolute; top: -5px; width: 2px; height: 22px; background: #f59f00; }
    .rv-bar-legend { display: flex; justify-content: space-between; font-size: .76rem; color: #6b7a76; }
    .rv-row { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-bottom: 1px dashed #e1e8e6; font-size: .93rem; }
    .rv-row:last-of-type { border-bottom: 0; }
    .rv-balance { display: flex; justify-content: space-between; align-items: center; margin-top: .6rem; padding: .8rem 1rem; border-radius: 10px; background: #f1f6f5; font-weight: 700; }
    .rv-balance.zero { background: #e6f5ec; color: #1d6b45; }
    .rv-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .15rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; }
    .rv-chip.ok { background: #e6f5ec; color: #1d6b45; }
    .rv-chip.ko { background: #fff1d6; color: #8a5a00; }
    @media (max-width: 575.98px) { .rv-track .lbl { font-size: .64rem; } .rv-pay { padding: .9rem 1rem; } }
</style>

<div class="row row-cards" style="--rv-accent: {{ $accent }}">
    {{-- ═══════════════ COLONNE PRINCIPALE ═══════════════ --}}
    <div class="col-lg-7 col-xl-8">

        {{-- Alertes --}}
        @if($toVerify > 0)
            <div class="rv-banner warn">
                <i class="ti ti-shield-check"></i>
                <div><strong>{{ $toVerify }} paiement{{ $toVerify > 1 ? 's' : '' }} à vérifier.</strong>
                    Contrôlez la réception des fonds puis validez-le ci-dessous : c'est ce geste qui confirme la réservation.</div>
            </div>
        @endif
        @if($res->status === 'pending_payment' && $res->expires_at)
            <div class="rv-banner info">
                <i class="ti ti-clock-hour-4"></i>
                <div>En attente de paiement. La chambre est conservée jusqu'au <strong>{{ $res->expires_at->format('d/m/Y à H\hi') }}</strong>, puis la réservation expirera automatiquement.</div>
            </div>
        @endif
        @if($res->status === 'cancelled')
            <div class="rv-banner off">
                <i class="ti ti-circle-x"></i>
                <div><strong>Réservation annulée</strong>@if($res->cancelled_at) le {{ $res->cancelled_at->format('d/m/Y à H\hi') }}@endif
                    @if($res->cancel_reason)<br>Motif : {{ $res->cancel_reason }}@endif</div>
            </div>
        @endif
        @if($res->status === 'expired')
            <div class="rv-banner off"><i class="ti ti-hourglass-off"></i><div><strong>Réservation expirée.</strong> Aucun paiement n'a été validé dans le délai imparti ; la chambre a été libérée.</div></div>
        @endif

        {{-- En-tête --}}
        <div class="card rv-hero mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">@status($res->status)@if($when)<span class="badge bg-{{ $when[1] }}-lt">{{ $when[0] }}</span>@endif</div>
                        <div class="rv-ref">{{ $res->reference }}</div>
                        <div class="rv-meta">
                            <span><i class="ti {{ $res->source === 'online' ? 'ti-world' : 'ti-building' }}"></i>{{ $res->source === 'online' ? 'Réservation en ligne' : 'Réservation à la réception' }}{{ $res->creator ? ' · ' . $res->creator->name : '' }}</span>
                            <span><i class="ti ti-calendar-plus"></i>Créée le {{ $res->created_at->format('d/m/Y à H\hi') }}</span>
                        </div>
                    </div>
                    <div class="rv-room"><small>Chambre</small><strong>{{ $res->room->number }}</strong></div>
                </div>

                @unless($closed)
                <ol class="rv-track" aria-label="Avancement de la réservation">
                    @foreach([1 => 'Créée', 2 => 'Paiement déclaré', 3 => 'Confirmée', 4 => 'Séjour'] as $n => $label)
                        <li class="{{ $stage >= $n ? 'done' : ($stage + 1 === $n ? 'now' : '') }}">
                            <span class="rv-dot">{{ $stage >= $n ? '✓' : $n }}</span><span class="lbl">{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
                @endunless
            </div>
        </div>

        {{-- Détails --}}
        <div class="card mb-3">
            <div class="card-header"><div class="rv-sec"><i class="ti ti-info-circle"></i><h3 class="card-title mb-0">Détails de la réservation</h3></div></div>
            <div class="card-body">
                <div class="rv-grid">
                    <div class="rv-full">
                        <div class="rv-k">Client</div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="rv-avatar">{{ $initials }}</span>
                            <div class="rv-v">
                                <a href="{{ route('admin.customers.show', $res->customer) }}">{{ $res->customer->full_name }}</a>
                                <small>
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $res->customer->phone) }}" class="text-reset"><i class="ti ti-phone me-1"></i>{{ $res->customer->phone }}</a>
                                    @if($res->customer->email) · <a href="mailto:{{ $res->customer->email }}" class="text-reset">{{ $res->customer->email }}</a>@endif
                                </small>
                            </div>
                        </div>
                    </div>
                    <div><div class="rv-k">Chambre</div><div class="rv-v">{{ $res->room->label }}<small>{{ $res->room->type->name }}</small></div></div>
                    <div><div class="rv-k">Personnes</div><div class="rv-v">{{ $res->guests_count }} {{ $res->guests_count > 1 ? 'personnes' : 'personne' }}</div></div>
                    <div><div class="rv-k">Arrivée</div><div class="rv-v">{{ $res->check_in_date->copy()->locale('fr')->translatedFormat('l d F Y') }}<small>à partir de {{ \App\Models\Setting::get('checkin_hour') }}h00</small></div></div>
                    <div><div class="rv-k">Départ</div><div class="rv-v">{{ $res->check_out_at->copy()->locale('fr')->translatedFormat('l d F Y') }}<small>avant {{ $res->check_out_at->format('H\hi') }}</small></div></div>
                    <div><div class="rv-k">Durée</div><div class="rv-v">{{ $res->nights }} {{ $res->nights > 1 ? 'nuits' : 'nuit' }}<small>{{ \App\Support\Money::fmt($res->unit_price) }} / nuit (tarif figé)</small></div></div>
                    @if($res->special_requests)
                        <div class="rv-full"><div class="rv-k">Observations du client</div><div class="rv-v fw-normal">{{ $res->special_requests }}</div></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Paiements --}}
        <div class="card mb-3 mb-lg-0">
            <div class="card-header">
                <div class="rv-sec"><i class="ti ti-cash"></i><h3 class="card-title mb-0">Paiements</h3></div>
                <div class="card-actions"><span class="text-secondary small">{{ $res->payments->count() }} enregistrement{{ $res->payments->count() > 1 ? 's' : '' }}</span></div>
            </div>
            @forelse($res->payments->sortByDesc('id') as $p)
                <div class="rv-pay {{ $p->status }}">
                    <span class="rv-pay-ic"><i class="ti {{ $icon[$p->method] ?? 'ti-device-mobile' }}"></i></span>
                    <div class="rv-pay-main">
                        <div class="rv-pay-top"><span class="rv-pay-amount">@money($p->amount)</span>@status($p->status)</div>
                        <div class="small text-secondary mt-1">
                            @pm($p->method) · {{ $p->paid_at?->format('d/m/Y à H\hi') }}
                            @if($p->transaction_reference) · <span class="rv-tx">{{ $p->transaction_reference }}</span>@endif
                        </div>
                        @if($p->proof_path)<div class="mt-1"><a href="{{ route('admin.payments.proof', $p) }}" target="_blank" rel="noopener" class="small"><i class="ti ti-paperclip"></i> Voir le justificatif</a></div>@endif
                        @if($p->status === 'verified' && $p->verifier)<div class="small text-secondary mt-1"><i class="ti ti-user-check me-1"></i>Validé par {{ $p->verifier->name }}</div>@endif
                        @if($p->status === 'rejected')<div class="small text-secondary mt-1"><i class="ti ti-circle-x me-1"></i>Rejeté{{ $p->notes ? ' : ' . $p->notes : '' }}</div>@endif

                        @if($p->status === 'declared')
                            @can('reservations.verify_payment')
                                <div class="rv-pay-actions">
                                    <form method="POST" action="{{ route('admin.payments.verify', $p) }}" data-confirm="Confirmer que {{ \App\Support\Money::fmt($p->amount) }} ont bien été reçus ({{ $p->transaction_reference }}) ?" data-title="Valider le paiement">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-success"><i class="ti ti-check me-1"></i>Valider</button></form>
                                    <form method="POST" action="{{ route('admin.payments.verify', $p) }}" data-confirm="Rejeter ce paiement ?" data-title="Rejeter" data-reason data-danger>@csrf<input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-danger"><i class="ti ti-x me-1"></i>Rejeter</button></form>
                                </div>
                            @endcan
                        @endif
                    </div>
                </div>
            @empty
                <div class="rv-empty"><i class="ti ti-receipt-off"></i>Aucun paiement enregistré pour le moment.</div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════ COLONNE LATÉRALE ═══════════════ --}}
    <div class="col-lg-5 col-xl-4">
        <div class="rv-side">
            <div class="card mb-3">
                <div class="card-header"><div class="rv-sec"><i class="ti ti-receipt-2"></i><h3 class="card-title mb-0">Montants</h3></div></div>
                <div class="card-body">
                    <div class="rv-k">Total du séjour</div>
                    <div class="rv-total">@money($total)</div>
                    <div class="small text-secondary">{{ $res->nights }} nuit{{ $res->nights > 1 ? 's' : '' }} × @money($res->unit_price)</div>

                    <div class="rv-bar" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Part du total déjà validée">
                        <div class="rv-bar-fill" style="width: {{ $pct }}%"></div>
                        @if($depPct > 0 && $depPct < 100)<span class="rv-bar-mark" style="left: {{ $depPct }}%" title="Acompte requis"></span>@endif
                    </div>
                    <div class="rv-bar-legend"><span>{{ $pct }} % validé</span><span>@if($depPct > 0 && $depPct < 100)Acompte à {{ $depPct }} %@endif</span></div>

                    <div class="mt-3">
                        <div class="rv-row"><span>Acompte requis</span><span>@money($deposit) <span class="rv-chip {{ $depOk ? 'ok' : 'ko' }}">{{ $depOk ? '✓ couvert' : 'à couvrir' }}</span></span></div>
                        <div class="rv-row"><span>Montant validé</span><strong class="text-success">@money($paid)</strong></div>
                    </div>
                    <div class="rv-balance {{ $balance <= 0 ? 'zero' : '' }}"><span>{{ $balance <= 0 ? 'Entièrement réglé' : 'Solde du séjour' }}</span><span>@money(max(0, $balance))</span></div>
                    <div class="small text-secondary mt-2">Le montant tient compte des prolongations et changements de chambre du séjour.</div>
                </div>
            </div>

            @if($res->isOpen())
                @can('cashier.use')
                    <div class="card mb-3">
                        <div class="card-header"><div class="rv-sec"><i class="ti ti-cash-register"></i><h3 class="card-title mb-0">Encaisser au comptoir</h3></div></div>
                        <div class="card-body">
                            @include('admin.partials.pay-form', ['action' => route('admin.reservations.deposit', $res), 'default' => max(0, (int) $res->deposit_required - $paid), 'max' => $res->total_amount - $paid])
                        </div>
                    </div>
                @endcan
                @can('reservations.manage')
                    <form method="POST" action="{{ route('admin.reservations.cancel', $res) }}" data-confirm="Annuler cette réservation ?" data-title="Annulation" data-reason data-danger>@csrf
                        <button class="btn btn-outline-danger w-100"><i class="ti ti-circle-x me-1"></i>Annuler la réservation</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
</div>
@endsection