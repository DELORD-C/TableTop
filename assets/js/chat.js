import { Offcanvas } from 'bootstrap';
import { post } from './api';
import { connected } from './realtime';

// Chat panel (templates/includes/_chat.html.twig, App\Controller\ChatController).
// A channel is seen from my side: 0 = players' group, -1 = Ptitar (the archive bot), otherwise the other player's id.
// Polls /api/chat for new messages, read markers, typing and presence; sends are optimistic.
const POLL = 2000;
const SAFETY = 15000; // poll interval while realtime.js is connected
let lastPoll = 0;
const GROUP_GAP = 5 * 60 * 1000; // same sender within 5 min: one bubble group
const PTITAR = -1;
const SAY_MAX_AGE = 2 * 60 * 1000; // a remark of Ptitar seen later than that (tab asleep, page opened late) is not read aloud

let s = null; // state of the logged-in player, reset when the panel belongs to someone else

function reset(panel) {
    s = {
        panel,
        me: +panel.dataset.me,
        contacts: new Map([[PTITAR, { id: PTITAR, name: 'Ptitar' }], ...JSON.parse(panel.dataset.contacts).map((c) => [c.id, c])]),
        messages: new Map(), // channel => [{id, from, to, body, at, pending?, failed?}]
        after: 0,
        reads: [], // [player, channel, lastRead]
        typing: [],
        online: [],
        open: null, // channel shown in the panel
        loaded: false,
        busy: false,
        lastTyping: 0,
        tmp: 0,
    };
}

const channelOf = (m) => (m.to === 0 ? 0 : m.from === s.me ? m.to : m.from);
const nameOf = (id) => (id === s.me ? 'Moi' : s.contacts.get(id)?.name ?? '?');
const myRead = (channel) => Math.max(0, ...s.reads.filter(([p, c]) => p === s.me && c === channel).map((r) => r[2]));
const visible = () => s.panel.classList.contains('show') && !document.hidden;

function unread(channel) {
    const last = myRead(channel);
    return (s.messages.get(channel) ?? []).filter((m) => m.from !== s.me && m.id > last).length;
}

