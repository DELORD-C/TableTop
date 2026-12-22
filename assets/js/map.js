import { run } from './actions';

// Map page (templates/map.html.twig): zoom / pan of .map-stage with a CSS transform, drag of [data-move]
// pins and tokens (saved on drop, in % of the image), click = its <dialog>, "Épingle" mode = next click adds a pin.
// Pointer events: the same code for mouse, pen and touch (pinch = two pointers).

let view = { scale: 1, x: 0, y: 0 };
let viewport, stage, pinMode = false;
const pointers = new Map();
let gesture = null;

document.addEventListener('turbo:load', () => {
    viewport = document.querySelector('.map-viewport');
    if (!viewport) return;
    stage = viewport.querySelector('.map-stage');
    view = JSON.parse(sessionStorage.getItem('map-view-' + viewport.dataset.map) ?? 'null') ?? { scale: 1, x: 0, y: 0 };
    const image = stage.querySelector('img');
    image.complete ? apply() : image.addEventListener('load', apply, { once: true }); // the clamp needs its height

    viewport.addEventListener('wheel', (e) => {
        e.preventDefault();
        zoomAt(e.clientX, e.clientY, e.deltaY < 0 ? 1.15 : 1 / 1.15);
    }, { passive: false });
    viewport.addEventListener('pointerdown', down);
    viewport.addEventListener('pointermove', move);
    viewport.addEventListener('pointerup', up);
    viewport.addEventListener('pointercancel', up);
});

function apply() {
    // keep the image inside the frame: bounded pan, whatever the zoom
    const w = viewport.clientWidth * view.scale, h = stage.offsetHeight * view.scale;
    const vw = viewport.clientWidth, vh = viewport.clientHeight;
    view.x = Math.min(Math.max(0, vw - w), Math.max(Math.min(0, vw - w), view.x));
    view.y = Math.min(Math.max(0, vh - h), Math.max(Math.min(0, vh - h), view.y));
    stage.style.transform = `translate(${view.x}px, ${view.y}px) scale(${view.scale})`;
    stage.style.setProperty('--zoom', view.scale);
    sessionStorage.setItem('map-view-' + viewport.dataset.map, JSON.stringify(view));
}

function zoomAt(clientX, clientY, factor) {
    const rect = viewport.getBoundingClientRect();
    const scale = Math.min(8, Math.max(0.5, view.scale * factor));
    const px = clientX - rect.left, py = clientY - rect.top;
    view.x = px - (px - view.x) * (scale / view.scale);
    view.y = py - (py - view.y) * (scale / view.scale);
    view.scale = scale;
    apply();
}

/** Client point -> % of the image */
function toPercent(clientX, clientY) {
    const rect = stage.getBoundingClientRect(); // already transformed
    return {
        x: Math.max(0, Math.min(100, (clientX - rect.left) / rect.width * 100)),
        y: Math.max(0, Math.min(100, (clientY - rect.top) / rect.height * 100)),
    };
}

function down(e) {
    if (e.target.closest('dialog')) return;
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    viewport.setPointerCapture(e.pointerId);

    if (pointers.size === 2) {
        const [a, b] = [...pointers.values()];
        gesture = { type: 'pinch', distance: Math.hypot(a.x - b.x, a.y - b.y) };
        return;
    }
    const item = e.target.closest('[data-move], [data-dialog]');
    gesture = { type: item?.dataset.move ? 'drag' : 'pan', item, startX: e.clientX, startY: e.clientY, moved: false, view: { ...view } };
    if (gesture.type === 'drag') {
        item.closest('[data-live]').dataset.pending = ''; // no live refresh while dragging
    }
}

function move(e) {
    if (!pointers.has(e.pointerId) || !gesture) return;
    const previous = pointers.get(e.pointerId);
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

    if (gesture.type === 'pinch' && pointers.size === 2) {
        const [a, b] = [...pointers.values()];
        const distance = Math.hypot(a.x - b.x, a.y - b.y);
        zoomAt((a.x + b.x) / 2, (a.y + b.y) / 2, distance / gesture.distance);
        gesture.distance = distance;
        return;
    }

    if (Math.hypot(e.clientX - gesture.startX, e.clientY - gesture.startY) > 4) gesture.moved = true;
    if (!gesture.moved) return;

    if (gesture.type === 'drag') {
        const p = toPercent(e.clientX, e.clientY);
        gesture.item.style.left = p.x + '%';
        gesture.item.style.top = p.y + '%';
    } else if (gesture.type === 'pan') {
        view.x += e.clientX - previous.x;
        view.y += e.clientY - previous.y;
        apply();
    }
}

function up(e) {
    if (!pointers.has(e.pointerId)) return;
    pointers.delete(e.pointerId);
    const g = gesture;
    if (pointers.size > 0) return;
    gesture = null;
    if (!g || g.type === 'pinch') return;

    const layer = viewport.querySelector('[data-live]');
    if (g.type === 'drag' && g.moved) {
        const p = toPercent(e.clientX, e.clientY);
        run(g.item.dataset.move, { x: p.x.toFixed(2), y: p.y.toFixed(2) }).finally(() => delete layer.dataset.pending);
        return;
    }
    delete layer.dataset.pending;
    if (g.moved) return;

    // a click
    if (g.item?.dataset.dialog) {
        document.getElementById(g.item.dataset.dialog)?.showModal();
    } else if (pinMode && document.elementFromPoint(e.clientX, e.clientY)?.closest('.map-stage')) { // e.target is the viewport (pointer capture)
        const p = toPercent(e.clientX, e.clientY);
        run('/api/map/' + viewport.dataset.map + '/pin', { x: p.x.toFixed(2), y: p.y.toFixed(2) });
        setPinMode(false);
    }
}

function setPinMode(on) {
    pinMode = on;
    viewport?.classList.toggle('pin-mode', on);
    const button = document.querySelector('.pin-mode');
    button?.setAttribute('aria-pressed', on);
    button?.classList.toggle('active', on);
}

document.addEventListener('click', (e) => {
    if (e.target.closest('.pin-mode')) {
        setPinMode(!pinMode);
    }
    if (e.target.closest('dialog [data-close]')) {
        e.target.closest('dialog').close();
    }
    const zoom = e.target.closest('[data-zoom]');
    if (zoom && viewport) {
        const rect = viewport.getBoundingClientRect();
        if (zoom.dataset.zoom === '0') {
            view = { scale: 1, x: 0, y: 0 };
            apply();
        } else {
            zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, zoom.dataset.zoom === '1' ? 1.4 : 1 / 1.4);
        }
    }
});

// Tokens are placed in the middle of what is on screen
document.addEventListener('submit', (e) => {
    if (!e.target.closest('.place-token') || !viewport) return;
    const rect = viewport.getBoundingClientRect();
    const p = toPercent(rect.left + rect.width / 2, rect.top + rect.height / 2);
    e.target.querySelector('.view-x').value = p.x.toFixed(2);
    e.target.querySelector('.view-y').value = p.y.toFixed(2);
}, true);
