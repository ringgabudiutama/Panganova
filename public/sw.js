/* Service worker PANGANOVA: aset statis disimpan, halaman selalu dari jaringan, cadangan offline.html */
const CACHE = 'panganova-v1';
const ASET = ['/offline.html', '/assets/css/app.css', '/assets/js/app.js', '/assets/js/qrcode.js', '/assets/img/logo.png', '/assets/img/nova-kepala.svg', '/assets/fonts/plus-jakarta-sans.woff2'];

self.addEventListener('install', (e) => { e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ASET)).then(() => self.skipWaiting())); });
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }
  if (new URL(req.url).pathname.startsWith('/assets/')) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      const copy = res.clone();
      if (res.ok) caches.open(CACHE).then((c) => c.put(req, copy));
      return res;
    })));
  }
});
