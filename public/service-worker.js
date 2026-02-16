// Service Worker for Pharmacy Management System (PMS)
const CACHE_NAME = 'pms-cache-v3';
const urlsToCache = [
    '/manifest.json'
];

// Install event - cache resources
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                return cache.addAll(urlsToCache);
            })
            .catch((error) => {
                console.error('Cache failed:', error);
            })
    );
    self.skipWaiting();
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
    return self.clients.claim();
});

const bypassCachePaths = [
    '/cart',
    '/checkout',
    '/payment',
    '/admin',
    '/customer',
    '/login',
    '/logout',
];

function shouldBypassCache(url) {
    const path = url.pathname || '';
    return bypassCachePaths.some((prefix) => path.startsWith(prefix));
}

// Fetch event - serve from cache, fallback to network
self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (shouldBypassCache(url)) {
        event.respondWith(fetch(request, { cache: 'no-store' }));
        return;
    }

    const acceptHeader = request.headers.get('accept') || '';
    const isDocumentRequest = request.mode === 'navigate' || acceptHeader.includes('text/html');

    if (isDocumentRequest) {
        event.respondWith(
            fetch(request).catch(() => caches.match('/'))
        );
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }

            return fetch(request).then((response) => {
                if (!response || response.status !== 200) {
                    return response;
                }
                const responseClone = response.clone();
                caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
                return response;
            });
        })
    );
});
















