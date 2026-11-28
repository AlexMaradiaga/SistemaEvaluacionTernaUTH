const offlinePage = '/sin-conexion.html'
const cacheName = 'terna-uth-offline-v1'

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.add(offlinePage)).then(() => self.skipWaiting()))
})

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(names =>
        Promise.all(names.filter(name => name.startsWith('terna-uth-offline-') && name !== cacheName).map(name => caches.delete(name))),
    ).then(() => self.clients.claim()))
})

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate') return
    if (new URL(event.request.url).origin !== self.location.origin) return
    event.respondWith(fetch(event.request).catch(() => caches.match(offlinePage)))
})
