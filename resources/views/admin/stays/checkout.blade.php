@extends('layouts.admin')
@section('title', 'Départ · ' . $stay->customer->full_name)
@section('content')
@php
    $e = $p['early'];
    $balance = (int) $p['balance'];
    $paidNet = (int) ($p['paid'] - $p['refunded']);
    $tone = $balance > 0 ? 'due' : ($balance < 0 ? 'refund' : 'ok');
    $balanceLabel = $balance < 0 ? 'À rembourser' : ($balance === 0 ? 'Compte soldé' : 'Reste à payer');
@endphp

<style>
    .co { --co-line: var(--tblr-border-color, #e6e7e9); --co-muted: var(--tblr-secondary, #6c7a91);
          --co-alt: var(--tblr-bg-surface-secondary, #f6f8fb); --co-green: #165450;
          --co-gap: clamp(.8rem, .55rem + 1vw, 1.4rem); }
    .co .card { margin: 0; }

    /* Bandeau de synthèse */
    .co-sum { display: grid; gap: var(--co-gap); margin-bottom: var(--co-gap); grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); }
    .co-stat { padding: 1rem 1.15rem; border: 1px solid var(--co-line); border-radius: 10px; background: var(--tblr-bg-surface, #fff); min-width: 0; }
    .co-stat .lbl { font-size: .78rem; font-weight: 600; color: var(--co-muted); }
    .co-stat .val { font-size: clamp(1.35rem, 1.05rem + 1.1vw, 1.85rem); font-weight: 700; line-height: 1.15; margin-top: .2rem; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .co-stat.ok { background: #e7f6ec; border-color: #b6e2c3; } .co-stat.ok .val, .co-stat.ok .lbl { color: #1b7a3d; }
    .co-stat.due { background: #fdecec; border-color: #f4bcbc; } .co-stat.due .val, .co-stat.due .lbl { color: #b42318; }
    .co-stat.refund { background: #fff1d6; border-color: #f3d98f; } .co-stat.refund .val, .co-stat.refund .lbl { color: #8a5a00; }

    .co-layout { display: grid; gap: var(--co-gap); grid-template-columns: minmax(0, 1fr); align-items: start; }
    @media (min-width: 992px) { .co-layout { grid-template-columns: repeat(2, minmax(0, 1fr)); } .co-form { position: sticky; top: 1rem; } }

    .co-sec { display: flex; align-items: center; gap: .6rem; }
    .co-ic { width: 32px; aspect-ratio: 1; border-radius: 8px; background: color-mix(in srgb, var(--co-green) 11%, transparent); color: var(--co-green); display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }

    /* Relevé */
    .co-rows { margin: 0; }
    .co-row { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; padding: .55rem 0; border-bottom: 1px dashed var(--co-line); font-variant-numeric: tabular-nums; }
    .co-row:last-child { border-bottom: 0; }
    .co-row dt { font-weight: 400; color: var(--co-muted); }
    .co-row dd { margin: 0; font-weight: 600; text-align: right; overflow-wrap: anywhere; }
    .co-row.strong dt { color: inherit; font-weight: 600; }
    .co-row.penalty { color: #c2410c; } .co-row.penalty dt { color: inherit; }
    .co-group { margin-top: 1rem; padding-top: .35rem; border-top: 2px solid var(--co-line); }
    .co-group-title { font-size: .75rem; font-weight: 700; color: var(--co-muted); margin: .6rem 0 .1rem; }
    .co-total { display: flex; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; margin-top: .9rem; border-radius: 8px; background: var(--co-alt); font-weight: 700; font-size: 1.1rem; font-variant-numeric: tabular-nums; }

    /* Formulaire */
    .co-form .form-label { font-size: .85rem; font-weight: 600; }
    .co-box { padding: 1rem; border: 1px solid var(--co-line); border-radius: 8px; background: var(--co-alt); }
    .co-box-title { font-weight: 600; margin-bottom: .6rem; display: flex; align-items: center; gap: .5rem; }
    @media (max-width: 575.98px) {
        .co .form-control, .co .form-select { font-size: 16px; min-height: 44px; }
        .co-form .card-footer { display: grid; grid-template-columns: 1fr; gap: .5rem; }
        .co-form .card-footer .btn { min-height: 46px; }
    }
</style>

<div class="co">

    {{-- Synthèse --}}
    <section class="co-sum" aria-label="Synthèse du départ">
        <div class="co-stat"><div class="lbl">Total à facturer</div><div class="val">@money($p['billed'])</div></div>
        <div class="co-stat"><div class="lbl">Déjà payé</div><div class="val text-success">@money($paidNet)</div></div>
        <div class="co-stat {{ $tone }}"><div class="lbl">{{ $balanceLabel }}</div><div class="val">@money(abs($balance))</div></div>
    </section>

    <div class="co-layout">

        {{-- ═══════════ DÉTAIL DU CALCUL ═══════════ --}}
        <div class="card">
            <div class="card-header">
                <div class="co-sec"><span class="co-ic"><i class="ti ti-calculator"></i></span><h3 class="card-title mb-0">Détail du calcul</h3></div>
                <div class="card-actions">
                    @if($p['type'] === 'early')<span class="badge bg-orange-lt">Départ anticipé</span>@elseif($p['type'] === 'overstay')<span class="badge bg-red-lt">Dépassement</span>@else<span class="badge bg-green-lt">Départ normal</span>@endif
                </div>
            </div>
            <div class="card-body">
                <dl class="co-rows">
                    <div class="co-row"><dt>Chambre</dt><dd>{{ $stay->room->label }}</dd></div>
                    <div class="co-row"><dt>Arrivée</dt><dd>{{ $stay->check_in_at->format('d/m/Y H:i') }}</dd></div>
                    <div class="co-row"><dt>Départ prévu</dt><dd>{{ \Carbon\Carbon::parse($p['planned_end'])->format('d/m/Y') }} ({{ $p['nights_booked'] }} nuit(s))</dd></div>
                    <div class="co-row"><dt>Départ constaté (maintenant)</dt><dd>{{ now()->format('d/m/Y H:i') }}</dd></div>
                </dl>

                <div class="co-group">
                    <div class="co-group-title">Hébergement</div>
                    <dl class="co-rows">
                        <div class="co-row strong"><dt>Nuits consommées</dt><dd>{{ $p['nights_consumed'] }}</dd></div>
                        @if($e)
                            <div class="co-row"><dt>Montant consommé (hébergement)</dt><dd>@money($e['consumed_amount'])</dd></div>
                            <div class="co-row"><dt>Nuits restantes</dt><dd>{{ $e['remaining_nights'] }}</dd></div>
                            <div class="co-row"><dt>Valeur des nuits restantes</dt><dd>@money($e['remaining_value'])</dd></div>
                            <div class="co-row penalty"><dt>Pénalité {{ \App\Support\Money::pct($p['penalty_pct']) }} % × @money($e['remaining_value'])</dt><dd>@money($e['penalty'])</dd></div>
                            <div class="co-row strong"><dt>Montant final hébergement + pénalité</dt><dd>@money($e['final_amount'])</dd></div>
                        @elseif($p['type'] === 'overstay')
                            <div class="co-row"><dt>Nuits supplémentaires</dt><dd>{{ $p['extra_nights'] }}</dd></div>
                            <div class="co-row"><dt>Hébergement recalculé</dt><dd>@money($p['accommodation'])</dd></div>
                        @else
                            <div class="co-row"><dt>Hébergement</dt><dd>@money($p['accommodation'])</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="co-group">
                    <div class="co-group-title">Autres lignes</div>
                    <dl class="co-rows">
                        <div class="co-row"><dt>Consommations bar</dt><dd>@money($p['bar'])</dd></div>
                        <div class="co-row"><dt>Réfrigérateur</dt><dd>@money($p['minibar'])</dd></div>
                        <div class="co-row"><dt>Prestations</dt><dd>@money($p['services'])</dd></div>
                    </dl>
                </div>

                <div class="co-total"><span>Total à facturer</span><span>@money($p['billed'])</span></div>
                <dl class="co-rows mt-2">
                    <div class="co-row"><dt>Déjà payé</dt><dd class="text-success">@money($p['paid'] - $p['refunded'])</dd></div>
                    <div class="co-row strong {{ $balance > 0 ? 'text-danger' : 'text-success' }}"><dt>{{ $balanceLabel }}</dt><dd>@money(abs($balance))</dd></div>
                </dl>
            </div>
        </div>

        {{-- ═══════════ VALIDATION DU DÉPART ═══════════ --}}
        <form method="POST" action="{{ route('admin.stays.checkout.store', $stay) }}" class="card co-form" data-confirm="Valider le départ et clôturer le séjour ? La facture sera émise." data-title="Départ">@csrf
            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="card-header"><div class="co-sec"><span class="co-ic"><i class="ti ti-door-exit"></i></span><h3 class="card-title mb-0">Valider le départ</h3></div></div>
            <div class="card-body"><div class="row g-3">
                @if($p['type'] === 'early')
                    <div class="col-12"><label class="form-label" for="co-reason">Raison du départ anticipé *</label><input id="co-reason" name="reason" class="form-control" required maxlength="255" value="{{ old('reason') }}" placeholder="Ex. : imprévu familial, autre hébergement…"></div>
                    @can('early_departure.waive')<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="waive_penalty" value="1"><span class="form-check-label">Annuler la pénalité (geste commercial, tracé)</span></label></div>@endcan
                @endif

                @can('cashier.use')
                    @if($p['balance'] > 0)
                    <div class="col-12"><div class="co-box">
                        <div class="co-box-title"><i class="ti ti-cash-register"></i>Encaisser maintenant</div>
                        <div class="row g-2">
                            <div class="col-6"><label class="form-label" for="co-amount">Montant</label><input id="co-amount" type="number" name="pay_amount" min="0" max="{{ $p['balance'] }}" value="{{ $p['balance'] }}" class="form-control" placeholder="Montant"></div>
                            <div class="col-6"><label class="form-label" for="co-method">Mode</label><select id="co-method" name="pay_method" class="form-select">@foreach(\App\Support\Status::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                            <div class="col-12"><label class="form-label" for="co-tx">Référence de transaction</label><input id="co-tx" name="pay_tx" class="form-control" placeholder="Référence de transaction (Mobile Money)"></div>
                        </div>
                    </div></div>
                    @endif
                @endcan

                @if($p['balance'] < 0) @can('refunds.create')
                    <div class="col-12"><div class="co-box">
                        <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="refund_now" value="1" checked><span class="form-check-label">Rembourser maintenant @money(-$p['balance'])</span></label>
                        <select name="refund_method" class="form-select" aria-label="Mode de remboursement">@foreach(\App\Support\Status::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    </div></div>
                @endcan @endif

                @if($p['balance'] > 0)
                    <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="allow_debt" value="1"><span class="form-check-label">Autoriser le départ avec un solde impayé (créance)</span></label></div>
                @endif

                @cannot('cashier.use')@if($p['balance'] > 0)<div class="col-12"><div class="alert alert-info mb-0">Faites régler le solde à la caisse avant le départ.</div></div>@endif @endcannot
            </div></div>
            <div class="card-footer text-end"><a href="{{ route('admin.stays.show', $stay) }}" class="btn">Retour</a>
                <button class="btn btn-primary">Valider le départ</button></div>
        </form>
    </div>
</div>
@endsection