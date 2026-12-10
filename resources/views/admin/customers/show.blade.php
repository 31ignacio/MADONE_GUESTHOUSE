@extends('layouts.admin')
@section('title', $customer->full_name)
@section('content')
<div class="row row-cards">
    <div class="col-lg-4"><form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="card">@csrf @method('PUT')
        <div class="card-header"><h3 class="card-title">Fiche client</h3></div><div class="card-body"><div class="row g-2">
            <div class="col-6"><input name="last_name" class="form-control" value="{{ $customer->last_name }}" required></div><div class="col-6"><input name="first_name" class="form-control" value="{{ $customer->first_name }}" required></div>
            <div class="col-12"><input name="phone" class="form-control" value="{{ $customer->phone }}" required></div><div class="col-12"><input name="email" class="form-control" value="{{ $customer->email }}" placeholder="E-mail"></div>
            <div class="col-6"><input name="id_type" class="form-control" value="{{ $customer->id_type }}" placeholder="Type de pièce"></div><div class="col-6"><input name="id_number" class="form-control" value="{{ $customer->id_number }}" placeholder="N° pièce"></div>
            <div class="col-12"><input name="address" class="form-control" value="{{ $customer->address }}" placeholder="Adresse"></div><div class="col-12"><textarea name="notes" rows="2" class="form-control" placeholder="Notes">{{ $customer->notes }}</textarea></div>
            @if($customer->id_document_path)<div class="col-12"><a href="{{ route('admin.customers.document', $customer) }}" target="_blank"><i class="ti ti-id"></i> Voir la pièce d'identité</a></div>@endif
        </div></div><div class="card-footer text-end"><button class="btn btn-primary btn-sm">Enregistrer</button></div></form>
        <div class="card mt-3"><div class="card-body"><div class="stat-label">Total facturé (séjours)</div><div class="stat-value">@money($spent)</div></div></div></div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">Séjours</h3></div><div class="table-responsive"><table class="table card-table"><tbody>
            @forelse($customer->stays->sortByDesc('id') as $s)<tr><td><a href="{{ route('admin.stays.show', $s) }}">{{ $s->code }}</a></td><td>ch. {{ $s->room->number }}</td><td>{{ $s->start_date->format('d/m/Y') }} → {{ $s->end_date->format('d/m/Y') }}</td><td>@status($s->status)</td></tr>
            @empty<tr><td class="text-secondary">Aucun séjour.</td></tr>@endforelse</tbody></table></div></div>
        <div class="card"><div class="card-header"><h3 class="card-title">Réservations</h3></div><div class="table-responsive"><table class="table card-table"><tbody>
            @forelse($customer->reservations->sortByDesc('id') as $r)<tr><td><a href="{{ route('admin.reservations.show', $r) }}">{{ $r->reference }}</a></td><td>ch. {{ $r->room->number }}</td><td>{{ $r->check_in_date->format('d/m/Y') }} ({{ $r->nights }} n.)</td><td>@status($r->status)</td></tr>
            @empty<tr><td class="text-secondary">Aucune réservation.</td></tr>@endforelse</tbody></table></div></div>
    </div>
</div>
@endsection
