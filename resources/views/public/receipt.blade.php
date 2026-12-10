@extends('layouts.public')
@section('title', 'Récapitulatif de réservation')
@section('noindex', '1')
@section('content')
@php $m = \App\Support\Money::class; @endphp
<div class="container py-5" style="max-width:640px">
    <div class="panel">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div><div class="small text-uppercase text-secondary">Récapitulatif de réservation</div><h1 class="h3 mb-0">{{ $res->reference }}</h1></div>
            @status($res->status)
        </div>
        <div class="recap-row"><span>Client</span><span>{{ $res->customer->masked_name }}</span></div>
        <div class="recap-row"><span>Chambre</span><span>{{ $res->room->label }} ({{ $res->room->type->name }})</span></div>
        <div class="recap-row"><span>Arrivée</span><span>{{ $res->check_in_date->format('d/m/Y') }}</span></div>
        <div class="recap-row"><span>Départ</span><span>{{ $res->check_out_at->format('d/m/Y \à H\hi') }}</span></div>
        <div class="recap-row"><span>Nuits</span><span>{{ $res->nights }}</span></div>
        <div class="recap-row recap-total"><span>Total séjour</span><span>{{ $m::fmt($res->total_amount) }}</span></div>
        <div class="recap-row"><span>Montant validé</span><span>{{ $m::fmt($paid) }}</span></div>
        <div class="recap-row"><span>Solde restant</span><span>{{ $m::fmt($res->total_amount - $paid) }}</span></div>
        <div class="d-print-none mt-3"><button class="btn btn-outline-gh" onclick="window.print()">Imprimer</button></div>
    </div>
</div>
@endsection
