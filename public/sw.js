const STATIC_CACHE = 'moneyapp-static-v1';
const OFFLINE_URL = '/offline';
const STATIC_PREFIXES = ['/assets/build/', '/assets/fonts/', '/assets/icons/'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll([OFFLINE_URL]))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Chỉ cache tài nguyên tĩnh (CSS/JS/Fonts/Icons). Không bao giờ cache dữ liệu tài chính hay chứng từ.
    const isStaticAsset = STATIC_PREFIXES.some((prefix) => url.pathname.startsWith(prefix));
    if (isStaticAsset) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(req).then((res) => {
                    if (res.ok && res.type === 'basic') {
                        const clone = res.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(req, clone));
                    }
                    return res;
                });
            })
        );
        return;
    }

    // Với navigation request (HTML): luôn đi mạng (network-only), chỉ fallback sang /offline khi mất mạng.
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
    }
});
