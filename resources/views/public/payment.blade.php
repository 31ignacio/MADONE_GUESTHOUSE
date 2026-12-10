@extends('layouts.public')
@section('title', 'Réservation ' . $res->reference)
@section('noindex', '1')
@section('content')
@php
    $m = \App\Support\Money::class;
    $st = \App\Support\Status::class;

    $stage = ['pending_payment' => 1, 'payment_to_verify' => 2, 'confirmed' => 3, 'checked_in' => 4, 'completed' => 4][$res->status] ?? 0;
    $closed = in_array($res->status, ['cancelled', 'expired'], true);
    $paid = $res->verifiedPaid();
    $balance = max(0, $res->total_amount - max($paid, $res->deposit_required));
    $barOrders = collect($barOrders ?? []);
    $barTotal = $barOrders->where('status', 'completed')->sum('total');
    $pill = $closed ? 'off' : ($stage >= 3 ? 'ok' : 'wait');
    $roomLabel = $res->room->name ?: 'Chambre ' . $res->room->number;
@endphp

<style>
    .pay-page { --brand: #165450; --line: #e1e7e5; --soft: #f5f8f7; --mute: #5f6d6a; --ink: #1c2826; padding: 1.5rem 0 3.5rem; color: var(--ink); }
    .pay-page .min-w-0 { min-width: 0; }

    .pay-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: .75rem; margin-bottom: 1.5rem; }
    .pay-ref { display: flex; align-items: center; flex-wrap: wrap; gap: .6rem; margin: .15rem 0 .35rem; font-size: clamp(1.5rem, 1.1rem + 1.6vw, 2.1rem); font-weight: 700; color: var(--brand); overflow-wrap: anywhere; }
    .pay-copy { font-size: .78rem; font-weight: 600; padding: .3rem .7rem; border: 1px solid var(--line); border-radius: 6px; background: #fff; color: var(--ink); cursor: pointer; }
    .pay-copy:hover { border-color: var(--brand); }
    .pay-copy.copied { background: var(--brand); border-color: var(--brand); color: #fff; }

    .pay-pill { display: inline-block; padding: .3rem .8rem; border-radius: 999px; font-size: .82rem; font-weight: 600; white-space: nowrap; }
    .pay-pill.ok { background: #e3f3ea; color: #166534; }
    .pay-pill.wait { background: #fdf0d5; color: #8a5300; }
    .pay-pill.off { background: #eceeed; color: #55615e; }
    .pay-pill.sm { font-size: .75rem; padding: .2rem .6rem; }

    .pay-steps { display: grid; grid-template-columns: repeat(4, 1fr); list-style: none; padding: 0; margin: 0 0 1.75rem; }
    .pay-steps li { position: relative; text-align: center; font-size: .8rem; color: var(--mute); }
    .pay-steps li::before { content: ''; position: absolute; top: 13px; left: calc(-50% + 16px); right: calc(50% + 16px); height: 2px; background: var(--line); }
    .pay-steps li:first-child::before { display: none; }
    .pay-steps .dot { position: relative; z-index: 1; display: grid; place-items: center; width: 28px; height: 28px; margin: 0 auto .4rem; border-radius: 50%; border: 2px solid var(--line); background: #fff; font-weight: 700; font-size: .8rem; }
    .pay-steps li.done, .pay-steps li.now { color: var(--ink); font-weight: 600; }
    .pay-steps li.done::before, .pay-steps li.now::before { background: var(--brand); }
    .pay-steps li.done .dot { background: var(--brand); border-color: var(--brand); color: #fff; }
    .pay-steps li.now .dot { border-color: var(--brand); color: var(--brand); }

    .pay-grid { display: grid; gap: 1.25rem; grid-template-columns: minmax(0, 1fr); grid-template-areas: "main" "side" "extra"; }
    .pay-main, .pay-extra { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
    .pay-main { grid-area: main; } .pay-side { grid-area: side; } .pay-extra { grid-area: extra; }
    @media (min-width: 992px) {
        .pay-grid { grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); grid-template-areas: "main side" "extra side"; align-items: start; }
        .pay-side { position: sticky; top: 1rem; }
    }

    .pay-card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: clamp(1rem, .8rem + .8vw, 1.5rem); }
    .pay-h { display: flex; align-items: center; gap: .6rem; margin: 1.5rem 0 .75rem; font-size: 1.05rem; font-weight: 700; }
    .pay-h .n { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; background: var(--brand); color: #fff; font-size: .78rem; }
    .pay-card > .pay-h:first-child { margin-top: 0; }

    .pay-amount { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: .5rem 1.5rem; padding: 1rem 1.15rem; border-radius: 8px; background: var(--soft); border: 1px solid var(--line); }
    .pay-amount small { display: block; color: var(--mute); font-size: .82rem; }
    .pay-amount strong { display: block; font-size: clamp(1.8rem, 1.3rem + 2.4vw, 2.6rem); line-height: 1.1; color: var(--brand); font-variant-numeric: tabular-nums; }
    .pay-amount span { font-size: .88rem; color: var(--mute); max-width: 30ch; }

    .pay-note { margin-top: 1rem; padding: .75rem 1rem; border-radius: 8px; border-left: 4px solid var(--mute); background: var(--soft); font-size: .92rem; line-height: 1.55; }
    .pay-note.warn { border-left-color: #d97706; background: #fff8eb; }
    .pay-note.info { border-left-color: #2563eb; background: #eff5ff; }
    .pay-note.ok { border-left-color: #16a34a; background: #effaf2; }
    .pay-note.bad { border-left-color: #dc2626; background: #fef1f1; }
    .pay-card > .pay-note:first-child { margin-top: 0; }

    .pay-nets { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); }
    .pay-net { padding: 1rem; border: 1px solid var(--line); border-radius: 8px; }
    .pay-net b { display: block; font-size: .95rem; }
    .pay-net .num { display: block; margin: .3rem 0 .15rem; font-size: 1.35rem; font-weight: 700; letter-spacing: .02em; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .pay-net small { color: var(--mute); }
    .pay-net .pay-copy { margin-top: .75rem; width: 100%; padding: .55rem; }
    .pay-hint { margin: .9rem 0 0; font-size: .9rem; color: var(--mute); }
    .pay-hint strong { color: var(--ink); }

    .pay-form .form-label { font-weight: 600; font-size: .9rem; }
    .pay-form .form-control { min-height: 46px; }
    .pay-choice { display: grid; gap: .5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 120px), 1fr)); }
    .pay-choice label { display: grid; place-items: center; min-height: 44px; padding: .4rem .75rem; border: 1px solid var(--line); border-radius: 6px; font-weight: 600; font-size: .92rem; cursor: pointer; text-align: center; }
    .pay-choice label:hover { border-color: #9fb3af; }
    .btn-check:checked + label { border-color: var(--brand); background: #eaf3f1; color: var(--brand); box-shadow: inset 0 0 0 1px var(--brand); }
    .btn-check:focus-visible + label { outline: 2px solid var(--brand); outline-offset: 2px; }
    .pay-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 1.4rem; border: 0; border-radius: 6px; background: var(--brand); color: #fff; font-weight: 600; text-decoration: none; cursor: pointer; }
    .pay-btn:hover { background: #0f3f3c; color: #fff; }
    .pay-btn:disabled { opacity: .65; cursor: wait; }
    .pay-btn.line { background: #fff; color: var(--brand); border: 1px solid var(--brand); }
    .pay-btn.line:hover { background: var(--brand); color: #fff; }
    .pay-btn.wa { background: #1fa855; }
    .pay-btn.wa:hover { background: #178a45; }
    @media (max-width: 575.98px) { .pay-form .form-control { font-size: 16px; } .pay-btn.full-sm { width: 100%; } }

    .pay-room { margin: 0 0 .9rem; font-size: 1.35rem; font-weight: 700; color: var(--brand); }
    .pay-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid var(--line); font-size: .92rem; }
    .pay-row > :first-child { color: var(--mute); }
    .pay-row > :last-child { text-align: right; font-variant-numeric: tabular-nums; }
    .pay-row.total { font-size: 1.1rem; font-weight: 700; border-bottom: 2px solid var(--brand); }
    .pay-row.total > :first-child { color: var(--ink); }

    .pay-code { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem 1.15rem; margin-bottom: 1.25rem; border: 1px solid #f0cf8a; border-radius: 10px; background: #fff8eb; }
    .pay-code strong { font-size: 1.5rem; letter-spacing: .14em; margin-right: .75rem; font-variant-numeric: tabular-nums; }

    .pay-wa { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; }
    .pay-order { margin-top: .75rem; padding: .9rem 1rem; border: 1px solid var(--line); border-radius: 8px; }
    .pay-order.off { background: var(--soft); color: var(--mute); }
    .pay-order-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; }
    .pay-order ul { list-style: none; margin: .6rem 0 0; padding: 0; }
    .pay-order li { display: flex; justify-content: space-between; gap: 1rem; padding: .3rem 0; font-size: .92rem; }
    .pay-order .sum { display: flex; justify-content: space-between; margin-top: .4rem; padding-top: .6rem; border-top: 1px solid var(--line); font-weight: 700; }
</style>

<div class="container pay-page">

    <header class="pay-head">
        <div class="min-w-0">
            <div class="small text-secondary">Réservation</div>
            <h1 class="pay-ref">
                <span>{{ $res->reference }}</span>
                <button type="button" class="pay-copy" data-copy="{{ $res->reference }}">Copier</button>
            </h1>
            <div class="text-secondary">{{ $roomLabel }} · {{ $res->room->type->name }} · du {{ $res->check_in_date->format('d/m/Y') }} au {{ $res->check_out_at->format('d/m/Y') }}</div>
        </div>
        <span class="pay-pill {{ $pill }}">{{ $st::label($res->status) }}</span>
    </header>

    @unless($closed)
        <ol class="pay-steps" aria-label="Avancement de la réservation">
            @foreach([1 => 'Réservation créée', 2 => 'Paiement déclaré', 3 => 'Confirmée', 4 => 'Séjour'] as $n => $label)
                <li class="{{ $stage >= $n ? 'done' : ($stage + 1 === $n ? 'now' : '') }}">
                    <span class="dot">{{ $stage >= $n ? '✓' : $n }}</span>{{ $label }}
                </li>
            @endforeach
        </ol>
    @endunless

    @if(session('access_code'))
        <div class="pay-code">
            <div class="min-w-0">
                <div class="fw-semibold">Conservez votre code d'accès</div>
                <div class="small text-secondary">Il ne sera plus affiché. Avec la référence <strong>{{ $res->reference }}</strong>, il permet de suivre votre réservation depuis « Ma réservation ».</div>
            </div>
            <div class="d-flex align-items-center"><strong>{{ session('access_code') }}</strong><button type="button" class="pay-copy" data-copy="{{ session('access_code') }}">Copier</button></div>
        </div>
    @endif

    <div class="pay-grid">

        <div class="pay-main">
            @if($res->status === 'pending_payment')
                <section class="pay-card">
                    <div class="pay-amount">
                        <div><small>Montant à déposer</small><strong>{{ $m::fmt($due) }}</strong></div>
                        <span>Pour confirmer votre réservation. Solde de {{ $m::fmt($balance) }} à régler à la réception.</span>
                    </div>

                    @if($res->expires_at)
                        <div class="pay-note warn">
                            Chambre conservée jusqu'au <strong>{{ $res->expires_at->format('d/m/Y à H\hi') }}</strong>.
                            <strong data-expires="{{ $res->expires_at->toIso8601String() }}"></strong>
                            Passé ce délai sans paiement, la réservation expire.
                        </div>
                    @endif

                    <h2 class="pay-h"><span class="n">1</span>Faites le dépôt Mobile Money</h2>
                    @if(\App\Models\Setting::get('booking_instructions'))
                        <p class="small text-secondary">{{ \App\Models\Setting::get('booking_instructions') }}</p>
                    @endif

                    <div class="pay-nets">
                        @forelse($accounts as $a)
                            <div class="pay-net">
                                <b>{{ $st::method($a->network) }}</b>
                                <span class="num">{{ $a->number }}</span>
                                <small>Bénéficiaire : {{ $a->beneficiary }}</small>
                                <button type="button" class="pay-copy" data-copy="{{ preg_replace('/\s+/', '', $a->number) }}">Copier le numéro</button>
                            </div>
                        @empty
                            <div class="pay-note info w-100">Les moyens de paiement ne sont pas encore configurés. Contactez l'établissement.</div>
                        @endforelse
                    </div>

                    @if($accounts->isNotEmpty())
                        <p class="pay-hint">Déposez exactement <strong>{{ $m::fmt($due) }}</strong>. Référence à indiquer si elle vous est demandée : <strong>{{ $res->reference }}</strong>.</p>

                        <h2 class="pay-h"><span class="n">2</span>Déclarez votre paiement</h2>

                        @if($errors->any())
                            <div class="pay-note bad mb-3" role="alert">
                                <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('public.payment.declare', $res->reference) }}" enctype="multipart/form-data" class="row g-3 pay-form">
                            @csrf
                            <div class="col-12">
                                <label class="form-label">Réseau utilisé *</label>
                                <div class="pay-choice">
                                    @foreach($accounts as $a)
                                        <input type="radio" class="btn-check" name="method" id="net-{{ $a->network }}" value="{{ $a->network }}" required @checked(old('method', $accounts->first()->network) === $a->network)>
                                        <label for="net-{{ $a->network }}">{{ $st::method($a->network) }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="tx">Référence de la transaction *</label>
                                <input id="tx" name="transaction_reference" class="form-control" value="{{ old('transaction_reference') }}" required minlength="4" maxlength="80" placeholder="Numéro reçu par SMS après le dépôt" autocomplete="off">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="proof">Capture ou justificatif <span class="text-secondary fw-normal">(facultatif)</span></label>
                                <input id="proof" type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-12"><button class="pay-btn w-100" data-submit>Déclarer mon paiement</button></div>
                        </form>
                    @endif
                </section>

            @elseif($res->status === 'payment_to_verify')
                <section class="pay-card">
                    <div class="pay-note info">
                        <strong>Paiement déclaré, vérification en cours.</strong><br>
                        Votre réservation sera confirmée dès que notre équipe aura validé votre paiement. Vous pouvez revenir sur cette page à tout moment avec votre référence et votre code d'accès.
                    </div>
                    @if($declared)
                        <div class="mt-3">
                            <div class="pay-row"><span>Montant déclaré</span><strong>{{ $m::fmt($declared->amount) }}</strong></div>
                            <div class="pay-row"><span>Réseau</span><span>{{ $st::method($declared->method) }}</span></div>
                            <div class="pay-row"><span>Référence de transaction</span><span>{{ $declared->transaction_reference }}</span></div>
                        </div>
                    @endif
                </section>

            @elseif($res->status === 'confirmed')
                <section class="pay-card">
                    <div class="pay-note ok">
                        <strong>Votre réservation est confirmée.</strong><br>
                        Présentez-vous à la réception à partir de {{ \App\Models\Setting::get('checkin_hour') }}h00 le {{ $res->check_in_date->format('d/m/Y') }}.
                        @if($balance > 0) Solde à régler sur place : <strong>{{ $m::fmt($balance) }}</strong>.@endif
                    </div>
                </section>

            @elseif($closed)
                <section class="pay-card">
                    <div class="pay-note">Cette réservation n'est plus active. Vous pouvez <a href="{{ route('public.rooms') }}">effectuer une nouvelle réservation</a>.</div>
                </section>
            @endif
        </div>

        <aside class="pay-side">
            <div class="pay-card">
                <div class="small text-secondary">{{ $res->room->type->name }}</div>
                <h2 class="pay-room">{{ $roomLabel }}</h2>
                <div class="pay-row"><span>Client</span><span>{{ $res->customer->full_name }}</span></div>
                <div class="pay-row"><span>Arrivée</span><span>{{ $res->check_in_date->format('d/m/Y') }} dès {{ \App\Models\Setting::get('checkin_hour') }}h00</span></div>
                <div class="pay-row"><span>Départ au plus tard</span><span>{{ $res->check_out_at->format('d/m/Y \à H\hi') }}</span></div>
                <div class="pay-row"><span>Durée</span><span>{{ $res->nights }} nuit{{ $res->nights > 1 ? 's' : '' }}</span></div>
                <div class="pay-row total"><span>{{ $folio ? 'Total cumulé de la facture' : 'Total de la réservation' }}</span><span>{{ $m::fmt($folio['billed'] ?? $res->total_amount) }}</span></div>
                <div class="pay-row"><span>Acompte requis</span><span>{{ $m::fmt($res->deposit_required) }}</span></div>
                <div class="pay-row"><span>Déjà validé</span><span>{{ $m::fmt($paid) }}</span></div>
                <div class="pay-row"><span>{{ $folio ? 'Solde du compte séjour' : 'Solde à la réception' }}</span><span>{{ $m::fmt($folio['balance'] ?? $balance) }}</span></div>
                <a class="pay-btn line w-100 mt-3" href="{{ route('public.receipt', $res->receipt_token) }}" target="_blank" rel="noopener">Récapitulatif imprimable</a>
            </div>
        </aside>

        <div class="pay-extra">
            @if($res->stay?->isActive())
                <section class="pay-card" aria-labelledby="fridge-title">
                    <h2 id="fridge-title" class="pay-h mb-1">Boissons du réfrigérateur</h2>
                    <p class="small text-secondary">Après consommation, déclarez les boissons pour les ajouter au compte de votre séjour. Si vous ne le faites pas, la caisse pourra les ajouter après vérification. La quantité en stock est propre à votre chambre.</p>
                    @if($minibarProducts->isNotEmpty())
                        <form method="POST" action="{{ route('public.payment.minibar', $res->reference) }}" class="row g-2 align-items-end">@csrf
                            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                            <div class="col-12">
                                <label class="form-label" for="minibar-product">Boisson</label>
                                <select id="minibar-product" name="product_id" class="form-select" required>
                                    <option value="">Choisir une boisson…</option>
                                    @foreach($minibarProducts as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5"><label class="form-label" for="minibar-quantity">Quantité</label><input id="minibar-quantity" name="quantity" type="number" min="1" max="9999" value="1" class="form-control" required></div>
                            <div class="col-7"><button class="pay-btn w-100">Ajouter à mon compte</button></div>
                        </form>
                    @else
                        <div class="pay-note info">Aucune boisson n'est actuellement disponible dans le réfrigérateur de votre chambre.</div>
                    @endif
                </section>
            @endif

            @if($minibarConsumptions->isNotEmpty())
                <section class="pay-card" aria-labelledby="fridge-consumptions-title">
                    <h2 id="fridge-consumptions-title" class="pay-h mb-1">Consommations enregistrées</h2>
                    @foreach($minibarConsumptions as $consumption)
                        <div class="pay-row">
                            <div>
                                <div>{{ $consumption->qty }} × {{ $consumption->description }}</div>
                                <div class="small text-secondary">Prix unitaire : {{ $m::fmt($consumption->unit_price) }}</div>
                            </div>
                            <strong>{{ $m::fmt($consumption->total) }}</strong>
                        </div>
                    @endforeach
                </section>
            @endif

            @if($whatsapp)
                <section class="pay-card pay-wa">
                    <div class="min-w-0">
                        <div class="fw-semibold">Accélérez la confirmation</div>
                        <div class="small text-secondary">Envoyez votre récapitulatif à l'établissement sur WhatsApp. Ce message ne vaut pas preuve de paiement : seule la vérification par l'établissement confirme la réservation.</div>
                    </div>
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="pay-btn wa full-sm">Envoyer sur WhatsApp</a>
                </section>
            @endif

            <section class="pay-card" aria-labelledby="bar-orders-title">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 id="bar-orders-title" class="pay-h mb-1">Mes commandes au bar</h2>
                        <p class="small text-secondary mb-0">Commandes imputées à votre chambre et ajoutées au compte de votre séjour.</p>
                    </div>
                    @if($barOrders->where('status', 'completed')->isNotEmpty())
                        <div class="text-end"><div class="small text-secondary">Total bar</div><strong class="fs-5">{{ $m::fmt($barTotal) }}</strong></div>
                    @endif
                </div>

                @forelse($barOrders as $order)
                    <article class="pay-order {{ $order->status === 'cancelled' ? 'off' : '' }}">
                        <div class="pay-order-head">
                            <div><div class="fw-semibold">{{ $order->number }}</div><div class="small text-secondary">{{ $order->created_at->format('d/m/Y à H\hi') }}</div></div>
                            @if($order->status === 'completed')<span class="pay-pill ok sm">Ajoutée au compte chambre</span>@else<span class="pay-pill off sm">Commande annulée</span>@endif
                        </div>
                        <ul>
                            @foreach($order->items as $item)
                                <li><span>{{ $item->qty }} × {{ $item->name }}</span><span class="text-nowrap">{{ $m::fmt($item->total) }}</span></li>
                            @endforeach
                        </ul>
                        <div class="sum"><span>Total de la commande</span><span class="text-nowrap">{{ $m::fmt($order->total) }}</span></div>
                        @if($order->status === 'cancelled' && $order->cancel_reason)<div class="small text-secondary mt-2">Motif de l'annulation : {{ $order->cancel_reason }}</div>@endif
                    </article>
                @empty
                    <p class="text-secondary mt-3 mb-0">{{ $res->stay ? 'Aucune commande au bar imputée à votre chambre pour le moment.' : 'Le suivi de vos commandes au bar sera disponible après votre arrivée.' }}</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-copy]');
        if (!b) return;
        try { await navigator.clipboard.writeText(b.dataset.copy); }
        catch (_) {
            const t = document.createElement('textarea');
            t.value = b.dataset.copy; document.body.appendChild(t); t.select();
            try { document.execCommand('copy'); } finally { t.remove(); }
        }
        const old = b.textContent;
        b.textContent = 'Copié ✓'; b.classList.add('copied');
        setTimeout(() => { b.textContent = old; b.classList.remove('copied'); }, 1800);
    });

    document.querySelectorAll('[data-expires]').forEach((el) => {
        const end = new Date(el.dataset.expires).getTime();
        if (Number.isNaN(end)) return;
        const tick = () => {
            const ms = end - Date.now();
            if (ms <= 0) { el.textContent = 'Le délai est dépassé.'; return false; }
            const min = Math.floor(ms / 60000), h = Math.floor(min / 60), d = Math.floor(h / 24);
            el.textContent = d ? `Il reste ${d} j ${h % 24} h.` : h ? `Il reste ${h} h ${String(min % 60).padStart(2, '0')} min.` : `Il reste ${min} min.`;
            return true;
        };
        if (tick()) { const t = setInterval(() => { if (!tick()) clearInterval(t); }, 30000); }
    });

    document.querySelectorAll('form.pay-form').forEach((f) => {
        f.addEventListener('submit', () => {
            const b = f.querySelector('[data-submit]');
            if (!b) return;
            b.dataset.label = b.textContent;
            b.disabled = true;
            b.textContent = 'Envoi en cours…';
        });
    });
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('[data-submit]').forEach((b) => { b.disabled = false; if (b.dataset.label) b.textContent = b.dataset.label; });
    });
</script>
@endpush