async function poll() {
    // the MJ keeps polling in the background: Ptitar's remarks are read aloud on that PC
    if (!s || s.busy || (document.hidden && s.loaded && !s.mj)) return;
    s.busy = true;
    lastPoll = Date.now();
    try {
        const response = await fetch('/api/chat?after=' + s.after, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        const fresh = [];
        for (const m of data.messages) {
            const list = s.messages.get(channelOf(m)) ?? [];
            s.after = Math.max(s.after, m.id);
            if (list.some((x) => x.id === m.id)) continue; // already there (our own send)
            const pending = m.from === s.me && list.find((x) => x.pending && x.body === m.body);
            if (pending) { // our send, seen by the poll before its response
                Object.assign(pending, m, { pending: false });
                continue;
            }
            list.push(m);
            s.messages.set(channelOf(m), list);
            fresh.push(m);
        }
        const changed = fresh.length || JSON.stringify([data.reads, data.typing, data.online]) !== JSON.stringify([s.reads, s.typing, s.online]);
        s.reads = data.reads;
        s.typing = data.typing;
        s.online = data.online;
        if (s.loaded) fresh.filter((m) => m.from !== s.me).forEach(notify);
        if (s.loaded && s.open === PTITAR && visible()) fresh.filter((m) => m.from === PTITAR).forEach((m) => speak(m.body));
        s.mj = 'say' in data;
        for (const m of data.say ?? []) {
            s.after = Math.max(s.after, m.id);
            if (s.loaded && Date.now() - new Date(m.at) < SAY_MAX_AGE) speak(m.body, true);
        }
        s.loaded = true;
        if (changed) render();
    } catch (e) {
        // offline: next tick retries
    } finally {
        s.busy = false;
    }
}

// ---------- rendering ----------

function render() {
    renderBadges();
    renderList();
    if (s.open !== null) renderThread();
    markRead();
}

function renderBadges() {
    const channels = [...s.panel.querySelectorAll('.chat-list [data-channel]')].map((b) => +b.dataset.channel);
    const total = channels.reduce((sum, c) => sum + unread(c), 0);
    for (const badge of document.querySelectorAll('[data-chat-total]')) {
        badge.hidden = !total;
        badge.textContent = total > 99 ? '99+' : total;
    }
    document.title = (total ? `(${total}) ` : '') + document.title.replace(/^\(\d+\+?\) /, '');
    if ('setAppBadge' in navigator) (total ? navigator.setAppBadge(total) : navigator.clearAppBadge()).catch(() => {});
}

function renderList() {
    const items = [...s.panel.querySelectorAll('.chat-list li')];
    for (const li of items) {
        const button = li.querySelector('[data-channel]');
        const channel = +button.dataset.channel;
        const list = s.messages.get(channel) ?? [];
        const last = list[list.length - 1];
        const count = unread(channel);
        const badge = button.querySelector('.chat-badge');
        badge.hidden = !count;
        badge.textContent = count;
        button.classList.toggle('unread', count > 0);
        button.querySelector('.chat-dot')?.classList.toggle('on', s.online.includes(channel));
        const typing = s.typing.find((t) => t.channel === channel);
        const preview = button.querySelector('.chat-preview');
        preview.dataset.default ??= preview.textContent;
        preview.classList.toggle('is-typing', !!typing);
        preview.textContent = typing ? (channel ? 'écrit…' : `${nameOf(typing.from)} écrit…`)
            : last ? (last.from === s.me ? 'Vous : ' : channel === 0 ? nameOf(last.from) + ' : ' : '') + last.body : preview.dataset.default;
        li.dataset.last = last?.id ?? 0;
    }
    // most recent conversation first
    items.sort((a, b) => b.dataset.last - a.dataset.last).forEach((li) => li.parentNode.append(li));
}

function renderThread() {
    const box = s.panel.querySelector('.chat-messages');
    const stick = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
    const list = s.messages.get(s.open) ?? [];
    const html = [];
    let prev = null;
    for (const m of list) {
        const at = new Date(m.at);
        if (!prev || at.toDateString() !== new Date(prev.at).toDateString()) {
            html.push(`<li class="chat-day"><span>${day(at)}</span></li>`);
            prev = null;
        }
        const mine = m.from === s.me;
        const first = !prev || prev.from !== m.from || at - new Date(prev.at) > GROUP_GAP;
        const jumbo = /^(\p{Extended_Pictographic}|️|‍|\s){1,8}$/u.test(m.body) ? ' jumbo' : '';
        html.push(`<li class="chat-msg${mine ? ' mine' : ''}${first ? ' first' : ''}${m.pending ? ' pending' : ''}${m.failed ? ' failed' : ''}${jumbo}" data-id="${m.id}">`
            + (first && !mine && s.open === 0 ? `<div class="chat-author">${escape(nameOf(m.from))}</div>` : '')
            + `<div class="chat-bubble">${linkify(escape(m.body))}<time datetime="${m.at}">${time(at)}</time></div>`
            + (m.failed ? '<button type="button" class="chat-retry"><i class="bi bi-arrow-clockwise"></i> Non envoyé, réessayer</button>' : '')
            + '</li>');
        prev = m;
    }
    const seen = seenLabel(list);
    if (seen) html.push(`<li class="chat-seen">${escape(seen)}</li>`);
    if (!list.length) html.push(`<li class="chat-empty">${s.open === 0 ? 'Le MJ ne voit pas cette conversation.' : s.open === PTITAR ? 'Pose une question à Ptitar sur le lore ou la campagne. Il se souvient de tout ce qu\'on lui a dit.' : 'Aucun message pour l\'instant.'}</li>`);
    const next = html.join('');
    if (box.innerHTML !== next) {
        box.innerHTML = next;
        if (stick) box.scrollTop = box.scrollHeight;
    }

    const typing = s.typing.filter((t) => t.channel === s.open);
    const indicator = s.panel.querySelector('.chat-typing');
    indicator.hidden = !typing.length;
    indicator.querySelector('span').textContent = typing.length ? typing.map((t) => nameOf(t.from)).join(', ') + ' écrit' : '';
    const sub = s.panel.querySelector('.chat-sub');
    sub.textContent = s.open === 0 ? [...s.contacts.values()].filter((c) => !c.mj).map((c) => c.name).join(', ')
        : s.open === PTITAR ? 'Automate archiviste' : s.online.includes(s.open) ? 'En ligne' : 'Hors ligne';
}

// "Vu" under my last message: by the other in a DM, by who read it in the group
function seenLabel(list) {
    const mine = list.filter((m) => m.from === s.me && !m.pending && !m.failed).pop();
    if (!mine || list[list.length - 1] !== mine) return '';
    const readers = s.reads.filter(([p, c, last]) => p !== s.me && last >= mine.id && (s.open === 0 ? c === 0 : p === s.open && c === s.me));
    if (!readers.length) return '';
    return s.open === 0 ? 'Vu par ' + readers.map(([p]) => nameOf(p)).join(', ') : 'Vu';
}

const escape = (t) => t.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const linkify = (html) => html.replace(/https?:\/\/[^\s<]+/g, (url) => `<a href="${url}" target="_blank" rel="noopener">${url}</a>`);
const time = (d) => d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });

function day(d) {
    const today = new Date();
    const yesterday = new Date(Date.now() - 864e5);
    if (d.toDateString() === today.toDateString()) return "Aujourd'hui";
    if (d.toDateString() === yesterday.toDateString()) return 'Hier';
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
}

