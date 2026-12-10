@extends('layouts.admin')
@section('title', 'Boissons du réfrigérateur')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.minibar.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Ajouter une boisson</h3></div>
            <div class="card-body">
                <label class="form-label" for="minibar-name">Nom</label>
                <input id="minibar-name" name="name" class="form-control mb-3" maxlength="120" required>
                <label class="form-label" for="minibar-price">Prix (FCFA)</label>
                <input id="minibar-price" name="price" type="number" min="0" class="form-control" required>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Créer la boisson</button></div>
        </form>
        <div class="small text-secondary mt-2">Les stocks sont gérés séparément pour chaque chambre. Les prix des boissons du réfrigérateur sont indépendants de ceux du bar.</div>
    </div>

    <div class="col-lg-8">
        @forelse($products as $product)
            <section class="card mb-3">
                <div class="card-body">
                    <form id="minibar-product-{{ $product->id }}" method="POST" action="{{ route('admin.minibar.update', $product) }}" class="row g-2 align-items-end">
                        @csrf @method('PUT')
                        <div class="col-md-5">
                            <label class="form-label" for="minibar-name-{{ $product->id }}">Boisson</label>
                            <input id="minibar-name-{{ $product->id }}" name="name" class="form-control" value="{{ $product->name }}" maxlength="120" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="minibar-price-{{ $product->id }}">Prix (FCFA)</label>
                            <input id="minibar-price-{{ $product->id }}" name="price" type="number" min="0" class="form-control" value="{{ (int) $product->price }}" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($product->is_active)>
                                <span class="form-check-label">Active</span>
                            </label>
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Enregistrer</button></div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                        <details class="flex-fill">
                            <summary class="fw-semibold">Stocks par chambre</summary>
                            <div class="row g-2 mt-2">
                                @foreach($rooms as $room)
                                    @php $stock = $product->roomStocks->firstWhere('room_id', $room->id); @endphp
                                    <form method="POST" action="{{ route('admin.minibar.stock', [$product, $room]) }}" class="col-sm-6 col-xl-4">
                                        @csrf @method('PUT')
                                        <label class="form-label small" for="stock-{{ $product->id }}-{{ $room->id }}">Chambre {{ $room->number }}</label>
                                        <div class="input-group input-group-sm">
                                            <input id="stock-{{ $product->id }}-{{ $room->id }}" name="quantity" type="number" min="0" max="9999" value="{{ $stock?->quantity ?? 0 }}" class="form-control" required>
                                            <button class="btn btn-outline-primary">Enregistrer</button>
                                        </div>
                                    </form>
                                @endforeach
                            </div>
                        </details>
                        <form method="POST" action="{{ route('admin.minibar.destroy', $product) }}" data-confirm="Supprimer {{ $product->name }} ? Les stocks de chambre seront supprimés, mais les consommations déjà enregistrées resteront sur les comptes." data-danger>
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash me-1"></i>Supprimer</button>
                        </form>
                    </div>
                </div>
            </section>
        @empty
            <div class="card"><div class="card-body text-center text-secondary">Aucune boisson configurée pour les réfrigérateurs.</div></div>
        @endforelse
    </div>
</div>
@endsection
