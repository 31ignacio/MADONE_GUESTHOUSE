@extends('layouts.thermal')
@section('title', 'Bar ' . $order->number)
@section('content')
@php $gh = \App\Models\Setting::class; $m = \App\Support\Money::class; @endphp
<div class="c"><div class="big">{{ mb_strtoupper($gh::get('guesthouse_name')) }}</div><div class="b">BAR</div></div>
<hr>
<div class="row"><span>N°</span><span>{{ $order->number }}</span></div>
<div class="row"><span>Date</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
<div class="row"><span>Servi par</span><span>{{ $order->creator?->name }}</span></div>
@if($order->status === 'cancelled')<div class="c"><span class="stamp">ANNULÉE</span></div>@endif
<hr>
@foreach($order->items as $i)
<div>{{ $i->name }}</div><div class="row"><span>&nbsp;&nbsp;{{ $i->qty }} × {{ number_format($i->unit_price, 0, ',', ' ') }}</span><span>{{ number_format($i->total, 0, ',', ' ') }}</span></div>
@endforeach
<hr>
<div class="row xl"><span>TOTAL</span><span>{{ $m::fmt($order->total) }}</span></div>
@if($order->mode === 'charged_to_stay')
    <div class="c b" style="margin-top:6px">IMPUTÉ SUR CHAMBRE {{ $order->stay?->room?->number }}</div><div class="c small">Non encaissé — à régler avec le séjour</div>
@else
    <div class="c" style="margin-top:6px">Payé : {{ \App\Support\Status::method($order->payment?->method) }}</div>
@endif
<hr><div class="c small">Merci de votre visite</div>
@endsection
