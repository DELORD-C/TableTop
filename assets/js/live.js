import { connected } from './realtime';

// Live sync: /api/version changes on every write in the game (GameVersionListener). Polled every 2 s, or on the
// realtime.js signal with a slow poll as a safety net while its socket is up.
// On change, regions marked [data-live="name"] are replaced by the fresh server render of the current page,
// and a "game:changed" event lets other scripts refresh what they own (forms, gold...).
// A region is left alone while the user is typing in it or a change is pending in it ([data-pending]).
// If the page structure changed (a region appears or disappears, e.g. a fight starts), the whole page is reloaded.
const INTERVAL = 2000;
const SAFETY = 15000; // poll interval while realtime.js is connected (also keeps the MJ's "connected" dots)
// Chat traffic alone (messages, read markers, typing) changes no region: chat.js fetches it.
const CHAT_ONLY = ['Message', 'Chat'];
let lastPoll = 0;
let version = null;
let busy = false;
let again = false;
let level = null; // kept across pages: a level up seen once plays once (assets/js/levelup.js)
let rests = null; // same for the group's rests
let writes = 0; // bumped by our own writes: a render fetched before one of them is outdated
let stale = false; // a region was skipped (being edited): refresh it on the next tick even if nothing else changed

async function poll() {
    if (busy) {
        again = true;
        return;
    }
    if (document.hidden || !document.querySelector('meta[name="csrf-token"]')) return;
    busy = true;
    lastPoll = Date.now();
    try {
        const response = await fetch('/api/version', { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const { version: current, level: now, rests: rested } = await response.json();
        if (level !== null && now > level) document.dispatchEvent(new CustomEvent('game:level', { detail: now }));
        if (rests !== null && rested > rests) document.dispatchEvent(new CustomEvent('game:rest'));
        level = now;
        rests = rested;
        if ((version !== null && current !== version) || stale) {
            await refreshRegions();
            document.dispatchEvent(new CustomEvent('game:changed'));
        }
        version = current;
    } catch (e) {
        // offline or server restarting: next tick will retry
    } finally {
        busy = false;
        if (again) {
            again = false;
            poll();
        }
    }
}

async function refreshRegions() {
    stale = false;
    const regions = document.querySelectorAll('[data-live]');
    if (!regions.length) return;

    const seen = writes;
    const html = await fetch(location.href, { headers: { 'X-Live-Refresh': '1' } }).then(r => r.ok ? r.text() : null);
    if (!html) return;
    if (seen !== writes) {
        stale = true;
        return;
    }
    const fresh = new DOMParser().parseFromString(html, 'text/html');

    const names = (root) => [...root.querySelectorAll('[data-live]')].map(el => el.dataset.live).join();
    if (names(fresh) !== names(document)) {
        Turbo.visit(location.href, { action: 'replace' });
        return;
    }

    for (const region of regions) {
        const next = fresh.querySelector(`[data-live="${region.dataset.live}"]`);
        const editing = document.activeElement?.matches('input, textarea, select') && region.contains(document.activeElement);
        if (!next || next.innerHTML === region.innerHTML) continue;
        if (editing || region.querySelector('[data-pending], details[open]:not([data-fold]), dialog[open], .sortable-chosen')) {
            stale = true; // ponytail: refetches the page every tick while it stays open, fine for a few players
            continue;
        }
        const widths = barWidths(region);
        region.replaceWith(next);
        animateBars(next, widths);
        next.dispatchEvent(new CustomEvent('live:replaced', { bubbles: true, detail: { previous: region } }));
    }
}

// Bars (PV, PC, PM...) keyed by the nearest [data-id] (a combatant) and their rank in it, so a sort doesn't mix them up.
const BARS = '.hp-bar > div, .gauge .bar > div';
function barKeys(root) {
    const seen = {};
    return [...root.querySelectorAll(BARS)].map((bar) => {
        const scope = bar.closest('[data-id]')?.dataset.id ?? '';
        seen[scope] = (seen[scope] ?? 0) + 1;
        return [scope + ':' + seen[scope], bar];
    });
}
const barWidths = (root) => new Map(barKeys(root).map(([key, bar]) => [key, bar.style.width]));

// A re-render swaps the elements: start each bar from its old width so the CSS transition plays, and flash the change.
function animateBars(root, widths) {
    const moved = barKeys(root).filter(([key, bar]) => widths.has(key) && widths.get(key) !== bar.style.width);
    for (const [key, bar] of moved) {
        bar.dataset.to = bar.style.width;
        bar.style.width = widths.get(key);
        bar.classList.add(parseFloat(bar.dataset.to) < parseFloat(widths.get(key)) ? 'bar-down' : 'bar-up');
        bar.addEventListener('animationend', () => bar.classList.remove('bar-down', 'bar-up'), { once: true });
        if (bar.closest('.gauge.hp')) flashHp(bar, parseFloat(bar.dataset.to) < parseFloat(widths.get(key)));
    }
    if (!moved.length) return;
    root.offsetWidth; // reflow: the old widths are drawn before the new ones
    for (const [, bar] of moved) bar.style.width = bar.dataset.to;
}

// PV of a fighter changed: its whole frame blinks red (lost) or green (gained). Also called by the MJ's −/+ (actions.js).
export function flashHp(el, lost) {
    const frame = el.closest('.combatant');
    if (!frame) return;
    frame.classList.remove('hp-lost', 'hp-gained');
    frame.offsetWidth; // restart the animation on repeated clicks
    frame.classList.add(lost ? 'hp-lost' : 'hp-gained');
    frame.addEventListener('animationend', (e) => e.target === frame && frame.classList.remove('hp-lost', 'hp-gained'));
}

setInterval(() => (!connected() || Date.now() - lastPoll > SAFETY) && poll(), INTERVAL);
document.addEventListener('realtime:changed', (e) => {
    if (!e.detail.length || e.detail.some((kind) => !CHAT_ONLY.includes(kind))) poll();
});
// After an action of ours: refresh right away instead of waiting for the next tick.
document.addEventListener('live:refresh', () => { writes++; poll(); });
document.addEventListener('visibilitychange', poll);
// A page navigation must not compare against the version seen on the previous page.
document.addEventListener('turbo:load', () => { version = null; poll(); });
