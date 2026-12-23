import { post } from './api';

// MJ's button (dashboard): the whole group gains a level (TableController::levelUp)
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-level-up]');
    if (!btn || !confirm(btn.dataset.confirm)) return;
    btn.disabled = true;
    post('/mj/level-up')
        .then((response) => response.ok && document.dispatchEvent(new Event('live:refresh')))
        .finally(() => { btn.disabled = false; });
});

// MJ's button (dashboard): long rest, every gauge back to max (TableController::rest)
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rest]');
    if (!btn || !confirm(btn.dataset.confirm)) return;
    btn.disabled = true;
    post('/mj/rest')
        .then((response) => response.ok && document.dispatchEvent(new Event('live:refresh')))
        .finally(() => { btn.disabled = false; });
});

// Sheet: the point de destin is spent once confirmed (ApiController::destiny), with its own burst
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-destiny]');
    if (!btn || !confirm(btn.dataset.confirm)) return;
    btn.disabled = true;
    post(btn.dataset.destiny)
        .then((response) => {
            if (!response.ok) return;
            burst('Le destin a tranché', 'Échappé à la mort', 'destiny');
            document.dispatchEvent(new Event('live:refresh'));
        })
        .finally(() => { btn.disabled = false; });
});

function burst(label, title, modifier = '') {
    document.querySelector('.level-up-burst')?.remove();
    const el = Object.assign(document.createElement('div'), { className: ('level-up-burst ' + modifier).trim(), role: 'status' });
    el.innerHTML = `<div class="rays"></div><div class="text"><small>${label}</small><strong>${title}</strong></div>`
        + Array.from({ length: 24 }, (_, i) => `<i style="--a:${i * 15}deg;--d:${(i % 4) * 60}ms"></i>`).join('');
    el.addEventListener('click', () => el.remove());
    document.body.append(el);
    setTimeout(() => el.remove(), 4500);
}

// Seen by every open page through the polling (live.js): animation, and the default sound on the MJ's PC
document.addEventListener('game:level', (e) => {
    document.querySelector('.sound-btn[data-code="levelup"]')?.click();
    burst('Le groupe passe', 'Niveau ' + e.detail);
});
document.addEventListener('game:rest', () => burst('PV, PC et PM au max', 'Repos', 'rest'));
