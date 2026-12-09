// Offline mode is temporarily disabled for incident isolation.
// Existing registrations update to this worker and stop intercepting requests.
self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.registration.unregister());
});
