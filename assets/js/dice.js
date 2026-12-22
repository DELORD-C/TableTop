import DiceBox from '@3d-dice/dice-box-threejs';
import { Offcanvas } from 'bootstrap';
import { post } from './api';

// The server rolls (RollController), the 3D dice replay its values ("2d6@3,5"), every roll lands in the
// table history (templates/includes/_dice.html.twig) and other players get a toast through the live refresh.

let box, boxContainer, hideTimeout, lastSeen = 0;
const mine = new Set();

async function getBox() {
    const container = document.getElementById('dice-box');
    if (box && boxContainer === container) return box;
    boxContainer = container;
    box = new DiceBox('#dice-box', {
        assetPath: '/assets/dice/',
        theme_colorset: 'black',
        theme_material: 'plastic',
        sounds: true,
        sound_dieMaterial: 'plastic',
        shadows: false,
        baseScale: 90,
        gravity_multiplier: 400,
    });
    await box.initialize();
    return box;
}

// <button data-dice="1d20">; data-check / data-check-input="#field" + data-label: d100 test under a value
// <button data-stat="strength">: test of a character stat, the server takes stat + bonus / malus from the sheet
document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-stat]');
    if (!button) return;
    e.preventDefault();
    roll({ formula: '1d100', stat: button.dataset.stat });
});

document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-dice]');
    if (!button) return;
    e.preventDefault();
    const target = button.dataset.checkInput ? document.querySelector(button.dataset.checkInput)?.value : button.dataset.check;
    roll({ formula: button.dataset.dice, label: button.dataset.label ?? '', target: target ?? '' });
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('.roll-form');
    if (!form) return;
    e.preventDefault();
    const data = Object.fromEntries(new FormData(form));
    roll(data).then((ok) => ok && form.reset());
});

async function roll(data) {
    // rolled from the dice panel: close it so the 3D dice get the whole screen
    const panel = document.getElementById('rolls');
    if (panel?.classList.contains('show')) Offcanvas.getOrCreateInstance(panel).hide();
    const response = await post('/api/roll', data);
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
        toast(result.error ?? 'Le jet a échoué', 'failure');
        return false;
    }
    mine.add(result.id);
    document.dispatchEvent(new Event('live:refresh'));
    await show(result);
    return true;
}

async function show(result) {
    clearTimeout(hideTimeout);
    const overlay = document.getElementById('dices');
    const text = document.getElementById('dice-result');
    text.textContent = '';
    text.className = '';
    overlay.classList.add('visible');

    try {
        // The 3D roll is decoration: no notation for dice it can't draw (Roll::getNotation), never wait more than 5 s (no WebGL…)
        if (result.notation) {
            const dice = await getBox();
            await Promise.race([dice.roll(result.notation), new Promise((r) => setTimeout(r, 5000))]);
        }
    } catch (error) {
        console.warn(error);
    }

    // label / big total / outcome against the threshold
    const line = (className, content) => Object.assign(document.createElement('span'), { className, textContent: content });
    text.replaceChildren(
        ...(result.label ? [line('dice-label', result.label)] : []),
        line('dice-total', result.total),
        ...(result.outcome || result.target !== null
            ? [line('dice-outcome', [result.outcome, result.target !== null ? 'seuil ' + result.target : null].filter(Boolean).join(' · '))]
            : []),
    );
    if (result.success !== null) text.className = result.success ? 'success' : 'failure';

    hideTimeout = setTimeout(() => {
        overlay.classList.remove('visible');
        box?.clearDice();
    }, result.outcome ? 4000 : 3000);
}

function toast(text, type = '') {
    const container = document.querySelector('.roll-toasts');
    if (!container) return;
    const el = Object.assign(document.createElement('div'), { className: 'roll-toast ' + type, textContent: text, role: 'status' });
    container.append(el);
    setTimeout(() => el.remove(), 6000);
}

// Rolls of the other players appear as toasts when the history refreshes
function newest() {
    return parseInt(document.querySelector('[data-live="rolls"] [data-roll]')?.dataset.roll ?? '0', 10);
}

document.addEventListener('turbo:load', () => { lastSeen = Math.max(lastSeen, newest()); });

document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live !== 'rolls') return;
    for (const item of [...e.target.querySelectorAll('[data-roll]')].reverse()) {
        const id = parseInt(item.dataset.roll, 10);
        if (id > lastSeen && !mine.has(id) && item.dataset.mine !== '1') {
            toast(item.dataset.text, item.querySelector('.roll-total').classList.contains('success') ? 'success'
                : (item.querySelector('.roll-total').classList.contains('failure') ? 'failure' : ''));
        }
    }
    lastSeen = Math.max(lastSeen, newest());
});
