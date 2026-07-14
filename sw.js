const CACHE_NAME = 'kage-beauty-v1';
const BASE = '/kage_ecommerce';

const PRECACHE_URLS = [
    `${BASE}/offline.html`,
    `${BASE}/assets/css/style.css`,
    `${BASE}/assets/js/offline.js`,
    `${BASE}/api/cart_count.php`,
    `${BASE}/assets/js/shade_finder.js`,
    `${BASE}/assets/js/product_gallery.js`,
    `${BASE}/manifest.json`,
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

function isStaticAsset(url) {
    return /\.(css|js|png|jpg|jpeg|webp|gif|svg|woff2?|ico)(\?|$)/i.test(url.pathname);
}

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    if (url.origin !== location.origin || !url.pathname.startsWith(BASE)) {
        return;
    }

    if (event.request.method !== 'GET') {
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(event.request).then((cached) => {
                if (cached) return cached;
                return fetch(event.request).then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response.ok) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
                }
                return response;
            })
            .catch(() =>
                caches.match(event.request).then(
                    (cached) => cached || caches.match(`${BASE}/offline.html`)
                )
            )
    );
});
