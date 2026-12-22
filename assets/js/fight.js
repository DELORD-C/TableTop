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

// Inventory: drag an item to another category, saved on drop.
function initInventory() {
    document.querySelectorAll('.inventory .items[data-category]').forEach(list => Sortable.create(list, {
        group: 'inventory',
        handle: '.handle',
        animation: 100,
        onAdd: (e) => run('/api/item/' + e.item.dataset.id + '/update', { category: list.dataset.category }),
    }));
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
    initInventory();
    checkTurn(false);
});

document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live === 'fight-order') initSortable();
    if (e.target.dataset.live === 'bag') initInventory();
    if (e.target.dataset.live === 'fight-turn') checkTurn(true);
});
