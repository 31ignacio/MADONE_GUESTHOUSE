@extends('layouts.thermal')
@section('title', $invoice->number)
@section('content')
@php $gh = \App\Models\Setting::class; $m = \App\Support\Money::class; $s = $invoice->snapshot ?? []; @endphp
<div class="c">
    <img class="logo" src="{{ $gh::logoUrl() }}" alt="Logo de {{ $gh::get('guesthouse_name') }}"><br>
    <div class="big">{{ mb_strtoupper($gh::get('guesthouse_name')) }}</div>
    @if($gh::get('address'))<div class="small">{{ $gh::get('address') }}</div>@endif @if($gh::get('phone'))<div class="small">Tél. {{ $gh::get('phone') }}</div>@endif
</div>
<hr>
<div class="c b">{{ $invoice->type === 'credit_note' ? 'AVOIR' : 'FACTURE' }} {{ $invoice->number }}</div>
@if($copy)<div class="c"><span class="stamp">DUPLICATA</span></div>@endif
@if($invoice->status === 'void')<div class="c"><span class="stamp">ANNULÉE</span></div>@endif
<div class="row"><span>Date</span><span>{{ $invoice->issued_at->format('d/m/Y H:i') }}</span></div>
<div class="row"><span>Client</span><span>{{ $invoice->customer->full_name }}</span></div>
<div class="row"><span>Chambre</span><span>{{ $s['room'] ?? '' }}</span></div>
<div class="row"><span>Du</span><span>{{ $s['check_in'] ?? '' }}</span></div>
<div class="row"><span>Au</span><span>{{ $s['check_out'] ?? '' }}</span></div>
<hr>
@foreach($invoice->items as $it)
<div>{{ $it->description }}</div>
<div class="row"><span>&nbsp;&nbsp;{{ rtrim(rtrim(number_format($it->qty, 2, '.', ''), '0'), '.') }} × {{ number_format($it->unit_price, 0, ',', ' ') }}</span><span>{{ number_format($it->total, 0, ',', ' ') }}</span></div>
@endforeach
<hr>
<div class="row xl"><span>TOTAL</span><span>{{ $m::fmt($invoice->total) }}</span></div>
@if($folio && $invoice->type === 'invoice')
<div class="row"><span>Payé</span><span>{{ $m::fmt($folio['paid'] - $folio['refunded']) }}</span></div>
<div class="row b"><span>SOLDE</span><span>{{ $m::fmt(max(0, $folio['balance'])) }}</span></div>
@endif
<hr><div class="c small">{{ $gh::get('invoice_footer') }}</div>
@endsection
