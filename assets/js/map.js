import { run } from './actions';

// Map page (templates/map.html.twig): zoom / pan of .map-stage with a CSS transform, click on a pin or token = its <dialog>,
// "Épingle" mode = next click adds a pin (in % of the image). Nothing is dragged: a misplaced pin is deleted and added again.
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

/** Smallest zoom: the map still covers the whole frame, width and height (the stage is as wide as the frame at scale 1) */
function minScale() {
    return stage.offsetHeight ? Math.max(1, viewport.clientHeight / stage.offsetHeight) : 1; // 0 until the image loads
}

function apply() {
    // keep the frame covered by the image: bounded zoom and pan
    view.scale = Math.min(8, Math.max(minScale(), view.scale));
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
        if (zoom.dataset.zoom === '0') { // center at the smallest zoom
            const scale = minScale();
            view = { scale, x: (rect.width - rect.width * scale) / 2, y: (rect.height - stage.offsetHeight * scale) / 2 };
            apply();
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
