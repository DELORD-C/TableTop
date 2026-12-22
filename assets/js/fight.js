import { post } from './api';
import Sortable from 'sortablejs';

// Fight page (templates/{mj,player}/fight.html.twig). Server-rendered: every action is a POST,
// then live.js re-renders the [data-live] regions.
//   <button data-action="/api/..." data-params='{"k":1}' data-confirm="...">
//   <form data-action-form action="/api/...">   (the clicked submit button's name/value is sent too)
//   <input data-action-change="/api/..." name="value">

const refresh = () => document.dispatchEvent(new Event('live:refresh'));

async function run(url, data = {}) {
    const response = await post(url, data);
    if (!response.ok) {
        toast("L'action a échoué (" + response.status + ')', true);
        return;
    }
    const result = await response.json().catch(() => null);
    if (typeof result === 'string') {
        toast(result); // attack roll
    }
    refresh();
}

function toast(text, error = false) {
    const el = Object.assign(document.createElement('div'), { className: 'fight-toast' + (error ? ' error' : ''), textContent: text, role: 'status' });
    document.body.append(el);
    setTimeout(() => el.remove(), 6000);
}

document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-action]');
    if (!button || button.disabled) return;
    e.preventDefault();
    if (button.dataset.confirm && !confirm(button.dataset.confirm)) return;
    button.disabled = true;
    run(button.dataset.action, JSON.parse(button.dataset.params || '{}')).finally(() => { button.disabled = false; });
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-action-form]');
    if (!form) return;
    e.preventDefault();
    document.activeElement?.blur(); // live.js leaves regions alone while an input has focus
    run(form.getAttribute('action'), new FormData(form, e.submitter));
    form.closest('details')?.removeAttribute('open');
});

document.addEventListener('change', (e) => {
    const input = e.target.closest('[data-action-change]');
    if (!input) return;
    input.blur();
    run(input.dataset.actionChange, { [input.name]: input.value });
});

// Space = next turn for the MJ, unless typing.
window.addEventListener('keydown', (e) => {
    if (e.key !== ' ' || e.target.closest('input, textarea, select, button, [contenteditable]')) return;
    const next = document.querySelector('.next-turn');
    if (next) {
        e.preventDefault();
        next.click();
    }
});

// Drag & drop of the MJ turn order, saved on drop.
function initSortable() {
    const list = document.querySelector('.combatants[data-encounter]');
    if (!list) return;
    Sortable.create(list, {
        handle: '.handle',
        animation: 100,
        onEnd: () => run('/api/encounter/' + list.dataset.encounter + '/order', {
            ids: [...list.children].map(li => li.dataset.id).join(','),
        }),
    });
}

// Player side: buzz when the turn comes to me.
let myTurn = false;

function checkTurn(alert) {
    const mine = !!document.querySelector('[data-my-turn]');
    if (mine && !myTurn && alert) {
        navigator.vibrate?.([200, 100, 200]);
        beep();
    }
    myTurn = mine;
}

function beep() {
    try {
        const ctx = new AudioContext();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
        osc.connect(gain).connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.6);
    } catch (e) {
        // audio blocked until the first user interaction: vibration and banner still work
    }
}

document.addEventListener('turbo:load', () => {
    initSortable();
    checkTurn(false);
});

document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live === 'fight-order') initSortable();
    if (e.target.dataset.live === 'fight-turn') checkTurn(true);
});
