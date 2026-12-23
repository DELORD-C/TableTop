import {Howl, Howler} from 'howler';

let playing,
    elapsed = 0,
    musicInterval,
    pause = false,
    playlists,
    ambiance,
    current = 0;

document.addEventListener('turbo:load', function () {
    initSoundEvents();
});

function updatePlaylists() {
    fetch('/api/playlists')
        .then(function (response) {
            if (response.status === 200) {
                response.json()
                    .then(function (json) {
                        playlists = json
                        renderSpecials()
                    });
            }
        });
}

function renderSpecials() {
    const menu = document.getElementById('music-specials');
    if (!menu) return;
    menu.hidden = !playlists.special?.length;
    menu.querySelector('ul').replaceChildren(...(playlists.special ?? []).map(track => {
        const button = Object.assign(document.createElement('button'), { type: 'button', className: 'dropdown-item', textContent: track.name });
        // next = true: when it ends, the current ambiance's playlist goes on
        button.addEventListener('click', () => playSound('/uploads/music/' + track.file, true, track.name));
        const item = document.createElement('li');
        item.append(button);
        return item;
    }));
}

// Bound once: #music-player and #sound-effects are kept between pages (data-turbo-permanent)
const once = (el) => el && !el.dataset.bound && (el.dataset.bound = '1');

// The fight switches the game's ambiance (combat on start, chill on end): follow it without a page load
document.addEventListener('live:replaced', (e) => {
    if (e.target.dataset.live === 'ambiance') syncAmbiance();
});

// Ptitar speaks to the table (chat.js): the music goes down meanwhile
document.addEventListener('ptitar:speaking', (e) => playing?.fade(playing.volume(), e.detail ? 0.15 : 0.7, e.detail ? 400 : 1500));

// The music board changed a playlist (moved, renamed, deleted track): fetch it again
document.addEventListener('live:refresh', () => playlists && document.querySelector('.music-board') && updatePlaylists());

function syncAmbiance() {
    if (document.getElementById("ambiance-selector")) {
        if (ambiance && ambiance !== document.querySelector('#ambiance-selector > a.active').dataset.ambiance) {
            ambiance = document.querySelector('#ambiance-selector > a.active').dataset.ambiance
            updatePlaylists()
            current = 0
            if (playing) {
                if (playlists[ambiance][current]) {
                    playSound('/uploads/music/' + playlists[ambiance][current].file, true, playlists[ambiance][current].name);
                }
            }
        }
        else if (!ambiance) {
            ambiance = document.querySelector('#ambiance-selector > a.active').dataset.ambiance
        }
    }
}

function initSoundEvents() {
    // The player (and /api/playlists) is MJ only; fetched on the first page that has it (login goes through Turbo)
    if (!playlists && document.getElementById('music-player')) updatePlaylists();
    syncAmbiance();

    let musicBtns = document.querySelectorAll('.music-play');
    for (let musicBtn of musicBtns) {
        if (!once(musicBtn)) continue;
        musicBtn.addEventListener('click', function () {
            playSound(musicBtn.dataset.file, true, musicBtn.dataset.name);
        });
    }

    let soundBtns = document.querySelectorAll('.sound-btn');
    for (let soundBtn of soundBtns) {
        if (!once(soundBtn)) continue;
        soundBtn.addEventListener('click', function () {
            let file = "/uploads/sound/" + soundBtn.dataset.file;
            let sound = new Howl({
                src: [file],
                onend: function() {
                    if (playing) {
                        playing.fade(0.3, 0.7, 1000);
                    }
                },
                onplay: function() {
                    animateProgress(soundBtn, sound)
                }
            });
            sound.load();
            if (playing) {
                playing.fade(0.7, 0.3, 200);
            }
            sound.play();
        });
    }

    if (once(document.getElementById('music-toggle'))) {
        document.getElementById('music-toggle').addEventListener('click', function () {
            if (playing) {
                if (pause) {
                    playing.play();
                    document.querySelector('#music-toggle > i').classList.remove('bi-play');
                    document.querySelector('#music-toggle > i').classList.add('bi-pause');
                } else {
                    playing.pause();
                    document.querySelector('#music-toggle > i').classList.remove('bi-pause');
                    document.querySelector('#music-toggle > i').classList.add('bi-play');
                }
                pause = !pause;
                document.documentElement.toggleAttribute('data-music-paused', pause);
                if ('mediaSession' in navigator) navigator.mediaSession.playbackState = pause ? 'paused' : 'playing';
            }
            else {
                if (playlists[ambiance][current]) {
                    playSound('/uploads/music/' + playlists[ambiance][current].file, true, playlists[ambiance][current].name);
                }
            }
        });
    }

    if (once(document.getElementById('music-next'))) {
        document.getElementById('music-next').addEventListener('click', function () {
            if (!playlists[ambiance][current + 1]) {
                current = 0
            }
            else {
                current++
            }
            if (playlists[ambiance][current]) {
                playSound('/uploads/music/' + playlists[ambiance][current].file, true, playlists[ambiance][current].name);
            }
        });
    }

    if (playing && !pause) {
        document.querySelector('#music-toggle > i').classList.remove('bi-play');
        document.querySelector('#music-toggle > i').classList.add('bi-pause');
    }
}

