@extends('layouts.admin')
@section('title', 'Catégories de chambres')
@section('actions')
    <a href="{{ route('admin.rooms') }}" class="btn"><i class="ti ti-arrow-left me-1"></i>Chambres</a>
@endsection
@section('content')
<div class="row row-cards"><div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table card-table table-vcenter">
    <thead><tr><th>Catégorie</th><th>Description</th><th>Chambres</th><th></th></tr></thead><tbody>
    @foreach($types as $t)
        <tr><td colspan="4" class="p-0"><form method="POST" action="{{ route('admin.room-types.update', $t) }}" class="d-flex gap-2 align-items-center p-2">@csrf @method('PUT')
            <input name="name" class="form-control form-control-sm" style="max-width:180px" value="{{ $t->name }}"><input name="description" class="form-control form-control-sm" value="{{ $t->description }}" placeholder="Description">
            <span class="badge bg-secondary-lt">{{ $t->rooms_count }}</span><button class="btn btn-sm btn-primary">OK</button>
            @if(!$t->rooms_count)<button class="btn btn-sm btn-outline-danger" form="del-t-{{ $t->id }}"><i class="ti ti-trash"></i></button>@endif</form>
            <form id="del-t-{{ $t->id }}" method="POST" action="{{ route('admin.room-types.destroy', $t) }}" data-confirm="Supprimer la catégorie « {{ $t->name }} » ?" data-danger>@csrf @method('DELETE')</form></td></tr>
    @endforeach</tbody></table></div></div></div>
    <div class="col-lg-4"><form method="POST" action="{{ route('admin.room-types.store') }}" class="card">@csrf<div class="card-header"><h3 class="card-title">Nouvelle catégorie</h3></div>
        <div class="card-body"><input name="name" class="form-control mb-2" placeholder="Nom (ex. Suite)" required><input name="description" class="form-control" placeholder="Description"></div>
        <div class="card-footer text-end"><button class="btn btn-primary">Créer</button></div></form></div></div>
@endsection
