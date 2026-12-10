<form method="GET" action="{{ route('public.rooms') }}" class="search-box">
    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small text-uppercase text-secondary">Arrivée</label>
            <input type="date" name="arrivee" class="form-control" min="{{ today()->toDateString() }}" value="{{ $q['arrivee'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small text-uppercase text-secondary">Départ</label>
            <input type="date" name="depart" class="form-control" min="{{ today()->addDay()->toDateString() }}" value="{{ $q['depart'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small text-uppercase text-secondary">Personnes</label>
            <select name="personnes" class="form-select">
                @foreach(range(1, 6) as $n)<option value="{{ $n }}" @selected(($q['personnes'] ?? 2) == $n)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <button type="submit" class="btn btn-gh availability-button" aria-label="Voir les disponibilités" data-tooltip="Voir les disponibilités">
                <svg class="availability-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.8"></circle>
                    <path d="m16 16 4.5 4.5"></path>
                </svg>
                <span class="availability-label">Voir les disponibilités</span>
            </button>
        </div>
    </div>
    <div class="small text-secondary mt-2">Le départ a lieu avant {{ \App\Models\Setting::get('checkout_hour') }}h00.</div>
</form>
<script>
    (function () {
        const a = document.querySelector('.search-box [name=arrivee]'), d = document.querySelector('.search-box [name=depart]');
        a.addEventListener('change', () => {
            if (!a.value) return;
            const n = new Date(a.value); n.setDate(n.getDate() + 1);
            const min = n.toISOString().slice(0, 10); d.min = min;
            if (!d.value || d.value < min) d.value = min;
        });
    })();
</script>
