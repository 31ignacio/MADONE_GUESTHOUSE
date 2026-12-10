{{-- Variables : $action, $default (montant proposé), $max (facultatif) --}}
<form method="POST" action="{{ $action }}" class="row g-2">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
    <div class="col-6"><label class="form-label small">Montant (FCFA)</label><input type="number" name="amount" min="1" @isset($max) max="{{ $max }}" @endisset value="{{ $default ?? '' }}" class="form-control form-control-sm" required></div>
    <div class="col-6"><label class="form-label small">Moyen</label>
        <select name="method" class="form-select form-select-sm" onchange="this.form.querySelector('[data-tx]').classList.toggle('d-none', this.value==='cash'||this.value==='card')">
            @foreach(\App\Support\Status::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="col-12 d-none" data-tx><label class="form-label small">Référence de transaction</label><input name="transaction_reference" class="form-control form-control-sm" maxlength="80"></div>
    <div class="col-12"><button class="btn btn-primary btn-sm w-100"><i class="ti ti-cash me-1"></i>Encaisser</button></div>
</form>
