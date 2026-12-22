import Sortable from 'sortablejs';

import { run } from './actions';

// Music board (templates/mj/music/list.html.twig): live search, drag a track to another list,
// drop audio files on a list to upload them there. Rename and delete go through actions.js.

const fold = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

function count(board) {
    board.querySelectorAll('.music-list').forEach(list => {
        const tracks = [...list.querySelectorAll('.music-track:not([hidden])')];
        const shown = tracks.filter(track => !track.classList.contains('is-filtered')).length;
        list.querySelector('.music-count').textContent = shown === tracks.length ? tracks.length : shown + ' / ' + tracks.length;
        list.classList.toggle('is-empty', !tracks.length);
    });
}

function filter(board) {
    const terms = fold(board.querySelector('.music-search input').value).split(/\s+/).filter(Boolean);
    board.querySelectorAll('.music-track').forEach(track => {
        const name = fold(track.querySelector('input[name=title]').value + ' ' + track.querySelector('input[name=title]').title);
        track.classList.toggle('is-filtered', !terms.every(term => name.includes(term)));
    });
    count(board);
}

function upload(board, list, files) {
    const audio = [...files].filter(file => file.type.startsWith('audio/'));
    if (!audio.length) return;
    const form = board.querySelector('.music-upload');
    const transfer = new DataTransfer();
    audio.forEach(file => transfer.items.add(file));
    form.querySelector('input[type=file]').files = transfer.files;
    form.querySelector('select').value = list.dataset.list;
    list.classList.add('is-uploading');
    list.querySelector('.music-drop').textContent = 'Envoi de ' + audio.length + ' fichier' + (audio.length > 1 ? 's' : '') + '…';
    form.requestSubmit(); // through Turbo: the board comes back with the new tracks, the music keeps playing
}

function init() {
    const board = document.querySelector('.music-board');
    if (!board) return;
    const search = board.querySelector('.music-search input');
    search.addEventListener('input', () => filter(board));
    // A renamed track plays under its new name without a reload (empty = back to the file name)
    board.addEventListener('change', (e) => {
        if (e.target.name !== 'title') return;
        e.target.closest('.music-track').querySelector('.music-play').dataset.name = e.target.value.trim() || e.target.placeholder;
    });
    search.addEventListener('keydown', (e) => e.key === 'Escape' && (search.value = '', filter(board)));
    // A deleted track is hidden for 5 s (undo), then gone: keep the counts right either way
    // (only the track lists are watched: count() writes the badges, watching them would loop)
    const observer = new MutationObserver(() => count(board));
    board.querySelectorAll('.music-list > ul').forEach(ul => observer.observe(ul, { subtree: true, childList: true, attributeFilter: ['hidden'] }));

    board.querySelectorAll('.music-list').forEach(list => {
        Sortable.create(list.querySelector('ul'), {
            group: 'music',
            sort: false,
            animation: 150,
            handle: '.music-grip',
            onAdd: (e) => run(e.item.dataset.update, { list: list.dataset.list }),
        });

        list.querySelector('.music-add').addEventListener('click', () => {
            const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'audio/*', multiple: true });
            picker.addEventListener('change', () => upload(board, list, picker.files));
            picker.click();
        });

        // Files dragged from the desktop (Sortable drags carry no Files)
        const files = (e) => e.dataTransfer?.types.includes('Files');
        list.addEventListener('dragover', (e) => {
            if (!files(e)) return;
            e.preventDefault();
            list.classList.add('is-drop');
        });
        list.addEventListener('dragleave', (e) => !list.contains(e.relatedTarget) && list.classList.remove('is-drop'));
        list.addEventListener('drop', (e) => {
            if (!files(e)) return;
            e.preventDefault();
            list.classList.remove('is-drop');
            upload(board, list, e.dataTransfer.files);
        });
    });
    filter(board);
}

document.addEventListener('turbo:load', init);

// "/" jumps to the search, like everywhere else on the web
document.addEventListener('keydown', (e) => {
    const search = document.querySelector('.music-search input');
    if (search && e.key === '/' && !e.target.closest('input, textarea, select, [contenteditable]')) {
        e.preventDefault();
        search.focus();
    }
});
