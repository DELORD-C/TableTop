// Service worker (copied to public/sw.js by webpack.config.js): shows Web Push notifications sent by App\Service\PushNotifier.
self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : { title: 'TableTop', body: '' };
    event.waitUntil((async () => {
        // A focused page already shows its own banner (assets/js/fight.js)
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        if (windows.some(w => w.focused)) return;
        await self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/pwa/web-app-manifest-192x192.png',
            badge: '/pwa/favicon-96x96.png',
            tag: data.tag || 'tabletop-turn', // one notification per conversation, replaced by the next message
            renotify: true,
            vibrate: [200, 100, 200],
            data: { url: data.url || '/' },
        });
    })());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/', self.location.origin).href;
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const open = windows.find(w => w.url.startsWith(self.location.origin));
        if (open) {
            await open.focus();
            return open.navigate(url);
        }
        return self.clients.openWindow(url);
    })());
});
