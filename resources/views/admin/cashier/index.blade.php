@extends('layouts.admin')
@section('title', 'Caisse')
@section('actions')<form method="GET" class="d-flex gap-1"><input type="date" name="date" value="{{ $day->toDateString() }}" class="form-control form-control-sm" onchange="this.form.submit()"></form>@endsection
@section('content')
<div class="row row-cards mb-3">
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="stat-label">Entrées</div><div class="stat-value text-success">@money($in)</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="stat-label">Sorties (remb.)</div><div class="stat-value text-danger">@money($out)</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="stat-label">Net du jour</div><div class="stat-value">@money($in - $out)</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="stat-label">Par moyen</div>@forelse($byMethod as $m => $v)<div class="small d-flex justify-content-between"><span>@pm($m)</span><strong>@money($v)</strong></div>@empty<div class="small text-secondary">—</div>@endforelse</div></div></div>
</div>
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">Journal du {{ $day->format('d/m/Y') }}</h3></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Heure</th><th>Libellé</th><th>Moyen</th><th class="text-end">Montant</th><th>Par</th></tr></thead><tbody>
            @forelse($tx as $t)<tr><td>{{ $t->created_at->format('H:i') }}</td><td>{{ $t->label }}</td><td>@pm($t->method)</td><td class="text-end {{ $t->direction === 'in' ? 'text-success' : 'text-danger' }}">{{ $t->direction === 'in' ? '+' : '−' }} @money($t->amount)</td><td class="small">{{ $t->user?->name }}</td></tr>
            @empty<tr><td colspan="5" class="text-center text-secondary py-3">Aucune opération.</td></tr>@endforelse</tbody></table></div></div>

        <div class="card"><div class="card-header"><h3 class="card-title">Créances clients — @money($recv['total'])</h3></div><div class="table-responsive"><table class="table card-table"><tbody>
            @forelse($recv['rows'] as $r)<tr><td><a href="{{ route('admin.stays.show', $r->id) }}">{{ $r->code }}</a></td><td>{{ $r->customer }}</td><td class="small text-secondary">{{ \Carbon\Carbon::parse($r->actual_check_out_at)->format('d/m/Y') }}</td><td class="text-end text-danger">@money($r->balance)</td></tr>
            @empty<tr><td class="text-secondary text-center py-3">Aucune créance.</td></tr>@endforelse</tbody></table></div></div>

    </div>
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">Session de caisse</h3></div><div class="card-body">
            @if($open)
                <div class="mb-2">Ouverte par <strong>{{ $open->opener->name }}</strong> le {{ $open->opened_at->format('d/m H:i') }}<br><span class="text-secondary small">Fonds de caisse : @money($open->opening_float)</span></div>
                <form method="POST" action="{{ route('admin.cashier.close', $open) }}" class="row g-2" data-confirm="Clôturer la caisse ? Le comptage des espèces sera comparé au montant attendu." data-title="Clôture de caisse">@csrf
                    <div class="col-12"><label class="form-label small">Espèces comptées (FCFA)</label><input type="number" min="0" name="counted_cash" class="form-control" required></div>
                    <div class="col-12"><input name="notes" class="form-control" placeholder="Remarque"></div>
                    <div class="col-12"><button class="btn btn-outline-danger w-100">Clôturer</button></div></form>
            @else
                <form method="POST" action="{{ route('admin.cashier.open') }}" class="row g-2">@csrf
                    <div class="col-12"><label class="form-label small">Fonds de caisse (FCFA)</label><input type="number" min="0" name="opening_float" value="0" class="form-control" required></div>
                    <div class="col-12"><button class="btn btn-primary w-100">Ouvrir la caisse</button></div></form>
            @endif
        </div></div>
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">Paiements à vérifier ({{ $toVerify->count() }})</h3></div><div class="list-group list-group-flush">
            @forelse($toVerify as $p)<a class="list-group-item list-group-item-action" href="{{ route('admin.reservations.show', $p->reservation_id) }}"><div class="d-flex justify-content-between"><span>{{ $p->reservation?->reference }}</span><strong>@money($p->amount)</strong></div><div class="small text-secondary">@pm($p->method) · {{ $p->transaction_reference }}</div></a>
            @empty<div class="list-group-item text-secondary">Rien en attente.</div>@endforelse</div></div>
        @if($registers->isNotEmpty())<div class="card"><div class="card-header"><h3 class="card-title">Dernières clôtures</h3></div><div class="list-group list-group-flush">
            @foreach($registers as $r)@php $gap = (int) $r->counted_cash - (int) $r->expected_cash; @endphp<div class="list-group-item small"><div>{{ $r->closed_at->format('d/m H:i') }} · {{ $r->opener->name }}</div><div>Attendu @money($r->expected_cash) · compté @money($r->counted_cash) <span class="{{ $gap ? 'text-danger fw-bold' : 'text-success' }}">({{ $gap > 0 ? '+' : '' }}{{ $gap }})</span></div></div>@endforeach</div></div>@endif
    </div>
</div>
@endsection
