import { batch, post } from './api';
import { flashHp } from './live';

// Declarative actions for server-rendered pages: every action is a POST, then live.js re-renders the [data-live] regions.
//   <button data-action="/api/..." data-params='{"k":1}' data-confirm="...">
//   <form data-action-form action="/api/...">   (the clicked submit button's name/value is sent too, its data-confirm asked first)
//   <input data-action-change="/api/..." name="value" data-params='{"k":1}'>
//   <textarea data-action-input="/api/..." name="text">: autosaved 600 ms after typing stops
//   <button data-action="/api/.../delete" data-undo="X supprimé">: hidden at once, sent after 5 s unless cancelled

const refresh = () => document.dispatchEvent(new Event('live:refresh'));

export async function run(url, data = {}) {
    const response = await post(url, data);
    if (!response.ok) {
        toast("L'action a échoué (" + response.status + ')', true);
        return;
    }
    const result = await response.json().catch(() => null);
    if (typeof result === 'string') {
        toast(result); // roll result
    }
    refresh();
}

// Toasts stack in one fixed column instead of piling on top of each other
function toasts() {
    let stack = document.querySelector('.fight-toasts');
    if (!stack) {
        stack = Object.assign(document.createElement('div'), { className: 'fight-toasts' });
        document.body.append(stack);
    }
    return stack;
}

function toast(text, error = false) {
    const el = Object.assign(document.createElement('div'), { className: 'fight-toast' + (error ? ' error' : ''), textContent: text, role: 'status' });
    toasts().append(el);
    setTimeout(() => el.remove(), 6000);
}

document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-action]');
    if (!button || button.disabled) return;
    e.preventDefault();
    if (button.dataset.confirm && !confirm(button.dataset.confirm)) return;
    button.closest('dialog')?.close();
    if (button.dataset.undo) {
        undoable(button);
        return;
    }
    button.disabled = true;
    run(button.dataset.action, JSON.parse(button.dataset.params || '{}')).finally(() => { button.disabled = false; });
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-action-form]');
    if (!form) return;
    e.preventDefault();
    if (form.matches('.hp-form') && e.submitter?.name === 'delta') {
        hpStep(form, parseInt(e.submitter.value, 10));
        return;
    }
    if (e.submitter?.dataset.confirm && !confirm(e.submitter.dataset.confirm)) return;
    document.activeElement?.blur(); // live.js leaves regions alone while an input has focus
    run(form.getAttribute('action'), new FormData(form, e.submitter));
    form.closest('details')?.removeAttribute('open');
    form.closest('dialog')?.close();
});

document.addEventListener('change', (e) => {
    const input = e.target.closest('[data-action-change]');
    if (!input) return;
    input.blur();
    run(input.dataset.actionChange, { ...JSON.parse(input.dataset.params || '{}'), [input.name]: input.value });
});

// Combatant −/+ PV: drawn at once, batched (assets/js/api.js) so spamming doesn't race or bounce back.
function hpStep(form, step) {
    const gauge = form.closest('.hp').querySelector('.gauge.hp');
    if (!gauge) return; // PV max 0: gauge hidden, nothing to step
    const strong = gauge.querySelector('strong');
    const [actual, max] = strong.textContent.split('/').map(n => parseInt(n, 10) || 0);
    const value = Math.max(0, Math.min(max, actual + step));
    const show = (v) => {
        strong.textContent = v + '/' + max;
        gauge.querySelector('.bar > div').style.width = (max > 0 ? Math.min(100, v * 100 / max) : 0) + '%';
    };
    if (value === actual) return;
    show(value);
    flashHp(gauge, step < 0);
    batch(form, value - actual, async (delta) => {
        const response = await post(form.getAttribute('action'), { delta });
        if (!response.ok) {
            toast("L'action a échoué (" + response.status + ')', true);
            throw response;
        }
        return response.json();
    }, show);
}

// Deletes with a 5 s "Annuler" instead of a blocking confirm().
// Leaving the page (reload, navigation) sends the pending deletes right away instead of dropping them.
const pending = new Map();

function flush() {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    for (const [timer, { url, params }] of pending) {
        clearTimeout(timer);
        fetch(url, { method: 'POST', body: new URLSearchParams(params), headers: { 'X-CSRF-Token': token }, keepalive: true });
    }
    pending.clear();
}
window.addEventListener('pagehide', flush);
document.addEventListener('turbo:before-visit', flush);

function undoable(button) {
    const row = button.closest('li, .card') ?? button;
    row.hidden = true;
    const el = Object.assign(document.createElement('div'), { className: 'fight-toast', role: 'status', textContent: button.dataset.undo + ' ' });
    const cancel = Object.assign(document.createElement('button'), { className: 'btn btn-sm btn-link', textContent: 'Annuler' });
    el.append(cancel);
    toasts().append(el);
    const params = JSON.parse(button.dataset.params || '{}');
    const timer = setTimeout(() => {
        pending.delete(timer);
        el.remove();
        run(button.dataset.action, params);
    }, 5000);
    pending.set(timer, { url: button.dataset.action, params });
    cancel.addEventListener('click', () => {
        pending.delete(timer);
        clearTimeout(timer);
        row.hidden = false;
        el.remove();
    });
}

// Autosave while typing
let inputTimer;
document.addEventListener('input', (e) => {
    const input = e.target.closest('[data-action-input]');
    if (!input) return;
    const state = document.querySelector('.save-state');
    if (state) state.textContent = '…';
    clearTimeout(inputTimer);
    inputTimer = setTimeout(async () => {
        const response = await post(input.dataset.actionInput, { ...JSON.parse(input.dataset.params || '{}'), [input.name]: input.value });
        if (state) state.textContent = response.ok ? 'Enregistré' : "Échec de l'enregistrement";
    }, 600);
});

// <button data-dialog-open="id"> opens <dialog id>, [data-dialog-close] or a click on its backdrop closes it
document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen)?.showModal();
    if (e.target.closest('[data-dialog-close]') || e.target.matches('dialog[open]')) e.target.closest('dialog')?.close();
});
