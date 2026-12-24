import Sortable from 'sortablejs';

import { run } from './actions';

// Fight page (templates/{mj,player}/fight.html.twig): keyboard, drag & drop and turn alerts.
// Buttons and forms go through assets/js/actions.js.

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

// A fight is running (MJ or player page): keep the screen on. The browser drops the lock when the tab is hidden,
// so it is taken again when the page comes back; leaving the fight page releases it.
let wakeLock = null;

async function keepAwake() {
    if (!document.querySelector('[data-live="fight-header"]')) {
        wakeLock?.release();
        wakeLock = null;
        return;
    }
    if ((wakeLock && !wakeLock.released) || document.hidden || !navigator.wakeLock) return;
    try {
        wakeLock = await navigator.wakeLock.request('screen');
    } catch (e) {
        // refused (battery saver, no user gesture yet on some browsers): the screen just sleeps as before
    }
}

// My own PV dropped from someone else's action (MJ, enemy hit): a long buzz. My own −/+ already changed the
// previous region, so they don't buzz.
const myHp = (root) => parseInt(root.querySelector('.stat-controls.hp span')?.textContent, 10);

// Blocks marked [data-fold] keep what the player folded or unfolded, across live refreshes and visits.
// live.js re-renders them even while open.
function folds() {
    try { return JSON.parse(localStorage.getItem('folds')) ?? {}; } catch (e) { return {}; }
}

function restoreFolds() {
    const saved = folds();
    for (const block of document.querySelectorAll('details[data-fold]')) {
        block.open = saved[block.dataset.fold] ?? block.open;
    }
}

// On click rather than "toggle", which also fires for the server's own open attribute.
document.addEventListener('click', (e) => {
    const block = e.target.closest('summary')?.parentElement;
    if (!block?.dataset.fold) return;
    try {
        localStorage.setItem('folds', JSON.stringify({ ...folds(), [block.dataset.fold]: !block.open }));
    } catch (err) { /* private mode: not remembered */ }
});

document.addEventListener('turbo:load', () => {
    restoreFolds();
    initSortable();
    checkTurn(false);
    keepAwake();
});

document.addEventListener('visibilitychange', keepAwake);

document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live === 'fight-abilities') restoreFolds();
    if (e.target.dataset.live === 'fight-order') initSortable();
    if (e.target.dataset.live === 'fight-turn') checkTurn(true);
    if (e.target.dataset.live === 'fight-me' && myHp(e.target) < myHp(e.detail.previous)) navigator.vibrate?.(400);
});
