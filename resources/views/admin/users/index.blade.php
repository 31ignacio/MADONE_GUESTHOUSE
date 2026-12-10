@extends('layouts.admin')
@section('title', 'Utilisateurs')
@section('actions')<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#u-new"><i class="ti ti-plus me-1"></i>Nouvel utilisateur</button>@endsection
@section('content')
@php
    $list = $users instanceof \Illuminate\Pagination\AbstractPaginator ? $users->getCollection() : collect($users);
    $initialsOf = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    $nbActive = $list->where('is_active', true)->count();
@endphp

<style>
.us-chips { display: flex; gap: .4rem; min-width: 0; overflow-x: auto; scrollbar-width: none; }
.us-chips::-webkit-scrollbar { display: none; }
.us-chips .btn { flex-shrink: 0; }
.us-name { font-weight: 600; line-height: 1.2; }
.us-sub  { font-size: .85rem; color: var(--tblr-secondary, #667382); line-height: 1.3; overflow-wrap: anywhere; }

@media (max-width: 767.98px) {
    .us-table thead { display: none; }
    .us-table, .us-table tbody, .us-table tr, .us-table td { display: block; width: 100%; }
    .us-table tbody tr { padding: .85rem 1rem; border-bottom: 1px solid var(--tblr-border-color, #e6e7e9); }
    .us-table tbody tr:last-child { border-bottom: 0; }
    .us-table.card-table tr td:first-child, .us-table.card-table tr td:last-child { padding-left: 0; padding-right: 0; }
    .us-table td {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem;
        padding: .3rem 0; border: 0; text-align: right;
    }
    .us-table td::before { content: attr(data-label); flex-shrink: 0; text-align: left; font-size: .8rem; color: var(--tblr-secondary, #667382); }
    .us-table td.us-main { justify-content: flex-start; text-align: left; padding-bottom: .6rem; }
    .us-table td.us-main::before, .us-table td.us-actions::before { display: none; }
    .us-table td.us-actions { padding-top: .65rem; }
    .us-table td.us-actions .btn { width: 100%; }
}
</style>

<div class="card">
    {{-- ═══════ Recherche et filtre par rôle ═══════ --}}
    <div class="card-body border-bottom py-3">
        <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
            <div class="input-icon flex-grow-1" style="max-width: 340px; min-width: 220px">
                <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                <input type="search" id="usSearch" class="form-control" placeholder="Rechercher un nom, un e-mail…" autocomplete="off">
            </div>
            <div class="us-chips" id="usRoles">
                <button type="button" class="btn btn-sm rounded-pill btn-primary" data-role="">Tous</button>
                @foreach($roles as $r)
                    <button type="button" class="btn btn-sm rounded-pill btn-outline-secondary" data-role="{{ $r->id }}">{{ $r->label }}</button>
                @endforeach
            </div>
            <div class="ms-auto text-secondary" id="usCount">
                {{ $list->count() }} utilisateur{{ $list->count() > 1 ? 's' : '' }}, {{ $nbActive }} actif{{ $nbActive > 1 ? 's' : '' }}
            </div>
        </div>
    </div>

    {{-- ═══════ Liste ═══════ --}}
    <div class="table-responsive">
        <table class="table table-vcenter card-table us-table">
            <thead>
                <tr><th>Utilisateur</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th></th></tr>
            </thead>
            <tbody id="usBody">
            @foreach($list as $u)
                <tr data-role="{{ $u->role_id }}" data-search="{{ mb_strtolower($u->name . ' ' . $u->email . ' ' . ($u->phone ?? '') . ' ' . ($u->role?->label ?? '')) }}">
                    <td class="us-main" data-label="Utilisateur">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="avatar avatar-sm {{ $u->is_active ? 'bg-azure-lt text-azure' : 'bg-secondary-lt' }}">{{ $initialsOf($u->name) }}</span>
                            <div class="min-w-0">
                                <div class="us-name">
                                    {{ $u->name }}
                                    @if(auth()->id() === $u->id)<span class="badge bg-blue-lt ms-1">Vous</span>@endif
                                </div>
                                <div class="us-sub">{{ $u->email }}</div>
                                @if($u->phone)<div class="us-sub">{{ $u->phone }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td data-label="Rôle">
                        @if($u->role)<span class="badge bg-azure-lt">{{ $u->role->label }}</span>@else<span class="text-secondary">Aucun rôle</span>@endif
                    </td>
                    <td data-label="Statut">
                        @if($u->is_active)
                            <span class="badge bg-green-lt"><span class="status-dot bg-green me-1"></span>Actif</span>
                        @else
                            <span class="badge bg-secondary-lt"><span class="status-dot bg-secondary me-1"></span>Désactivé</span>
                        @endif
                    </td>
                    <td data-label="Dernière connexion">
                        @if($u->last_login_at)
                            <div>
                                <div>{{ $u->last_login_at->format('d/m/Y H:i') }}</div>
                                <div class="us-sub">{{ $u->last_login_at->diffForHumans() }}</div>
                            </div>
                        @else
                            <span class="text-secondary">Jamais connecté</span>
                        @endif
                    </td>
                    <td class="text-end us-actions" data-label="Actions">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#u-{{ $u->id }}"><i class="ti ti-pencil me-1"></i>Modifier</button>
                    </td>
                </tr>
            @endforeach
            <tr id="usEmpty" @if($list->count()) hidden @endif>
                <td colspan="5" class="text-center text-secondary py-5">Aucun utilisateur ne correspond à cette recherche.</td>
            </tr>
            </tbody>
        </table>
    </div>

    @if(is_object($users) && method_exists($users, 'hasPages') && $users->hasPages())
        <div class="card-footer">{{ $users->links() }}</div>
    @endif
</div>

{{-- ═══════ Modales : création + une par utilisateur ═══════ --}}
@foreach($list->concat([new \App\Models\User(['is_active' => true])]) as $u)
@php
    $modalId = 'u-' . ($u->exists ? $u->id : 'new');
    $mine    = old('_modal') === $modalId;                 // formulaire renvoyé avec erreurs
    $val     = fn ($k) => $mine ? old($k, $u->$k) : $u->$k;
    $isOn    = $mine ? (bool) old('is_active') : (bool) $u->is_active;
@endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" action="{{ $u->exists ? route('admin.users.update', $u) : route('admin.users.store') }}" autocomplete="off">
            @csrf @if($u->exists) @method('PUT') @endif
            <input type="hidden" name="_modal" value="{{ $modalId }}">

            <div class="modal-header">
                <div class="min-w-0">
                    <h5 class="modal-title">{{ $u->exists ? 'Modifier ' . $u->name : 'Nouvel utilisateur' }}</h5>
                    @if($u->exists)<div class="text-secondary small">{{ $u->email }}</div>@endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body">
                @if($mine && $errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="fw-bold mb-2">Identité</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label required" for="{{ $modalId }}-name">Nom</label>
                        <input id="{{ $modalId }}-name" name="name" class="form-control" value="{{ $val('name') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $modalId }}-phone">Téléphone</label>
                        <input id="{{ $modalId }}-phone" type="tel" inputmode="tel" name="phone" class="form-control" value="{{ $val('phone') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="{{ $modalId }}-email">E-mail</label>
                        <input id="{{ $modalId }}-email" type="email" name="email" class="form-control" value="{{ $val('email') }}" required>
                    </div>
                </div>

                <div class="fw-bold mb-2">Accès</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $modalId }}-role">Rôle</label>
                        <select id="{{ $modalId }}-role" name="role_id" class="form-select">
                            @foreach($roles as $r)<option value="{{ $r->id }}" @selected($val('role_id') == $r->id)>{{ $r->label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label {{ $u->exists ? '' : 'required' }}" for="{{ $modalId }}-password">Mot de passe</label>
                        <div class="input-group">
                            <input id="{{ $modalId }}-password" type="password" name="password" class="form-control" minlength="8" {{ $u->exists ? '' : 'required' }} autocomplete="new-password">
                            <button type="button" class="btn btn-icon" data-toggle-pass aria-label="Afficher ou masquer le mot de passe"><i class="ti ti-eye"></i></button>
                        </div>
                        <div class="form-hint">{{ $u->exists ? 'Laissez vide pour conserver le mot de passe actuel.' : '8 caractères minimum.' }}</div>
                    </div>
                    @if($u->exists)
                        <div class="col-12">
                            <label class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isOn)>
                                <span class="form-check-label">Compte actif</span>
                            </label>
                            <div class="form-hint">Un compte désactivé ne peut plus se connecter.</div>
                        </div>
                    @else
                        <input type="hidden" name="is_active" value="1">
                    @endif
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endforeach

@if($errors->any() && old('_modal'))
<script>
    // Rouvre la fenêtre qui contenait l'erreur de validation
    window.addEventListener('load', function () {
        var el = document.getElementById(@json(old('_modal')));
        if (el && window.bootstrap) bootstrap.Modal.getOrCreateInstance(el).show();
    });
</script>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var rows  = Array.prototype.slice.call(document.querySelectorAll('#usBody tr[data-search]'));
        var input = document.getElementById('usSearch');
        var count = document.getElementById('usCount');
        var empty = document.getElementById('usEmpty');
        var chips = document.querySelectorAll('#usRoles [data-role]');
        var role  = '';

        function apply() {
            var q = input.value.trim().toLowerCase(), n = 0;
            rows.forEach(function (r) {
                var ok = (!q || r.dataset.search.indexOf(q) !== -1) && (!role || r.dataset.role === role);
                r.hidden = !ok;
                if (ok) n++;
            });
            empty.hidden = n !== 0;
            count.textContent = n + ' utilisateur' + (n > 1 ? 's' : '');
        }

        input.addEventListener('input', apply);
        chips.forEach(function (c) {
            c.addEventListener('click', function () {
                role = c.dataset.role;
                chips.forEach(function (x) {
                    var on = x === c;
                    x.classList.toggle('btn-primary', on);
                    x.classList.toggle('btn-outline-secondary', !on);
                });
                apply();
            });
        });

        // Afficher / masquer le mot de passe
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-toggle-pass]');
            if (!b) return;
            var f = b.closest('.input-group').querySelector('input');
            var show = f.type === 'password';
            f.type = show ? 'text' : 'password';
            b.querySelector('i').className = show ? 'ti ti-eye-off' : 'ti ti-eye';
        });
    });
</script>
@endsection