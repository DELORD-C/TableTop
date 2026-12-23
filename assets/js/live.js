// Live sync by polling: /api/version changes on every write in the game (GameVersionListener).
// On change, regions marked [data-live="name"] are replaced by the fresh server render of the current page,
// and a "game:changed" event lets other scripts refresh what they own (forms, gold...).
// A region is left alone while the user is typing in it or a change is pending in it ([data-pending]).
// If the page structure changed (a region appears or disappears, e.g. a fight starts), the whole page is reloaded.
const INTERVAL = 2000;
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
        if (editing || region.querySelector('[data-pending], details[open], dialog[open], .sortable-chosen')) {
            stale = true; // ponytail: refetches the page every tick while it stays open, fine for a few players
            continue;
        }
        region.replaceWith(next);
        next.dispatchEvent(new CustomEvent('live:replaced', { bubbles: true, detail: { previous: region } }));
    }
}

setInterval(poll, INTERVAL);
// After an action of ours: refresh right away instead of waiting for the next tick.
document.addEventListener('live:refresh', () => { writes++; poll(); });
document.addEventListener('visibilitychange', poll);
// A page navigation must not compare against the version seen on the previous page.
document.addEventListener('turbo:load', () => { version = null; poll(); });
