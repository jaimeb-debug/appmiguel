/* Service worker de App Miguel: muestra los avisos de paseo. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));

async function hash(s){
  const b = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(s));
  return [...new Uint8Array(b)].map(x => x.toString(16).padStart(2, '0')).join('');
}

self.addEventListener('push', e => {
  e.waitUntil((async () => {
    let title = '🐕 Toca sacar al perro', body = 'En unos minutos hay paseo.';
    try {
      const sub = await self.registration.pushManager.getSubscription();
      if (sub){
        const r = await fetch('api.php?action=aviso&ep=' + await hash(sub.endpoint), {cache: 'no-store'});
        const j = await r.json();
        if (j && j.title){ title = j.title; body = j.body || ''; }
      }
    } catch {}
    await self.registration.showNotification(title, {
      body, icon: 'icon-192.png', badge: 'icon-192.png', tag: 'paseo', renotify: true,
      vibrate: [200, 100, 200], requireInteraction: true
    });
  })());
});

self.addEventListener('notificationclick', e => {
  e.notification.close();
  e.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then(cs => {
    for (const c of cs) if ('focus' in c) return c.focus();
    return self.clients.openWindow('./');
  }));
});
