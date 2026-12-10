import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

/* ───── Toasts ───── */
function container() {
    let c = document.getElementById('toast-zone');
    if (!c) {
        c = document.createElement('div');
        c.id = 'toast-zone';
        c.className = 'toast-container position-fixed top-0 end-0 p-3';
        c.style.zIndex = 2000;
        document.body.appendChild(c);
    }
    return c;
}
window.toast = function (message, type = 'success', delay = 5000) {
    const colors = { success: 'bg-success', error: 'bg-danger', info: 'bg-primary', warning: 'bg-warning' };
    const el = document.createElement('div');
    el.className = `toast align-items-center text-white border-0 ${colors[type] || colors.info}`;
    el.setAttribute('role', 'alert');
    el.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div>`;
    el.querySelector('.toast-body').textContent = message;
    container().appendChild(el);
    const t = new bootstrap.Toast(el, { delay });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    t.show();
};

document.addEventListener('DOMContentLoaded', () => {
    const f = document.getElementById('flash');
    if (f) {
        if (f.dataset.success) toast(f.dataset.success, 'success');
        if (f.dataset.error) toast(f.dataset.error, 'error', 9000);
        if (f.dataset.errors) JSON.parse(f.dataset.errors).forEach((m) => toast(m, 'error', 9000));
    }
});

/* ───── Confirmation par modale ───── */
let confirmModal, confirmForm;
function ensureModal() {
    if (confirmModal) return;
    const wrap = document.createElement('div');
    wrap.innerHTML = `
    <div class="modal fade" id="confirm-modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
        <div class="modal-body py-4 text-center">
          <div class="h3 mb-2" id="confirm-title">Confirmer</div>
          <div class="text-secondary" id="confirm-text"></div>
          <div class="mt-3 d-none" id="confirm-reason-wrap"><textarea class="form-control" id="confirm-reason" rows="2" placeholder="Motif (obligatoire)"></textarea></div>
        </div>
        <div class="modal-footer justify-content-center border-0 pt-0">
          <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-primary" id="confirm-ok">Confirmer</button>
        </div></div></div></div>`;
    document.body.appendChild(wrap.firstElementChild);
    confirmModal = new bootstrap.Modal(document.getElementById('confirm-modal'));
    document.getElementById('confirm-ok').addEventListener('click', () => {
        const needReason = confirmForm?.dataset.reason !== undefined;
        const r = document.getElementById('confirm-reason');
        if (needReason && !r.value.trim()) { r.classList.add('is-invalid'); return; }
        if (needReason) {
            let i = confirmForm.querySelector('input[name="reason"]');
            if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = 'reason'; confirmForm.appendChild(i); }
            i.value = r.value.trim();
        }
        confirmForm.dataset.confirmed = '1';
        confirmModal.hide();
        confirmForm.requestSubmit();
    });
}
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
        e.preventDefault();
        ensureModal();
        confirmForm = form;
        document.getElementById('confirm-text').textContent = form.dataset.confirm;
        document.getElementById('confirm-title').textContent = form.dataset.title || 'Confirmer';
        const needReason = form.dataset.reason !== undefined;
        document.getElementById('confirm-reason-wrap').classList.toggle('d-none', !needReason);
        const r = document.getElementById('confirm-reason'); r.value = ''; r.classList.remove('is-invalid');
        const ok = document.getElementById('confirm-ok');
        ok.className = 'btn ' + (form.dataset.danger !== undefined ? 'btn-danger' : 'btn-primary');
        confirmModal.show();
        return;
    }
    // Anti double-clic : bouton en chargement, soumission unique.
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    form.querySelectorAll('[type=submit]').forEach((b) => b.classList.add('btn-loading', 'disabled'));
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((f) => {
        delete f.dataset.submitting; delete f.dataset.confirmed;
        f.querySelectorAll('[type=submit]').forEach((b) => b.classList.remove('btn-loading', 'disabled'));
    });
});

/* ───── Utilitaires ───── */
window.fcfa = (n) => new Intl.NumberFormat('fr-FR').format(Math.round(n)).replace(/\u202f|\u00a0/g, ' ') + ' FCFA';
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-print]');
    if (b) window.print();
});
