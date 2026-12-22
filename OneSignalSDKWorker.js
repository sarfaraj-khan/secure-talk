importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");

// Secure Talk PWA: sirf static icons/manifest cache honge.
// PHP pages, API aur chat data kabhi cache nahi hoga, koi background polling nahi.
var ST_CACHE = 'secure-talk-static-v1';
var ST_STATIC = ['manifest.json', 'icons/icon-192.png', 'icons/icon-512.png', 'favicon.ico'];

self.addEventListener('install', function(e) {
    e.waitUntil(caches.open(ST_CACHE).then(function(c) { return c.addAll(ST_STATIC); }).catch(function(){}));
    self.skipWaiting();
});
self.addEventListener('activate', function(e) {
    e.waitUntil(caches.keys().then(function(keys) {
        return Promise.all(keys.map(function(k) { return k !== ST_CACHE ? caches.delete(k) : null; }));
    }));
});
self.addEventListener('fetch', function(e) {
    var url = new URL(e.request.url);
    var isStatic = ST_STATIC.some(function(p) { return url.pathname.endsWith(p); });
    if (e.request.method !== 'GET' || !isStatic) return;
    e.respondWith(caches.match(e.request).then(function(hit) { return hit || fetch(e.request); }));
});
