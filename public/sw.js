/*
 * Service Worker von EduKSX-Portal. Auf dem Gerät liegt nur die Seite «Keine Verbindung», nie eine Seite mit
 * Personendaten (KONZEPT-PORTAL.md). Push kommt ohne Inhalt: Der Text ist immer derselbe, in der
 * zuletzt auf diesem Gerät gewählten Sprache.
 */
const SPEICHER = 'portal-ohne-netz-1';
const DATEIEN = ['/offline', '/fehler.css', '/favicon.svg'];

self.addEventListener('install', (e) => {
    e.waitUntil(
        caches
            .open(SPEICHER)
            .then((c) => c.addAll(DATEIEN))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches
            .keys()
            .then((namen) =>
                Promise.all(
                    namen
                        .filter((n) => n !== SPEICHER)
                        .map((n) => caches.delete(n)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (e) => {
    const { request } = e;
    if (request.method !== 'GET') {
        return;
    }
    if (request.mode === 'navigate') {
        e.respondWith(fetch(request).catch(() => caches.match('/offline')));
        return;
    }
    const url = new URL(request.url);
    if (url.origin === self.location.origin && DATEIEN.includes(url.pathname)) {
        e.respondWith(fetch(request).catch(() => caches.match(url.pathname)));
    }
});

const pushtext = () =>
    caches
        .match('/push-text')
        .then((a) => a.json())
        .catch(() => ({
            text: 'Es gibt etwas Neues von der Schule.',
            sprache: 'de-CH',
        }));

self.addEventListener('push', (e) => {
    e.waitUntil(
        pushtext().then(({ text, sprache }) =>
            self.registration.showNotification('EduKSX-Portal', {
                body: text,
                icon: '/icons/portal-192.png',
                badge: '/icons/portal-192.png',
                tag: 'portal',
                renotify: true,
                lang: sprache,
            }),
        ),
    );
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    e.waitUntil(
        self.clients.matchAll({ type: 'window' }).then((fenster) => {
            const offen = fenster[0];
            return offen
                ? offen.focus().then((f) => f.navigate('/mitteilungen'))
                : self.clients.openWindow('/mitteilungen');
        }),
    );
});
