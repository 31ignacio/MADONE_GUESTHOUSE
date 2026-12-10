@extends('layouts.a4')
@section('title', $invoice->number)
@section('content')
@php $gh = \App\Models\Setting::class; $m = \App\Support\Money::class; $s = $invoice->snapshot ?? []; @endphp
@if($invoice->status === 'void')<div class="watermark">ANNULÉE</div>@endif
<div class="head">
    <div><img src="{{ $gh::logoUrl() }}" height="48" alt="Logo de {{ $gh::get('guesthouse_name') }}"><br>
        <div class="brand">{{ $gh::get('guesthouse_name') }}</div><div class="muted">{{ $gh::get('address') }}<br>{{ $gh::get('phone') }} {{ $gh::get('email') ? '· ' . $gh::get('email') : '' }}</div></div>
    <div style="text-align:right"><h1>{{ $invoice->type === 'credit_note' ? 'AVOIR' : 'FACTURE' }}</h1><div><strong>{{ $invoice->number }}</strong></div><div class="muted">{{ $invoice->issued_at->format('d/m/Y H:i') }}</div>
        @if($copy)<span class="badge">DUPLICATA</span>@endif @if($invoice->parent)<div class="muted">Annule la facture {{ $invoice->parent->number }}</div>@endif</div>
</div>
<div class="grid2">
    <div class="box"><div class="muted">Client</div><strong>{{ $invoice->customer->full_name }}</strong><br>{{ $invoice->customer->phone }}</div>
    <div class="box"><div class="muted">Séjour</div>{{ $s['room'] ?? '' }}<br>Du {{ $s['check_in'] ?? '' }} au {{ $s['check_out'] ?? '' }} — {{ $s['nights'] ?? '' }} nuitée(s)<br><span class="muted">Réf. séjour {{ $s['stay_code'] ?? '' }}</span></div>
</div>
<table><thead><tr><th>Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire</th><th class="r">Montant</th></tr></thead><tbody>
@foreach($invoice->items as $it)<tr><td>{{ $it->description }}</td><td class="r nw">{{ rtrim(rtrim(number_format($it->qty, 2, '.', ''), '0'), '.') }}</td><td class="r nw">{{ number_format($it->unit_price, 0, ',', ' ') }}</td><td class="r nw">{{ number_format($it->total, 0, ',', ' ') }}</td></tr>@endforeach
</tbody></table>
<table class="totals"><tr class="grand"><td>Total général</td><td class="r nw">{{ $m::fmt($invoice->total) }}</td></tr>
@if($folio && $invoice->type === 'invoice')
<tr><td>Paiements effectués</td><td class="r nw">{{ $m::fmt($folio['paid'] - $folio['refunded']) }}</td></tr>
<tr><td><strong>Solde restant dû</strong></td><td class="r nw"><strong>{{ $m::fmt(max(0, $folio['balance'])) }}</strong></td></tr>@endif</table>
@if($invoice->void_reason)<p class="muted">Motif : {{ $invoice->void_reason }}</p>@endif
<div class="foot">{{ $gh::get('invoice_footer') }}</div>
@endsection
