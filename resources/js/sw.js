// resources/js/sw.js
// Custom Service Worker — combina Workbox (precache) + Web Push Notifications

import { precacheAndRoute, cleanupOutdatedCaches } from 'workbox-precaching';
import { clientsClaim, skipWaiting } from 'workbox-core';

// ─── Workbox Precache (Vite PWA injectará el manifest aquí) ────────────────
skipWaiting();
clientsClaim();
precacheAndRoute(self.__WB_MANIFEST || []);
cleanupOutdatedCaches();

// ─── Web Push Notifications ────────────────────────────────────────────────

self.addEventListener('push', function (event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    const data = event.data ? event.data.json() : {};

    const title   = data.title  || 'Nueva Notificación';
    const options = {
        body : data.body   || data.message || '',
        icon : data.icon   || '/pwa-192x192.png',
        badge: '/pwa-192x192.png',
        tag  : data.tag    || 'inventory-notification',
        data : {
            url: data.action_url || data.url || '/',
        },
        vibrate: [200, 100, 200],
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const urlToOpen = event.notification.data.url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            // Si ya hay una pestaña abierta apuntando a esa URL, enfócala
            for (const client of windowClients) {
                if (client.url === urlToOpen && 'focus' in client) {
                    return client.focus();
                }
            }
            // Si no, abre una nueva pestaña
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});
