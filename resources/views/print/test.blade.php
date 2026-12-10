@extends('layouts.thermal')
@section('title', 'Test d\'impression')
@section('content')
@php $gh = \App\Models\Setting::class; @endphp
<div class="c big">{{ mb_strtoupper($gh::get('guesthouse_name')) }}</div>
<div class="c b">TEST D'IMPRESSION 80 mm</div>
<hr>
<div>Largeur utile : 72 mm</div>
<div class="row"><span>Aligné à gauche</span><span>à droite</span></div>
<div class="row"><span>Désignation produit</span><span>12 500 FCFA</span></div>
<div class="row xl"><span>TOTAL</span><span>1 234 567 FCFA</span></div>
<hr>
<div class="c">Accents : é è à ç ô ù — œ</div>
<div class="c small">0123456789 ABCDEFGHIJKLMNOPQRSTUVWXYZ</div>
<div class="c code">TEST-0000</div>
<div class="c small">Si le texte est coupé à droite ou si une marge excessive apparaît, vérifiez : papier 80 mm, marges « aucune », échelle 100 %.</div>
<div class="c small">{{ now()->format('d/m/Y H:i:s') }}</div>
@endsection
