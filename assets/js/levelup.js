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

// Seen by every open page through the polling (live.js): animation, and the default sound on the MJ's PC
document.addEventListener('game:level', (e) => {
    document.querySelector('.sound-btn[data-code="levelup"]')?.click();
    document.querySelector('.level-up-burst')?.remove();
    const burst = Object.assign(document.createElement('div'), { className: 'level-up-burst', role: 'status' });
    burst.innerHTML = '<div class="rays"></div><div class="text"><small>Le groupe passe</small><strong>Niveau ' + e.detail + '</strong></div>'
        + Array.from({ length: 24 }, (_, i) => `<i style="--a:${i * 15}deg;--d:${(i % 4) * 60}ms"></i>`).join('');
    burst.addEventListener('click', () => burst.remove());
    document.body.append(burst);
    setTimeout(() => burst.remove(), 4500);
});
