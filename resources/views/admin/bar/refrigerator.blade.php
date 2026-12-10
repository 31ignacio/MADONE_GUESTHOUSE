@extends('layouts.admin')
@section('title', 'Boissons du réfrigérateur')
@section('actions')@include('admin.bar._navigation')@endsection
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Ajouter une boisson vérifiée à une chambre</h3></div>
        <div class="list-group list-group-flush">
            @forelse($activeStays as $stay)
                @php $stocks = $stay->room->minibarStocks->filter(fn ($stock) => $stock->quantity > 0 && $stock->product?->is_active); @endphp
                <div class="list-group-item">
                    <div class="fw-semibold">{{ $stay->customer->full_name }} · Chambre {{ $stay->room->number }}</div>
                    @if($stocks->isNotEmpty())
                        <div class="small text-secondary mb-2">Après vérification, ajoutez la consommation au compte et à la facture du séjour.</div>
                        <form method="POST" action="{{ route('admin.stays.minibar.store', $stay) }}" class="row g-2 align-items-end">@csrf
                            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <div class="col-md-6">
                                <label class="form-label small" for="fridge-product-{{ $stay->id }}">Boisson</label>
                                <select id="fridge-product-{{ $stay->id }}" name="product_id" class="form-select form-select-sm" required>
                                    <option value="">Choisir…</option>
                                    @foreach($stocks as $stock)
                                        <option value="{{ $stock->product->id }}">{{ $stock->product->name }} — @money($stock->product->price) (stock : {{ $stock->quantity }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4 col-md-2">
                                <label class="form-label small" for="fridge-quantity-{{ $stay->id }}">Quantité</label>
                                <input id="fridge-quantity-{{ $stay->id }}" name="quantity" type="number" min="1" max="9999" value="1" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-8 col-md-4"><button class="btn btn-sm btn-primary w-100">Ajouter à la facture</button></div>
                        </form>
                    @else
                        <div class="small text-secondary">Aucune boisson disponible dans ce réfrigérateur.</div>
                    @endif
                </div>
            @empty
                <div class="list-group-item text-secondary">Aucun séjour en cours.</div>
            @endforelse
        </div>
    </div>
@endsection
