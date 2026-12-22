// Live sync by polling: /api/version changes on every write in the game (GameVersionListener).
// On change, regions marked [data-live="name"] are replaced by the fresh server render of the current page,
// and a "game:changed" event lets other scripts refresh what they own (forms, gold...).
// A region is left alone while the user is typing in it or a change is pending in it ([data-pending]).
const INTERVAL = 2000;
let version = null;
let busy = false;

async function poll() {
    if (busy || document.hidden || !document.querySelector('meta[name="csrf-token"]')) return;
    busy = true;
    try {
        const response = await fetch('/api/version', { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const current = await response.json();
        if (version !== null && current !== version) {
            await refreshRegions();
            document.dispatchEvent(new CustomEvent('game:changed'));
        }
        version = current;
    } catch (e) {
        // offline or server restarting: next tick will retry
    } finally {
        busy = false;
    }
}

async function refreshRegions() {
    const regions = document.querySelectorAll('[data-live]');
    if (!regions.length) return;

    const html = await fetch(location.href, { headers: { 'X-Live-Refresh': '1' } }).then(r => r.ok ? r.text() : null);
    if (!html) return;
    const fresh = new DOMParser().parseFromString(html, 'text/html');

    for (const region of regions) {
        const next = fresh.querySelector(`[data-live="${region.dataset.live}"]`);
        if (!next || region.contains(document.activeElement) || region.querySelector('[data-pending]')) continue;
        if (next.innerHTML !== region.innerHTML) {
            region.replaceWith(next);
            next.dispatchEvent(new CustomEvent('live:replaced', { bubbles: true, detail: { previous: region } }));
        }
    }
}

setInterval(poll, INTERVAL);
document.addEventListener('visibilitychange', poll);
// A page navigation must not compare against the version seen on the previous page.
document.addEventListener('turbo:load', () => { version = null; poll(); });
