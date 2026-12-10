@extends('layouts.admin')
@section('title', 'Rôles & permissions')
@section('content')
<p class="text-secondary">Les permissions sont contrôlées côté serveur : un bouton masqué n'est jamais la seule protection. Le rôle Administrateur conserve toujours tous les droits.</p>
<div class="row row-cards">
@foreach($roles as $role)
    <div class="col-lg-6 col-xl-4">
        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="card h-100">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">{{ $role->label }}</h3></div>
            <div class="card-body" style="max-height:480px;overflow:auto">
                @foreach($permissions as $group => $perms)
                    <div class="fw-semibold small text-uppercase text-secondary mt-2 mb-1">{{ $group }}</div>
                    @foreach($perms as $p)
                        <label class="form-check mb-1"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->name }}" @checked($role->permissions->contains('id', $p->id)) @disabled($role->name === 'admin')><span class="form-check-label small">{{ $p->label }}</span></label>
                    @endforeach
                @endforeach
            </div>
            @if($role->name !== 'admin')<div class="card-footer text-end"><button class="btn btn-primary btn-sm">Enregistrer</button></div>@endif
        </form>
    </div>
@endforeach
</div>
@endsection
