// Viva Trends POS — Service Worker (offline caching)
const CACHE_NAME = 'viva-pos-v1';
const STATIC_ASSETS = [
    '/',
    '/assets/css/app.css',
    '/assets/js/app.js',
    '/assets/js/pos.js',
    '/assets/js/orders.js',
    '/assets/js/clients.js',
    '/assets/js/staff.js',
    '/assets/js/services.js',
    '/assets/js/expenses.js',
    '/assets/js/reports.js',
    '/assets/js/settings.js',
    '/assets/img/logo.svg',
];

// Install — cache static assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS).catch(() => {});
        })
    );
    self.skipWaiting();
});

// Activate — clean old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
            );
        })
    );
    self.clients.claim();
});

// Fetch — network first, fall back to cache for static assets
self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // Don't cache API calls or POST requests
    if (event.request.method !== 'GET' || url.search.includes('page=api')) {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                // Cache successful responses for static assets
                if (response.ok && STATIC_ASSETS.some(a => url.pathname === a)) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            })
            .catch(() => {
                return caches.match(event.request);
            })
    );
});
