// Every mutating API call is a POST carrying the CSRF token rendered in base.html.twig.
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function post(url, data = {}) {
    const body = data instanceof FormData ? data : new URLSearchParams(data);
    return fetch(url, { method: 'POST', body, headers: { 'X-CSRF-Token': csrfToken() } });
}

// <a href="..." data-post data-confirm="..."> : submit as a POST form with the CSRF token.
document.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-post]');
    if (!link) return;
    e.preventDefault();
    if (link.dataset.confirm && !confirm(link.dataset.confirm)) return;
    const form = document.createElement('form');
    form.method = 'post';
    form.action = link.href;
    const input = Object.assign(document.createElement('input'), { type: 'hidden', name: '_token', value: csrfToken() });
    form.append(input);
    document.body.append(form);
    form.requestSubmit(); // through Turbo: no full reload, the music keeps playing
});

// Spammed −/+ buttons: clicks add up and go as one request, never two at once for the same el,
// so the server always applies them in order. [data-pending] keeps live.js from re-rendering el meanwhile.
// send(delta) resolves to the server value, show(value) draws it (skipped while more clicks are queued).
const batches = new WeakMap(); // not on el itself: a form's named fields (name="delta") shadow expandos

export function batch(el, step, send, show) {
    const b = batches.get(el) ?? { delta: 0 };
    batches.set(el, b);
    b.delta += step;
    el.dataset.pending = '';
    clearTimeout(b.timer);
    b.timer = setTimeout(async function flush() {
        if (b.sending) {
            b.timer = setTimeout(flush, 100);
            return;
        }
        const delta = b.delta;
        b.delta = 0;
        b.sending = true;
        try {
            const value = await send(delta);
            if (!b.delta) show(value);
        } catch (e) {
            // reported by send, the live refresh below redraws the server value
        } finally {
            b.sending = false;
            if (!b.delta) {
                delete el.dataset.pending;
                document.dispatchEvent(new Event('live:refresh')); // also puts the server value back after a failure
            }
        }
    }, 300);
}