// ---------- actions ----------

function open(channel) {
    s.open = channel;
    const button = s.panel.querySelector(`.chat-list [data-channel="${channel}"]`);
    s.panel.querySelector('#chat-title').textContent = button?.querySelector('strong').textContent ?? 'Messages';
    s.panel.querySelector('.chat-list').hidden = true;
    s.panel.querySelector('.chat-thread').hidden = false;
    s.panel.querySelector('.chat-back').hidden = false;
    s.panel.querySelector('.chat-messages').innerHTML = '';
    voiceUi();
    renderThread();
    const box = s.panel.querySelector('.chat-messages');
    box.scrollTop = box.scrollHeight;
    markRead();
    if (matchMedia('(pointer: fine)').matches) s.panel.querySelector('.chat-form textarea').focus();
}

function back() {
    s.open = null;
    s.panel.querySelector('#chat-title').textContent = 'Messages';
    s.panel.querySelector('.chat-sub').textContent = '';
    s.panel.querySelector('.chat-list').hidden = false;
    s.panel.querySelector('.chat-thread').hidden = true;
    s.panel.querySelector('.chat-back').hidden = true;
    voiceUi();
    renderList();
}

function markRead() {
    if (s.open === null || !visible()) return;
    const last = Math.max(0, ...(s.messages.get(s.open) ?? []).filter((m) => !m.pending && !m.failed).map((m) => m.id));
    if (last <= myRead(s.open)) return;
    s.reads = [...s.reads.filter(([p, c]) => !(p === s.me && c === s.open)), [s.me, s.open, last]];
    post('/api/chat/read', { channel: s.open, id: last });
    renderBadges();
    renderList();
}

async function send(message) {
    message.pending = true;
    message.failed = false;
    render();
    try {
        const response = await post('/api/chat/send', { channel: channelOf(message), body: message.body });
        if (!response.ok) throw new Error(response.status);
        if (message.pending) Object.assign(message, await response.json(), { pending: false });
        s.reads = [...s.reads.filter(([p, c]) => !(p === s.me && c === channelOf(message))), [s.me, channelOf(message), message.id]];
    } catch (e) {
        Object.assign(message, { pending: false, failed: true });
    }
    render();
}

function notify(m) {
    const channel = channelOf(m);
    if (channel === s.open && visible()) return;
    const container = document.querySelector('.chat-toasts');
    if (!container) return;
    const el = document.createElement('button');
    el.type = 'button';
    el.className = 'chat-toast';
    el.innerHTML = `<strong>${escape(nameOf(m.from))}${channel === 0 ? ' · Groupe' : ''}</strong><span>${escape(m.body.slice(0, 140))}</span>`;
    el.addEventListener('click', () => { el.remove(); show(channel); });
    container.append(el);
    setTimeout(() => el.remove(), 7000);
    ping();
}

// short "pop" for an incoming message, no file to load
let audio;
function ping() {
    try {
        audio ??= new AudioContext();
        const osc = audio.createOscillator();
        const gain = audio.createGain();
        osc.frequency.setValueAtTime(880, audio.currentTime);
        osc.frequency.exponentialRampToValueAtTime(1320, audio.currentTime + 0.08);
        gain.gain.setValueAtTime(0.08, audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + 0.25);
        osc.connect(gain).connect(audio.destination);
        osc.start();
        osc.stop(audio.currentTime + 0.25);
    } catch (e) { /* no audio before a first user gesture */ }
}

function show(channel) {
    Offcanvas.getOrCreateInstance(s.panel).show();
    open(channel);
}

// ---------- voice: talk to Ptitar and hear him, with the browser's own speech APIs (no mic on Firefox) ----------

const Recognition = window.SpeechRecognition ?? window.webkitSpeechRecognition;
const synth = window.speechSynthesis;
let voiceOn = true;
try { voiceOn = localStorage.getItem('ptitar-voice') !== 'off'; } catch (e) { /* storage blocked: voice stays on */ }
let listening = null;

function voiceUi() {
    const ptitar = s.open === PTITAR;
    s.panel.querySelector('.chat-mic').hidden = !ptitar || !Recognition;
    const toggle = s.panel.querySelector('.chat-voice');
    toggle.hidden = !ptitar || !synth;
    toggle.setAttribute('aria-pressed', voiceOn);
    toggle.querySelector('i').className = voiceOn ? 'bi bi-volume-up-fill' : 'bi bi-volume-mute-fill';
    if (!ptitar) {
        listening?.abort();
        if (!remark) synth?.cancel();
    }
}

