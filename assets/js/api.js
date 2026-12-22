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
