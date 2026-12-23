import { run } from './actions';

// Music list (templates/mj/music/list.html.twig): style chips + live search (kept in the URL), a track's styles toggled in place,
// audio files dropped anywhere uploaded with the styles being filtered. Rename and delete go through actions.js.

const fold = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const motion = () => document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches;
const pressed = (el) => el.getAttribute('aria-pressed') === 'true';
const stylesOf = (row) => row.dataset.styles.split(' ').filter(Boolean);

function active(board) {
    return [...board.querySelectorAll('.music-chip[aria-pressed=true]')].map(chip => chip.dataset.style);
}

// A track shows when it matches every search word and one of the chips pressed ('' = no style at all)
function filter(board) {
    const terms = fold(board.querySelector('.music-search input').value).split(/\s+/).filter(Boolean);
    const chips = active(board);
    const rows = [...board.querySelectorAll('.music-row:not([hidden])')];
    let shown = 0;
    for (const row of rows) {
        const input = row.querySelector('input[name=title]');
        const name = fold(input.value + ' ' + input.title);
        const styles = stylesOf(row);
        const ok = terms.every(term => name.includes(term))
            && (!chips.length || chips.some(chip => chip ? styles.includes(chip) : !styles.length));
        row.classList.toggle('is-filtered', !ok);
        shown += ok;
    }
    board.querySelectorAll('.music-chip').forEach(chip => {
        const style = chip.dataset.style;
        chip.querySelector('.music-chip-count').textContent = rows.filter(row => style ? stylesOf(row).includes(style) : !stylesOf(row).length).length;
    });
    board.querySelector('.music-total').textContent = shown === rows.length ? rows.length : shown + ' / ' + rows.length;
    board.querySelector('.music-reset').hidden = !chips.length && !terms.length;
    board.classList.toggle('is-empty', !shown);
    remember(board, chips);
}

// ?style=boss,combat&q=… : a reload or a shared link keeps the view
function remember(board, chips) {
    const url = new URL(location.href);
    const q = board.querySelector('.music-search input').value.trim();
    chips.length ? url.searchParams.set('style', chips.join(',')) : url.searchParams.delete('style');
    q ? url.searchParams.set('q', q) : url.searchParams.delete('q');
    if (url.href !== location.href) history.replaceState(history.state, '', url);
}

// View transition: the tracks slide to their new place instead of jumping
function refilter(board) {
    motion() ? document.startViewTransition(() => filter(board)) : filter(board);
}

function toggleStyle(board, button) {
    const row = button.closest('.music-row');
    button.setAttribute('aria-pressed', !pressed(button));
    row.dataset.styles = [...row.querySelectorAll('.music-style[aria-pressed=true]')].map(b => b.dataset.style).join(' ');
    run(row.dataset.update, { styles: stylesOf(row).join(',') }); // the player fetches its playlists again (live:refresh)
    filter(board); // a track leaving the filtered style disappears: no animation, it would look like a bug
}

function upload(board, files) {
    const audio = [...files].filter(file => file.type.startsWith('audio/'));
    if (!audio.length) return;
    const form = board.querySelector('.music-upload');
    const transfer = new DataTransfer();
    audio.forEach(file => transfer.items.add(file));
    form.querySelector('input[type=file]').files = transfer.files;
    const styles = active(board);
    form.querySelectorAll('input[type=checkbox]').forEach(box => { box.checked = styles.includes(box.value); });
    board.classList.add('is-uploading');
    board.querySelector('.music-drop strong').textContent = 'Envoi de ' + audio.length + ' fichier' + (audio.length > 1 ? 's' : '') + '…';
    form.requestSubmit(); // through Turbo: the list comes back with the new tracks, the music keeps playing
}

// What the drop will do, said before the drop
function dropLabel(board) {
    const names = [...board.querySelectorAll('.music-chip[aria-pressed=true]')].filter(chip => chip.dataset.style).map(chip => chip.textContent.replace(/\d+/g, '').trim());
    board.querySelector('.music-drop strong').textContent = 'Dépose pour ajouter';
    board.querySelector('.music-drop span').textContent = names.length ? 'en ' + names.join(' + ') : 'sans style (filtre un style pour le leur donner)';
}

function markPlaying(board) {
    const file = document.documentElement.dataset.musicFile;
    board.querySelectorAll('.music-row').forEach(row => row.classList.toggle('is-playing', row.querySelector('.music-play').dataset.file === file));
}

function init() {
    const board = document.querySelector('.music-board');
    if (!board) return;
    const search = board.querySelector('.music-search input');
    const params = new URL(location.href).searchParams;
    const wanted = (params.get('style') ?? '').split(',');
    board.querySelectorAll('.music-chip').forEach(chip => chip.setAttribute('aria-pressed', params.has('style') && wanted.includes(chip.dataset.style)));
    search.value = params.get('q') ?? '';

    search.addEventListener('input', () => filter(board));
    search.addEventListener('keydown', (e) => e.key === 'Escape' && (search.value = '', filter(board)));
    board.addEventListener('click', (e) => {
        const chip = e.target.closest('.music-chip');
        if (chip) {
            chip.setAttribute('aria-pressed', !pressed(chip));
            return refilter(board);
        }
        const style = e.target.closest('.music-style');
        if (style) return toggleStyle(board, style);
        if (e.target.closest('.music-reset')) {
            board.querySelectorAll('.music-chip').forEach(c => c.setAttribute('aria-pressed', false));
            search.value = '';
            return refilter(board);
        }
        if (e.target.closest('.music-add')) {
            const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'audio/*', multiple: true });
            picker.addEventListener('change', () => upload(board, picker.files));
            picker.click();
        }
    });
    // A renamed track plays under its new name without a reload (empty = back to the file name)
    board.addEventListener('change', (e) => {
        if (e.target.name !== 'title') return;
        e.target.closest('.music-row').querySelector('.music-play').dataset.name = e.target.value.trim() || e.target.placeholder;
    });
    // A deleted track is hidden for 5 s (undo), then gone: keep the counts right either way
    new MutationObserver(() => filter(board)).observe(board.querySelector('.music-rows'), { subtree: true, childList: true, attributeFilter: ['hidden'] });

    // Files dragged from the desktop, dropped anywhere on the page
    const files = (e) => e.dataTransfer?.types.includes('Files');
    board.addEventListener('dragover', (e) => {
        if (!files(e)) return;
        e.preventDefault();
        if (!board.classList.contains('is-drop')) dropLabel(board);
        board.classList.add('is-drop');
    });
    board.addEventListener('dragleave', (e) => !board.contains(e.relatedTarget) && board.classList.remove('is-drop'));
    board.addEventListener('drop', (e) => {
        if (!files(e)) return;
        e.preventDefault();
        board.classList.remove('is-drop');
        upload(board, e.dataTransfer.files);
    });

    markPlaying(board);
    filter(board);
}

document.addEventListener('turbo:load', init);
document.addEventListener('music:playing', () => {
    const board = document.querySelector('.music-board');
    if (board) markPlaying(board);
});

// "/" jumps to the search, 1-6 toggle the style chips, like keyboard-first apps do
document.addEventListener('keydown', (e) => {
    const board = document.querySelector('.music-board');
    if (!board || e.metaKey || e.ctrlKey || e.altKey || e.target.closest?.('input, textarea, select, [contenteditable]')) return;
    if (e.key === '/') {
        e.preventDefault();
        board.querySelector('.music-search input').focus();
    }
    board.querySelectorAll('.music-chip')[+e.key - 1]?.click();
});