// French voice of the OS, at its natural pitch and speed.
// aloud: a remark of Ptitar to the table (MJ's PC), the music is lowered meanwhile (sound.js) and leaving the channel doesn't cut it
let remark = false;
let utterance; // Chrome garbage-collects an utterance nobody references and cuts it mid-sentence (GC runs often while the page works)
function speak(text, aloud = false) {
    if (!voiceOn || !synth) return;
    const u = utterance = new SpeechSynthesisUtterance(text.replace(/https?:\/\/\S+/g, '').replace(/[*_#`>]/g, ''));
    u.lang = 'fr-FR';
    const voices = synth.getVoices();
    u.voice = voices.find((v) => v.lang === 'fr-FR') ?? voices.find((v) => v.lang.startsWith('fr')) ?? null;
    const duck = (on) => {
        if (on === remark) return;
        remark = on;
        document.dispatchEvent(new CustomEvent('ptitar:speaking', { detail: on }));
    };
    if (aloud) {
        u.onstart = () => duck(true);
        u.onend = u.onerror = () => duck(false);
    }
    synth.cancel();
    synth.speak(u);
}

// one sentence: fills the box while talking, sends it when the speaker stops
function listen() {
    if (listening) return listening.stop();
    const area = s.panel.querySelector('.chat-form textarea');
    const button = s.panel.querySelector('.chat-mic');
    const r = listening = new Recognition();
    let text = '';
    r.lang = 'fr-FR';
    r.interimResults = true;
    r.onresult = (e) => { area.value = text = [...e.results].map((x) => x[0].transcript).join(''); };
    r.onend = () => {
        listening = null;
        button.setAttribute('aria-pressed', false);
        if (text.trim() && s.open === PTITAR) area.form.requestSubmit();
    };
    synth?.cancel();
    r.start();
    button.setAttribute('aria-pressed', true);
}

// ---------- wiring ----------

document.addEventListener('turbo:load', () => {
    const panel = document.getElementById('chat');
    if (!panel) {
        s = null;
        return;
    }
    if (!s || s.panel !== panel || s.me !== +panel.dataset.me) reset(panel);
    else if (s.loaded) renderBadges(); // the new page brought its own <title>
    // push notification click: /#chat=<channel>
    const hash = location.hash.match(/^#chat=(-?\d+)$/);
    if (hash) {
        history.replaceState(null, '', location.pathname + location.search);
        show(+hash[1]);
    }
    poll();
});

document.addEventListener('click', (e) => {
    if (!s) return;
    const channel = e.target.closest('#chat .chat-list [data-channel]');
    if (channel) open(+channel.dataset.channel);
    if (e.target.closest('#chat .chat-back')) back();
    if (e.target.closest('#chat .chat-mic')) listen();
    if (e.target.closest('#chat .chat-voice')) {
        voiceOn = !voiceOn;
        try { localStorage.setItem('ptitar-voice', voiceOn ? 'on' : 'off'); } catch (err) { /* not remembered */ }
        if (!voiceOn) synth?.cancel();
        voiceUi();
    }
    const retry = e.target.closest('#chat .chat-retry');
    if (retry) {
        const id = retry.closest('[data-id]').dataset.id;
        const message = (s.messages.get(s.open) ?? []).find((m) => String(m.id) === id);
        if (message) send(message);
    }
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('#chat .chat-form');
    if (!form) return;
    e.preventDefault();
    const body = form.body.value.trim();
    if (!body || s.open === null) return;
    form.body.value = '';
    const message = { id: 'tmp' + ++s.tmp, from: s.me, to: s.open, body, at: new Date().toISOString() };
    s.messages.set(s.open, [...(s.messages.get(s.open) ?? []), message]);
    const box = s.panel.querySelector('.chat-messages');
    send(message).then(() => { box.scrollTop = box.scrollHeight; });
    box.scrollTop = box.scrollHeight;
});

document.addEventListener('keydown', (e) => {
    const area = e.target.closest?.('#chat .chat-form textarea');
    if (!area || e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
    if (matchMedia('(pointer: coarse)').matches) return; // phones: Enter is a new line, the button sends
    e.preventDefault();
    area.form.requestSubmit();
});

// "is typing": at most one ping every 3 s while keys are hit
document.addEventListener('input', (e) => {
    if (!s || !e.target.closest('#chat .chat-form textarea') || s.open === null) return;
    if (Date.now() - s.lastTyping < 3000 || !e.target.value.trim()) return;
    s.lastTyping = Date.now();
    post('/api/chat/typing', { channel: s.open });
});

document.addEventListener('shown.bs.offcanvas', (e) => { if (s && e.target === s.panel) markRead(); });
document.addEventListener('visibilitychange', () => { if (s) { poll(); markRead(); } });
setInterval(() => (!connected() || Date.now() - lastPoll > SAFETY) && poll(), POLL);
document.addEventListener('realtime:changed', (e) => {
    if (!e.detail.length || e.detail.some((kind) => ['Message', 'Chat'].includes(kind))) poll();
});