function animateProgress(b, s) {
    b.style.animation = "soundFill " + s.duration() + "s linear";
    setTimeout(function () {
        b.style.animation = "";
    }, s.duration() * 1000);
}

// name: the MJ's title for the track (Music::getName), the file name when missing
function playSound(file, next = false, name = file.replace('/uploads/music/', '')) {
    let onend;

    if (playing) {
        playing.fade(0.7, 0, 5000);
    }

    if (next) {
        // Read when the track ends: after a special track, or if the fight changed the ambiance, the current mode goes on
        onend = function () {
            const list = playlists[ambiance] ?? [];
            current = list[current + 1] ? current + 1 : 0;
            if (current === list.length - 1) updatePlaylists(); // reshuffled for the next loop
            if (list[current]) playSound('/uploads/music/' + list[current].file, true, list[current].name);
        }
    }

    // html5: real <audio> element, so the OS media keys / Media Session see it (Web Audio doesn't register)
    let music = new Howl({
        src: [file],
        html5: true,
        onend: onend
    });

    music.play();
    document.querySelector('#music-toggle > i').classList.remove('bi-play');
    document.querySelector('#music-toggle > i').classList.add('bi-pause');
    document.querySelector('#music-title').textContent = name;
    pause = false;
    elapsed = 0;
    // The music list shows which track plays (music.js); <html> survives Turbo visits
    document.documentElement.dataset.musicFile = file;
    document.documentElement.removeAttribute('data-music-paused');
    document.dispatchEvent(new CustomEvent('music:playing', { detail: file }));
    music.fade(0, 0.7, 5000)
    if ('mediaSession' in navigator) {
        navigator.mediaSession.metadata = new MediaMetadata({title: name});
        navigator.mediaSession.playbackState = 'playing';
    }

    let old = playing
    music.name = name;
    playing = music;
    setTimeout(function () {
        if (old) {
            old.stop();
        }
    }, 5000);

    return true;
}

// Keyboard / OS media keys: reuse the player buttons
if ('mediaSession' in navigator) {
    const click = (id) => document.getElementById(id)?.click();
    navigator.mediaSession.setActionHandler('play', () => (!playing || pause) && click('music-toggle'));
    navigator.mediaSession.setActionHandler('pause', () => playing && !pause && click('music-toggle'));
    navigator.mediaSession.setActionHandler('nexttrack', () => click('music-next'));
}

musicInterval = setInterval(function () {
    if (playing && !pause && elapsed < playing.duration()) {
        elapsed += 1;
        renderTime();
    }
}, 1000);

function renderTime() {
    let progress = elapsed / playing.duration() * 100;

    let minute = Math.floor(elapsed / 60);
    let second = Math.floor(elapsed) % 60;
    let formattedSecond = second < 10 ? '0' + second : second;
    document.getElementById('music-time').innerHTML = minute + ":" + formattedSecond;

    let durationMinute = Math.floor(playing.duration() / 60);
    let durationSecond = Math.floor(playing.duration()) % 60;
    let durationFormattedSecond = durationSecond < 10 ? '0' + durationSecond : durationSecond;
    document.getElementById('music-duration').innerHTML = durationMinute + ":" + durationFormattedSecond;

    document.getElementById('music-bar').style.width = progress + '%';

    document.querySelector('#music-title').textContent = playing.name;
}

// Click or drag on the timeline to move in the track (the element is kept between pages, bound once)
document.addEventListener('pointerdown', (e) => {
    const track = e.target.closest('#music-track');
    if (!track || !playing?.duration()) return;
    e.preventDefault();
    const sound = playing;
    // The bar follows the pointer, the audio jumps once on release (html5 audio stutters on repeated seeks)
    const move = (ev) => {
        const rect = track.getBoundingClientRect();
        elapsed = Math.floor(Math.min(1, Math.max(0, (ev.clientX - rect.left) / rect.width)) * sound.duration());
        renderTime();
    };
    move(e);
    track.setPointerCapture(e.pointerId);
    track.addEventListener('pointermove', move);
    track.addEventListener('pointerup', (ev) => {
        track.removeEventListener('pointermove', move);
        move(ev);
        sound.seek(elapsed);
    }, { once: true });
});
// Mobile: the MJ audio controls live in a panel under the top bar, toggled by the note button, closed by a tap elsewhere
document.addEventListener('click', (e) => {
    const panel = document.getElementById('mj-audio');
    if (!panel) return;
    const btn = e.target.closest('.nav-audio');
    if (!btn && panel.contains(e.target)) return;
    const open = !!btn && !panel.classList.contains('open');
    panel.classList.toggle('open', open);
    document.querySelector('.nav-audio')?.setAttribute('aria-expanded', open);
});
