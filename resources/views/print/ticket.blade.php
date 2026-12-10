@extends('layouts.thermal')
@section('title', 'Ticket ' . $stay->ticket_number)
@section('toolbar')@endsection
@section('content')
@php $gh = \App\Models\Setting::class; $m = \App\Support\Money::class; $res = $stay->reservation; @endphp
<div class="c">
    <img class="logo" src="{{ $gh::logoUrl() }}" alt="Logo de {{ $gh::get('guesthouse_name') }}"><br>
    <div class="big">{{ mb_strtoupper($gh::get('guesthouse_name')) }}</div>
    @if($gh::get('address'))<div class="small">{{ $gh::get('address') }}</div>@endif
    @if($gh::get('phone'))<div class="small">Tél. {{ $gh::get('phone') }}</div>@endif
</div>
<hr>
<div class="c b">TICKET D'ARRIVÉE</div>
@if($duplicate)<div class="c"><span class="stamp">DUPLICATA n°{{ $stay->ticket_prints - 1 }}</span></div>@endif
<div class="row"><span>Ticket</span><span>{{ $stay->ticket_number }}</span></div>
@if($res)<div class="row"><span>Réservation</span><span>{{ $res->reference }}</span></div>@endif
<div class="row"><span>Client</span><span>{{ $stay->customer->full_name }}</span></div>
<hr>
<div class="c">CHAMBRE</div>
<div class="c big">{{ $stay->room->number }}</div>
<div class="c small">{{ $stay->room->type->name }}</div>
<hr>
<div class="row"><span>Entrée</span><span>{{ $stay->check_in_at->format('d/m/Y H:i') }}</span></div>
<div class="row"><span>Sortie prévue</span><span>{{ $stay->expected_check_out_at->format('d/m/Y H:i') }}</span></div>
<div class="row"><span>Nuitées</span><span>{{ $stay->nights_booked }}</span></div>
<div class="row"><span>Prix / nuit</span><span>{{ $m::fmt($stay->rate) }}</span></div>
<hr>
<div class="row xl"><span>TOTAL</span><span>{{ $m::fmt($folio['billed']) }}</span></div>
<div class="row"><span>Déjà payé</span><span>{{ $m::fmt($folio['paid'] - $folio['refunded']) }}</span></div>
<div class="row xl"><span>SOLDE</span><span>{{ $m::fmt(max(0, $folio['balance'])) }}</span></div>
<hr>
<div class="c small">Code de séjour</div>
<div class="c code">{{ $stay->code }}</div>
<hr>
<div class="c small">{{ $gh::get('welcome_message') }}</div>
<div class="c small" style="margin-top:6px">Édité le {{ now()->format('d/m/Y H:i') }}</div>
@endsection
