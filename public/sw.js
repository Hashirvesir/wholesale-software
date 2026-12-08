const CACHE_NAME = 'wholesale-offline-v4';
const STATIC_ASSETS = [
    '/offline',
    '/manifest.json',
    '/invenco.png',
    '/favicon.ico',
];

// 1. Install event: pre-cache only lightweight static shell assets (never flood the server with heavy routes)
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            for (const asset of STATIC_ASSETS) {
                try {
                    const res = await fetch(asset, { cache: 'no-store' });
                    if (res && res.status === 200 && !res.redirected) {
                        const resUrl = new URL(res.url);
                        if (!resUrl.pathname.startsWith('/login')) {
                            await cache.put(asset, res);
                        }
                    }
                } catch (err) {
                    // Non-fatal warning
                }
            }
        }).then(() => self.skipWaiting())
    );
});

// 2. Activate event: purge all outdated caches and take control immediately
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// 3. Fetch event
self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Only handle GET requests on same origin or http/https
    if (request.method !== 'GET') {
        return;
    }
    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    // Never intercept third-party analytics/trackers
    if (
        url.hostname.includes('cloudflareinsights.com') ||
        url.hostname.includes('google-analytics.com') ||
        url.hostname.includes('googletagmanager.com')
    ) {
        return;
    }

    // Never intercept auth, healthcheck, MCP, or offline API endpoints
    if (
        url.searchParams.has('_sw_bypass') ||
        url.pathname.startsWith('/api/offline/') ||
        url.pathname === '/mcp' ||
        url.pathname.startsWith('/mcp/') ||
        url.pathname === '/up' ||
        url.pathname === '/login' ||
        url.pathname === '/logout' ||
        url.pathname === '/register' ||
        url.pathname.startsWith('/password')
    ) {
        return;
    }

    // Navigation requests (HTML pages): Network-First, never cache redirects or /login
    if (request.mode === 'navigate' || request.destination === 'document') {
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200 && !networkResponse.redirected) {
                        const resUrl = new URL(networkResponse.url);
                        if (!resUrl.pathname.startsWith('/login')) {
                            const copy = networkResponse.clone();
                            caches.open(CACHE_NAME).then((cache) => {
                                cache.put(request, copy).catch(() => {});
                            });
                        }
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    const cachedResponse = await caches.match(request);
                    if (cachedResponse) {
                        return cachedResponse;
                    }

                    const cleanMatch = await caches.match(url.pathname);
                    if (cleanMatch) {
                        return cleanMatch;
                    }

                    const offlineFallback = await caches.match('/offline');
                    return offlineFallback || new Response('Offline - No connection available.', {
                        status: 503,
                        headers: { 'Content-Type': 'text/plain' }
                    });
                })
        );
        return;
    }

    // Unhashed local JS/CSS scripts (/js/*): Network-First with timeout safety so slow client links never hang forever
    if (url.origin === self.location.origin && url.pathname.startsWith('/js/')) {
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, copy).catch(() => {});
                        });
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    return cached || new Response('', { status: 408, statusText: 'Offline' });
                })
        );
        return;
    }

    // Fingerprinted Vite assets (/build/*), fonts, images: Stale-While-Revalidate
    if (
        url.pathname.startsWith('/build/') ||
        request.destination === 'font' ||
        request.destination === 'image' ||
        request.destination === 'style' ||
        request.destination === 'script'
    ) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const networkFetch = fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            const copy = networkResponse.clone();
                            caches.open(CACHE_NAME).then((cache) => {
                                cache.put(request, copy).catch(() => {});
                            });
                        }
                        return networkResponse;
                    })
                    .catch(() => {
                        if (cachedResponse) {
                            return cachedResponse;
                        }
                        return new Response('', { status: 408, statusText: 'Blocked or Offline' });
                    });

                return cachedResponse || networkFetch;
            })
        );
        return;
    }
});

// 4. Message listener: allow app logout to purge cached authenticated HTML pages
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'CLEAR_PAGE_CACHE') {
        caches.open(CACHE_NAME).then(async (cache) => {
            const keys = await cache.keys();
            for (const req of keys) {
                const reqUrl = new URL(req.url);
                if (!reqUrl.pathname.startsWith('/build/') && !STATIC_ASSETS.includes(reqUrl.pathname)) {
                    await cache.delete(req);
                }
            }
        });
    }
});