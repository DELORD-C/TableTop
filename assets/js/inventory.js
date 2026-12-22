import Sortable from 'sortablejs';

import { run } from './actions';

// Inventory page (templates/inventory.html.twig): search, collapsible categories, quick add, item sheets,
// gold typed as "+10" / "-5", drag & drop of an item to another category or onto a bag tab to give it.
// Buttons and forms go through assets/js/actions.js, regions are re-rendered by assets/js/live.js.

const store = {
    get: (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch (e) { return fallback; } },
    set: (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* private mode: not remembered */ } },
};

const fold = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

// Search: hides the items that don't match, and the categories left empty
function filter() {
    const input = document.querySelector('[data-inventory-search]');
    if (!input) return;
    const query = fold(input.value.trim());
    const page = input.closest('.inventory');
    page.classList.toggle('is-searching', !!query);
    let found = false;
    page.querySelectorAll('.category').forEach(category => {
        let any = false;
        category.querySelectorAll('.item').forEach(item => {
            const hit = !query || fold(item.dataset.search).includes(query);
            item.classList.toggle('is-filtered', !hit);
            any ||= hit;
        });
        category.classList.toggle('is-filtered', !!query && !any);
        found ||= any;
    });
    page.querySelector('.inv-noresult').hidden = !query || found;
}

// Collapsed categories are remembered per browser
function applyCollapsed() {
    const collapsed = store.get('inventory-collapsed', []);
    document.querySelectorAll('.inventory .category').forEach(category => {
        const closed = collapsed.includes(category.dataset.categoryId);
        category.classList.toggle('is-collapsed', closed);
        category.querySelector('[data-collapse]').setAttribute('aria-expanded', String(!closed));
    });
}

// Quick add: the chosen category is remembered and sets the form's action
function applyQuickCategory(id = store.get('inventory-category', null)) {
    const select = document.querySelector('[data-quick-category]');
    if (!select) return;
    if (id && select.querySelector(`option[value="${id}"]`)) select.value = id;
    select.form.action = '/api/category/' + select.value + '/item';
}

// Drag & drop: to another category (saved on drop), or released over a bag tab to give the whole stack
let point = { x: 0, y: 0 };
const track = (e) => {
    const p = e.touches?.[0] ?? e;
    point = { x: p.clientX, y: p.clientY };
    document.querySelectorAll('.bag-tabs .is-drop').forEach(tab => tab.classList.remove('is-drop'));
    dropTab()?.classList.add('is-drop');
};
const dropTab = () => document.elementFromPoint(point.x, point.y)?.closest('.bag-tabs a[data-owner]:not(.active)');

function initSortable() {
    document.querySelectorAll('.inventory .items[data-category]').forEach(list => Sortable.create(list, {
        group: 'inventory',
        handle: '.handle',
        animation: 120,
        onStart: () => {
            document.body.classList.add('inventory-dragging');
            ['dragover', 'pointermove', 'touchmove'].forEach(type => document.addEventListener(type, track, { passive: true }));
        },
        onAdd: (e) => run('/api/item/' + e.item.dataset.id + '/update', { category: list.dataset.category }),
        onEnd: (e) => {
            ['dragover', 'pointermove', 'touchmove'].forEach(type => document.removeEventListener(type, track));
            document.body.classList.remove('inventory-dragging');
            const tab = dropTab();
            tab?.classList.remove('is-drop');
            if (tab && !e.item.classList.contains('is-pending')) {
                run('/api/item/' + e.item.dataset.id + '/give', { owner: tab.dataset.owner });
            }
        },
    }));
}

function init() {
    if (!document.querySelector('.inventory')) return;
    initSortable();
    applyCollapsed();
    applyQuickCategory();
    filter();
}

document.addEventListener('turbo:load', init);
document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live === 'bag') {
        initSortable();
        applyCollapsed();
        filter();
    }
    if (e.target.dataset.live === 'quick-add') applyQuickCategory();
});

document.addEventListener('input', (e) => {
    if (e.target.matches('[data-inventory-search]')) filter();
});

document.addEventListener('click', (e) => {
    const sheet = e.target.closest('[data-sheet]');
    if (sheet) {
        document.getElementById(sheet.dataset.sheet)?.showModal();
        return;
    }
    if (e.target.matches('dialog.item-sheet')) { // click on the backdrop
        e.target.close();
        return;
    }
    const collapse = e.target.closest('[data-collapse]');
    if (collapse) {
        const id = collapse.closest('.category').dataset.categoryId;
        const collapsed = store.get('inventory-collapsed', []).filter(c => c !== id);
        if (!collapse.closest('.category').classList.contains('is-collapsed')) collapsed.push(id);
        store.set('inventory-collapsed', collapsed);
        applyCollapsed();
        return;
    }
    const add = e.target.closest('[data-quick-add]');
    if (add) {
        store.set('inventory-category', add.dataset.quickAdd);
        applyQuickCategory(add.dataset.quickAdd);
        const name = document.querySelector('.quick-add [name=name]');
        name.scrollIntoView({ block: 'center', behavior: 'smooth' });
        name.focus({ preventScroll: true });
    }
});

document.addEventListener('change', (e) => {
    if (e.target.matches('[data-quick-category]')) {
        store.set('inventory-category', e.target.value);
        applyQuickCategory(e.target.value);
    }
});

// Gold: "+10" / "-5" adds to or takes from the current amount; anything else that isn't a number is undone.
// Capture phase: runs before actions.js sends the value.
document.addEventListener('change', (e) => {
    const input = e.target.closest('[data-relative]');
    if (!input) return;
    const current = parseInt(input.dataset.relative, 10) || 0;
    const value = input.value.replace(/\s/g, '');
    const relative = value.match(/^([+-])(\d+)$/);
    if (relative) {
        input.value = Math.max(0, current + (relative[1] === '-' ? -1 : 1) * parseInt(relative[2], 10));
    } else if (!/^\d+$/.test(value)) {
        input.value = current;
        e.stopImmediatePropagation();
    }
}, true);

// Quick add: keep typing the next item without clicking back in
document.addEventListener('submit', (e) => {
    if (!e.target.matches('.quick-add')) return;
    const name = e.target.querySelector('[name=name]');
    name.value = '';
    name.focus();
});

// "/" jumps to the search
window.addEventListener('keydown', (e) => {
    if (e.key !== '/' || e.target.closest('input, textarea, select, [contenteditable]')) return;
    const search = document.querySelector('[data-inventory-search]');
    if (search) {
        e.preventDefault();
        search.focus();
    }
});
