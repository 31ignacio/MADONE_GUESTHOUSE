@extends('layouts.a4')
@section('title', 'Compte du séjour ' . $stay->code)
@section('content')
@php $gh = \App\Models\Setting::class; $m = \App\Support\Money::class; @endphp
<div class="head"><div><div class="brand">{{ $gh::get('guesthouse_name') }}</div><div class="muted">{{ $gh::get('address') }}</div></div>
    <div style="text-align:right"><h1>COMPTE DU SÉJOUR</h1><span class="badge">DOCUMENT NON FISCAL</span><div class="muted">Édité le {{ now()->format('d/m/Y H:i') }}</div></div></div>
<div class="grid2"><div class="box"><div class="muted">Client</div><strong>{{ $stay->customer->full_name }}</strong><br>{{ $stay->customer->phone }}</div>
    <div class="box"><div class="muted">Séjour {{ $stay->code }}</div>{{ $stay->room->label }}<br>Arrivée {{ $stay->check_in_at->format('d/m/Y H:i') }}<br>Départ prévu {{ $stay->expected_check_out_at->format('d/m/Y H:i') }}</div></div>
<table><thead><tr><th>Désignation</th><th class="r">Montant</th></tr></thead><tbody>
<tr><td>Hébergement ({{ $stay->nights_consumed ?? $stay->nights_booked }} nuit(s))</td><td class="r nw">{{ number_format($folio['accommodation'], 0, ',', ' ') }}</td></tr>
@foreach($items as $c)<tr><td>{{ $c->source === 'minibar' ? 'Réfrigérateur – ' : '' }}{{ $c->description }}</td><td class="r nw">{{ number_format($c->total, 0, ',', ' ') }}</td></tr>@endforeach
@if($folio['penalty'] > 0)<tr><td>Pénalité de départ anticipé</td><td class="r nw">{{ number_format($folio['penalty'], 0, ',', ' ') }}</td></tr>@endif
</tbody></table>
<table class="totals"><tr class="grand"><td>Total</td><td class="r nw">{{ $m::fmt($folio['billed']) }}</td></tr><tr><td>Payé</td><td class="r nw">{{ $m::fmt($folio['paid'] - $folio['refunded']) }}</td></tr><tr><td><strong>{{ $folio['balance'] < 0 ? 'À rembourser' : 'Solde restant dû' }}</strong></td><td class="r nw"><strong>{{ $m::fmt(abs($folio['balance'])) }}</strong></td></tr></table>
@endsection
