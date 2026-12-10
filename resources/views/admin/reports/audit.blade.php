@extends('layouts.admin')
@section('title', 'Journal d\'audit')
@section('content')
<form class="row g-2 mb-3" method="GET"><div class="col-md-4"><input name="action" class="form-control" placeholder="Action (ex. payment, stay, invoice)" value="{{ request('action') }}"></div>
    <div class="col-md-3"><select name="user" class="form-select"><option value="">Tous les utilisateurs</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn w-100">Filtrer</button></div></form>
<div class="card"><div class="table-responsive"><table class="table card-table table-vcenter table-sm"><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>Détails</th><th>IP</th></tr></thead><tbody>
@foreach($logs as $l)<tr><td class="text-nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $l->user?->name ?? '—' }}</td><td><code>{{ $l->action }}</code></td><td class="small">{{ $l->subject_type }} {{ $l->subject_id ? '#' . $l->subject_id : '' }}</td><td class="small text-secondary">{{ $l->meta ? json_encode($l->meta, JSON_UNESCAPED_UNICODE) : '' }}</td><td class="small">{{ $l->ip }}</td></tr>@endforeach
</tbody></table></div><div class="card-footer">{{ $logs->links() }}</div></div>
@endsection
