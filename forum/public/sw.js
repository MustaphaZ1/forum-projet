const CACHE_NAME = 'forum-resu-v3'; // Changé en v3

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    // On supprime tous les anciens caches pour repartir à zéro
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    return caches.delete(cacheName);
                })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    // ORDRE STRICT : Si c'est une page HTML (.php) ou une navigation, ON NE TOOUCHE A RIEN.
    if (event.request.mode === 'navigate' || event.request.url.includes('.php') || event.request.method !== 'GET') {
        return; 
    }
    
    // Pour les autres fichiers (CSS, JS, images), on laisse le navigateur faire son travail normalement.
    // On ne met rien en cache pour l'instant, on veut juste que les erreurs disparaissent.
});