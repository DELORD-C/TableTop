import { post } from './api';

// Web Push: registers public/sw.js and sends the subscription to /api/push/subscribe.
// The permission prompt only opens from a click (.push-enable button), as browsers require.
const vapidKey = () => document.querySelector('meta[name="vapid-key"]')?.content;
const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js');
}

async function subscribe() {
    const registration = await navigator.serviceWorker.ready;
    const subscription = await registration.pushManager.getSubscription()
        ?? await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64ToBytes(vapidKey()) });
    const { endpoint, keys } = subscription.toJSON();
    await post('/api/push/subscribe', { endpoint, p256dh: keys.p256dh, auth: keys.auth });
    sessionStorage.setItem('push-subscribed', '1');
}

function base64ToBytes(base64) {
    const padded = (base64 + '='.repeat((4 - base64.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), c => c.charCodeAt(0));
}

document.addEventListener('turbo:load', async () => {
    // Turbo restores cached snapshots with the buttons as they were left: reset them on every load
    document.querySelectorAll('.push-enable').forEach(b => b.hidden = true);
    if (!vapidKey()) return;

    if (!supported) {
        // iOS only offers push to apps added to the home screen
        const ios = /iPad|iPhone|iPod/.test(navigator.userAgent);
        if (ios && !navigator.standalone) document.querySelector('.push-ios-hint')?.removeAttribute('hidden');
        return;
    }

    if (Notification.permission === 'granted') {
        // keep the server in sync (new device, expired subscription, other account on this device)
        if (!sessionStorage.getItem('push-subscribed')) subscribe().catch(console.warn);
        return;
    }

    if (Notification.permission === 'default') {
        // iOS home-screen apps can report 'default' while already subscribed
        const registration = await navigator.serviceWorker.ready;
        if (await registration.pushManager.getSubscription()) return;
        for (const button of document.querySelectorAll('.push-enable')) {
            button.hidden = false;
            button.addEventListener('click', async () => {
                if (await Notification.requestPermission() === 'granted') {
                    await subscribe().catch(console.warn);
                }
                document.querySelectorAll('.push-enable').forEach(b => b.hidden = true);
            }, { once: true });
        }
    }
});
