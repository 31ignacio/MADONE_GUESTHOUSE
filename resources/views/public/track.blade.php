@extends('layouts.public')
@section('title', 'Suivre ma réservation')
@section('content')
<div class="container py-5" style="max-width:520px">
    <h1 class="mb-3">Suivre ma réservation</h1>
    
    <form method="POST" action="{{ route('public.track.check') }}" class="panel">
        @csrf
        <div class="mb-3"><label class="form-label">Référence</label><input name="reference" class="form-control" placeholder="GH-250101-ABCD" value="{{ old('reference') }}" required></div>
        <div class="mb-3"><label class="form-label">Code d'accès</label><input name="code" class="form-control" maxlength="20" autocomplete="off" required></div>
        <button class="btn btn-gh w-100">Consulter</button>
    </form>
</div>
@endsection