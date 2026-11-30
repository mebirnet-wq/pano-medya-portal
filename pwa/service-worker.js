const CACHE_NAME = 'pano-medya-portal-v0.1.0';
self.addEventListener('install', event => { self.skipWaiting(); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.includes('/wp-admin/') || url.pathname.includes('/wp-login.php')) return;
  event.respondWith(fetch(event.request).catch(() => caches.match(event.request)));
});