@extends('layouts.admin')
@section('title', 'Paramètres')
@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Établissement</h3></div>
            <div class="card-body"><div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nom *</label><input name="guesthouse_name" class="form-control" value="{{ old('guesthouse_name', $s['guesthouse_name']) }}" required></div>
                <div class="col-md-6"><label class="form-label">Logo</label><input type="file" name="logo" class="form-control" accept="image/*"></div>
                <div class="col-md-8"><label class="form-label">Adresse</label><input name="address" class="form-control" value="{{ old('address', $s['address']) }}"></div>
                <div class="col-md-4"><label class="form-label">Téléphone</label><input name="phone" class="form-control" value="{{ old('phone', $s['phone']) }}"></div>
                <div class="col-md-6"><label class="form-label">E-mail</label><input name="email" type="email" class="form-control" value="{{ old('email', $s['email']) }}"></div>
                <div class="col-md-6"><label class="form-label">Numéro WhatsApp (international, sans « + »)</label><input name="whatsapp_number" class="form-control" placeholder="22901XXXXXXXX" value="{{ old('whatsapp_number', $s['whatsapp_number']) }}"></div>
            </div></div>
            <div class="card-header border-top"><h3 class="card-title">Règles de séjour et de paiement</h3></div>
            <div class="card-body"><div class="row g-3">
                <div class="col-6 col-md-3"><label class="form-label">Heure d'arrivée</label><input name="checkin_hour" type="number" min="0" max="23" class="form-control" value="{{ old('checkin_hour', $s['checkin_hour']) }}"></div>
                <div class="col-6 col-md-3"><label class="form-label">Heure de départ</label><input name="checkout_hour" type="number" min="0" max="23" class="form-control" value="{{ old('checkout_hour', $s['checkout_hour']) }}"></div>
                <div class="col-6 col-md-3"><label class="form-label">Tolérance départ (min)</label><input name="late_checkout_grace_minutes" type="number" min="0" class="form-control" value="{{ old('late_checkout_grace_minutes', $s['late_checkout_grace_minutes']) }}"></div>
                <div class="col-6 col-md-3"><label class="form-label">Validité résa. non payée (min)</label><input name="pending_expiry_minutes" type="number" min="10" class="form-control" value="{{ old('pending_expiry_minutes', $s['pending_expiry_minutes']) }}"></div>
                <div class="col-md-4"><label class="form-label">Acompte – 1 nuit (%)</label><input name="deposit_single_pct" type="number" step="0.01" class="form-control" value="{{ old('deposit_single_pct', $s['deposit_single_pct']) }}"></div>
                <div class="col-md-4"><label class="form-label">Acompte – plusieurs nuits (%)</label><input name="deposit_multi_pct" type="number" step="0.01" class="form-control" value="{{ old('deposit_multi_pct', $s['deposit_multi_pct']) }}"></div>
                <div class="col-md-4"><label class="form-label">Pénalité départ anticipé (%)</label><input name="early_departure_penalty_pct" type="number" step="0.01" class="form-control" value="{{ old('early_departure_penalty_pct', $s['early_departure_penalty_pct']) }}"><div class="form-hint">Appliquée à la valeur des nuits restantes.</div></div>
                <div class="col-12"><label class="form-label">Message d'accueil (ticket)</label><textarea name="welcome_message" rows="3" class="form-control">{{ old('welcome_message', $s['welcome_message']) }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Instructions de paiement (site)</label><textarea name="booking_instructions" rows="2" class="form-control">{{ old('booking_instructions', $s['booking_instructions']) }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Pied de facture</label><textarea name="invoice_footer" rows="2" class="form-control">{{ old('invoice_footer', $s['invoice_footer']) }}</textarea></div>
            </div></div>
            <div class="card-footer text-end"><button class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Moyens de paiement Mobile Money</h3></div>
            <div class="list-group list-group-flush">
                @foreach($accounts as $a)
                    <form method="POST" action="{{ route('admin.accounts.update', $a) }}" class="list-group-item">
                        @csrf @method('PUT')
                        <div class="d-flex justify-content-between mb-2"><strong>{{ \App\Support\Status::method($a->network) }}</strong>
                            <label class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($a->is_active)></label></div>
                        <input name="number" class="form-control form-control-sm mb-1" value="{{ $a->number }}" placeholder="Numéro de dépôt">
                        <input name="beneficiary" class="form-control form-control-sm mb-2" value="{{ $a->beneficiary }}" placeholder="Nom du bénéficiaire">
                        <button class="btn btn-sm btn-primary">Enregistrer</button>
                        <button class="btn btn-sm btn-outline-danger" form="del-acc-{{ $a->id }}">Supprimer</button>
                    </form>
                    <form id="del-acc-{{ $a->id }}" method="POST" action="{{ route('admin.accounts.destroy', $a) }}" data-confirm="Supprimer ce moyen de paiement ?" data-danger>@csrf @method('DELETE')</form>
                @endforeach
                <form method="POST" action="{{ route('admin.accounts.store') }}" class="list-group-item bg-light">
                    @csrf
                    <select name="network" class="form-select form-select-sm mb-1"><option value="mtn">MTN Mobile Money</option><option value="moov">Moov Money</option><option value="celtiis">Celtiis Cash</option></select>
                    <input name="number" class="form-control form-control-sm mb-1" placeholder="Numéro" required>
                    <input name="beneficiary" class="form-control form-control-sm mb-2" placeholder="Bénéficiaire" required>
                    <button class="btn btn-sm btn-outline-primary">Ajouter</button>
                </form>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Prestations (suppléments)</h3></div>
            <div class="list-group list-group-flush">
                @foreach($services as $sv)
                    <form method="POST" action="{{ route('admin.services.update', $sv) }}" class="list-group-item d-flex gap-1 align-items-center">
                        @csrf @method('PUT')
                        <input name="name" class="form-control form-control-sm" value="{{ $sv->name }}"><input name="price" type="number" class="form-control form-control-sm" style="max-width:90px" value="{{ (int) $sv->price }}">
                        <input type="checkbox" class="form-check-input m-0" name="is_active" value="1" @checked($sv->is_active) title="Active"><button class="btn btn-sm btn-primary"><i class="ti ti-check"></i></button>
                    </form>
                @endforeach
                <form method="POST" action="{{ route('admin.services.store') }}" class="list-group-item bg-light d-flex gap-1">
                    @csrf<input name="name" class="form-control form-control-sm" placeholder="Nouvelle prestation" required><input name="price" type="number" min="0" class="form-control form-control-sm" style="max-width:90px" placeholder="Prix" required><button class="btn btn-sm btn-outline-primary"><i class="ti ti-plus"></i></button>
                </form>
            </div>
        </div>
        <a href="{{ route('admin.printer.test') }}" target="_blank" class="btn btn-outline-secondary w-100"><i class="ti ti-printer me-1"></i>Test d'impression thermique 80 mm</a>
    </div>
</div>
@endsection
