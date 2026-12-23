import { batch, post } from './api';

let timeout;

document.addEventListener('turbo:load', initAjax);

// Autosave forms are never submitted (Enter in a field would post them and land on the JSON answer)
document.addEventListener('submit', (e) => e.target.matches('.api-form') && e.preventDefault());

// Autosave of .api-form forms. Delegated: live refresh may replace the inputs.
for (const type of ['input', 'change']) {
    document.addEventListener(type, function (e) {
        const input = e.target.closest('.api-form input, .api-form select, .api-form textarea');
        if (!input || input.closest('[data-action-form]')) return;
        input.form.edits = (input.form.edits || 0) + 1;
        input.form.dataset.pending = ''; // until saved: neither live.js nor game:changed may put the old values back
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            if (input.value.length > 0) {
                sendForm(input.form);
            } else {
                delete input.form.dataset.pending;
            }
        }, 300);
    });
}

function initAjax() {
    let pnjSearch = document.getElementById("pnj-search");
    if (pnjSearch) {
        pnjSearch.addEventListener("input", filterPnjs);
    }
}

// Something changed in the game (assets/js/live.js): refresh forms and gold, except the field being edited.
document.addEventListener('game:changed', function () {
    for (let form of document.querySelectorAll('form.api-form[update]')) {
        fetch('/api/' + form.getAttribute('update'))
            .then(response => response.ok ? response.json() : null)
            .then(data => data && !form.hasAttribute('data-pending') && updateFormInputs(form, data))
            .then(syncSheet);
    }

    filterPnjs();
});

// Resource +/- buttons (PV/PC/PM). Delegated so cards replaced by live refresh keep working.
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.stat-controls > button');
    if (!btn) return;

    const container = btn.parentElement,
        max = parseInt(container.getAttribute('max')),
        span = container.querySelector('span'),
        actual = parseInt(span.textContent),
        value = Math.max(0, Math.min(max, actual + (btn.textContent.trim() === '+' ? 1 : -1)));
    const show = (v) => {
        span.textContent = v;
        container.querySelector('p').style.setProperty('--pct', max > 0 ? Math.min(100, v * 100 / max) : 0);
    };

    if (value === actual) return;
    show(value);
    batch(container, value - actual,
        delta => post('/api/stat/' + container.getAttribute('type').toLowerCase() + '/' + container.getAttribute('id') + '/' + container.getAttribute('stat') + '/' + delta)
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .catch(error => { fail(); throw error; }),
        show);
});


function sendForm (form) {
    const edits = form.edits;
    post(form.action, new FormData(form))
        .finally(() => form.edits === edits && delete form.dataset.pending)
        .then(function (response) {
            if (response.status !== 200) {
                console.log(response);
                fail();
            }
            else {
                validate();
                document.dispatchEvent(new Event('live:refresh'));
            }
        });
}

function validate () {
    document.getElementById('validate').style.opacity = "1";
    document.getElementById('validate').style.fontSize = "40px";
    setTimeout(function() {
        document.getElementById('validate').style.opacity = "0";
        setTimeout(function() {
            document.getElementById('validate').style.transition = "none";
            document.getElementById('validate').style.fontSize = "20px";
            document.getElementById('validate').style.transition = "0.3s";

        }, 400)
    }, 2000)
}

function fail () {
    document.getElementById('fail').style.opacity = "1";
    document.getElementById('fail').style.fontSize = "40px";
    setTimeout(function() {
        document.getElementById('fail').style.opacity = "0";
        setTimeout(function() {
            document.getElementById('fail').style.transition = "none";
            document.getElementById('fail').style.fontSize = "20px";
            document.getElementById('fail').style.transition = "0.3s";

        }, 400)
    }, 2000)
}

function updateFormInputs(form, data) {
    let elements = form.querySelectorAll("input:not([type='hidden']), select, textarea");
    for (let element of elements) {
        // [data-no-sync]: shows a value the server doesn't hold yet (pending change request)
        if (element !== document.activeElement && !element.hasAttribute('data-no-sync') && element.id) {
            let ids = element.getAttribute('id').split('_');
            let attribute = ids[ids.length - 1]
            if (attribute in data) {
                element.value = data[attribute] ?? '';
            }
        }
    }
}

function filterPnjs () {
    const pnjSearch = document.getElementById("pnj-search");
    if (!pnjSearch) return;
    for (let pnj of document.getElementsByClassName("pnj-card")) {
        if (pnj.querySelector('h6').textContent.toLowerCase().includes(pnjSearch.value.toLowerCase()) || pnjSearch.value === '') {
            pnj.classList.remove('hidden');
        }
        else {
            pnj.classList.add('hidden');
        }
    }
}

// −/+ next to a number input (character sheet): change it and let the autosave send it.
document.addEventListener('click', function (e) {
    const button = e.target.closest('button.step[data-step]');
    if (!button) return;
    const [input, max] = button.closest('[data-resource]')?.querySelectorAll('input') ?? [button.parentElement.querySelector('input')];
    const value = (parseInt(input.value, 10) || 0) + parseInt(button.dataset.step, 10);
    input.value = Math.max(0, max ? Math.min(parseInt(max.value, 10) || 0, value) : value);
    input.dispatchEvent(new Event('input', { bubbles: true }));
});

// Character sheet: bars, scores (MJ side, applied at once) and damage follow their inputs (typed, −/+ or polling).
function syncSheet () {
    const number = input => parseInt(input.value, 10) || 0;
    for (let card of document.querySelectorAll('[data-resource]')) {
        const [current, max] = [...card.querySelectorAll('input')].map(number);
        card.querySelector('.hp-bar > div').style.width = (max > 0 ? Math.min(100, current * 100 / max) : 0) + '%';
    }
    for (let input of document.querySelectorAll('.sheet-stats [data-live^="pending-"] .stat-mod input')) {
        input.classList.toggle('is-bonus', number(input) > 0);
        input.classList.toggle('is-malus', number(input) < 0);
    }
    for (let tile of document.querySelectorAll('.sheet-stats [data-base]')) {
        const target = parseInt(tile.dataset.base, 10) + number(tile.querySelector('.stat-mod input'));
        tile.querySelector('.stat-score').textContent = target;
        tile.style.setProperty('--pct', Math.max(0, Math.min(100, target)));
    }
    const damage = document.querySelector('.sheet-stats .is-damage');
    if (damage) {
        const [dice, fixed] = [...damage.querySelectorAll('input')].map(number);
        const button = damage.querySelector('[data-dice]');
        button.dataset.dice = (dice || 1) + 'd6+' + fixed;
        button.querySelector('.stat-score').innerHTML = (dice || 1) + 'd6<small>+' + fixed + '</small>';
    }
}
document.addEventListener('input', e => e.target.closest('[data-resource], .sheet-stats') && syncSheet());
document.addEventListener('turbo:load', syncSheet);
document.addEventListener('live:replaced', syncSheet);
