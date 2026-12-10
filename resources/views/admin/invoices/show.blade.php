@extends('layouts.admin')
@section('title', ($invoice->type === 'credit_note' ? 'Avoir ' : 'Facture ') . $invoice->number)
@section('actions')
    <a href="{{ route('admin.invoices.a4', $invoice) }}" target="_blank" class="btn btn-primary"><i class="ti ti-file-type-pdf me-1"></i>Facture A4 / PDF</a>
    <a href="{{ route('admin.invoices.thermal', $invoice) }}" target="_blank" class="btn"><i class="ti ti-printer me-1"></i>Ticket 80 mm</a>
@endsection
@section('content')
<div class="row row-cards">
<div class="col-lg-8"><div class="card"><div class="card-body">
    <div class="d-flex justify-content-between mb-3"><div><div class="stat-label">Client</div><div class="h3 mb-0">{{ $invoice->customer->full_name }}</div><div class="text-secondary small">{{ $invoice->snapshot['room'] ?? '' }} · séjour {{ $invoice->snapshot['stay_code'] ?? '' }}</div></div>
        <div class="text-end">{!! $invoice->status === 'void' ? '<span class="badge bg-red-lt">Annulée</span>' : '<span class="badge bg-green-lt">Émise</span>' !!}<div class="small text-secondary mt-1">{{ $invoice->issued_at->format('d/m/Y H:i') }}</div></div></div>
    <table class="table"><thead><tr><th>Désignation</th><th class="text-end">Qté</th><th class="text-end">P.U.</th><th class="text-end">Total</th></tr></thead><tbody>
        @foreach($invoice->items as $it)<tr><td>{{ $it->description }}</td><td class="text-end">{{ rtrim(rtrim(number_format($it->qty, 2, '.', ''), '0'), '.') }}</td><td class="text-end">@money($it->unit_price)</td><td class="text-end">@money($it->total)</td></tr>@endforeach
        <tr class="fw-bold fs-4"><td colspan="3">Total</td><td class="text-end">@money($invoice->total)</td></tr></tbody></table>
    @if($invoice->void_reason)<div class="alert alert-secondary">Motif : {{ $invoice->void_reason }} @if($invoice->parent)· corrige {{ $invoice->parent->number }}@endif</div>@endif
</div></div></div>
<div class="col-lg-4">
    @if($folio && $invoice->type === 'invoice')<div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between"><span>Total facturé</span><span>@money($folio['billed'])</span></div>
        <div class="d-flex justify-content-between"><span>Payé</span><span class="text-success">@money($folio['paid'] - $folio['refunded'])</span></div>
        <div class="d-flex justify-content-between fw-bold {{ $folio['balance'] > 0 ? 'text-danger' : '' }}"><span>Solde</span><span>@money($folio['balance'])</span></div>
        @if($invoice->stay)<a href="{{ route('admin.stays.show', $invoice->stay) }}" class="btn btn-sm w-100 mt-2">Ouvrir le séjour</a>@endif</div></div>@endif
    @can('invoices.manage')@if($invoice->type === 'invoice' && $invoice->status === 'issued')
        <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" data-confirm="Annuler cette facture ? Un avoir sera émis ; la facture d'origine reste conservée." data-title="Annulation par avoir" data-reason data-danger>@csrf<button class="btn btn-outline-danger w-100">Annuler (émettre un avoir)</button></form>
        <div class="small text-secondary mt-2">Une facture émise n'est jamais modifiée : toute correction passe par un avoir tracé.</div>
    @endif @endcan
</div></div>
@endsection
