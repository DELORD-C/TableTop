import { run } from './actions';

// Map page (templates/map.html.twig): zoom / pan of .map-stage with a CSS transform, click on a pin or token = its <dialog>,
// "Épingle" mode = next click adds a pin (in % of the image). Nothing is dragged: a misplaced pin is deleted and added again.
// Pointer events: the same code for mouse, pen and touch (pinch = two pointers).

let view = { scale: 1, x: 0, y: 0 };
let viewport, stage, pinMode = false;
let shownMap = null; // map of the previous page: the same one again (Turbo reload after an action) keeps the view, otherwise centered
const pointers = new Map();
let gesture = null;

document.addEventListener('turbo:load', () => {
    viewport = document.querySelector('.map-viewport');
    const arriving = viewport?.dataset.map !== shownMap;
    shownMap = viewport?.dataset.map ?? null;
    if (!viewport) return;
    stage = viewport.querySelector('.map-stage');
    const image = stage.querySelector('img');
    const show = arriving ? center : apply;
    image.complete ? show() : image.addEventListener('load', show, { once: true }); // both need its height

    viewport.addEventListener('wheel', (e) => {
        e.preventDefault();
        zoomAt(e.clientX, e.clientY, e.deltaY < 0 ? 1.15 : 1 / 1.15);
    }, { passive: false });
    viewport.addEventListener('pointerdown', down);
    viewport.addEventListener('pointermove', move);
    viewport.addEventListener('pointerup', up);
    viewport.addEventListener('pointercancel', up);
});

/** Smallest zoom: the whole map in the frame, no smaller (the stage is as wide as the frame at scale 1) */
function minScale() {
    return stage.offsetHeight ? Math.min(1, viewport.clientHeight / stage.offsetHeight) : 1; // 0 until the image loads
}

function apply() {
    // bounded zoom; pan bounded to the image, centered on an axis where it is smaller than the frame
    view.scale = Math.min(8, Math.max(minScale(), view.scale));
    const w = viewport.clientWidth * view.scale, h = stage.offsetHeight * view.scale;
    const vw = viewport.clientWidth, vh = viewport.clientHeight;
    view.x = w <= vw ? (vw - w) / 2 : Math.min(0, Math.max(vw - w, view.x));
    view.y = h <= vh ? (vh - h) / 2 : Math.min(0, Math.max(vh - h, view.y));
    stage.style.transform = `translate(${view.x}px, ${view.y}px) scale(${view.scale})`;
    stage.style.setProperty('--zoom', view.scale);
}

/** Smallest zoom, image centered in the frame */
function center() {
    const scale = minScale();
    view = { scale, x: (viewport.clientWidth - viewport.clientWidth * scale) / 2, y: (viewport.clientHeight - stage.offsetHeight * scale) / 2 };
    apply();
}

function zoomAt(clientX, clientY, factor) {
    const rect = viewport.getBoundingClientRect();
    const scale = Math.min(8, Math.max(minScale(), view.scale * factor));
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
    const item = e.target.closest('[data-dialog]');
    gesture = { type: 'pan', item, startX: e.clientX, startY: e.clientY, moved: false };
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

    if (gesture.type === 'pan') {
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
    if (e.target.closest('.map-fullscreen')) {
        toggleFullscreen();
    }
    const zoom = e.target.closest('[data-zoom]');
    if (zoom && viewport) {
        const rect = viewport.getBoundingClientRect();
        if (zoom.dataset.zoom === '0') {
            center();
        } else {
            zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, zoom.dataset.zoom === '1' ? 1.4 : 1 / 1.4);
        }
    }
});


// Real fullscreen where the browser allows it on an element, a fixed overlay otherwise (iPhone Safari): same .is-fullscreen class.
function toggleFullscreen() {
    const page = viewport?.closest('.map-page');
    if (!page) return;
    if (document.fullscreenElement) return document.exitFullscreen();
    if (page.classList.contains('is-fullscreen')) return setFullscreen(page, false);
    setFullscreen(page, true);
    page.requestFullscreen?.().catch(() => {});
}

function setFullscreen(page, on) {
    page.classList.toggle('is-fullscreen', on);
    const icon = page.querySelector('.map-fullscreen i');
    icon?.classList.toggle('bi-fullscreen', !on);
    icon?.classList.toggle('bi-fullscreen-exit', on);
    apply();
}

document.addEventListener('fullscreenchange', () => {
    const page = viewport?.closest('.map-page');
    if (page && !document.fullscreenElement) setFullscreen(page, false);
});

window.addEventListener('resize', () => viewport?.isConnected && apply());
