// Instant "the game changed" signal from Pusher Channels (App\Service\Realtime), raw websocket protocol 7:
// https://pusher.com/docs/channels/library_auth_reference/pusher-websockets-protocol/
// Fires "realtime:changed" on document with the kinds changed (Combatant, Message, Chat...);
// live.js and chat.js fetch the fresh state themselves and poll slowly while connected() is true.
let socket = null;
let config = null;
let retry = 1000;

export function connected() {
    return socket?.readyState === WebSocket.OPEN && socket.subscribed;
}

function connect() {
    const meta = document.querySelector('meta[name="realtime"]');
    const next = meta ? JSON.parse(meta.content) : null;
    if (JSON.stringify(next) === JSON.stringify(config) && socket) return; // same game: keep the socket across pages
    config = next;
    socket?.close();
    socket = null;
    if (!config) return;

    const ws = new WebSocket(`wss://ws-${config.cluster}.pusher.com/app/${config.key}?protocol=7&client=tabletop&version=1.0`);
    socket = ws;
    ws.onmessage = (e) => {
        const msg = JSON.parse(e.data);
        if (msg.event === 'pusher:connection_established') {
            ws.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel: config.channel } }));
        } else if (msg.event === 'pusher_internal:subscription_succeeded') {
            ws.subscribed = true;
            retry = 1000;
            changed([]); // whatever happened while we were away
        } else if (msg.event === 'pusher:ping') {
            ws.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
        } else if (msg.event === 'changed') {
            changed(JSON.parse(msg.data).kinds);
        }
    };
    ws.onclose = () => {
        if (socket !== ws) return; // replaced on purpose
        socket = null;
        setTimeout(connect, retry); // the pages poll every 2 s again meanwhile
        retry = Math.min(retry * 2, 60000);
    };
}

// kinds = [] means "unknown": refresh everything
function changed(kinds) {
    document.dispatchEvent(new CustomEvent('realtime:changed', { detail: kinds }));
}

document.addEventListener('turbo:load', connect);
