// Service Worker for PWA
const CACHE_NAME = 'point-pelanggaran-v1.0.0';
const urlsToCache = [
  '/',
  '/?page=auth/login',
  '/public/css/style.css',
  '/public/js/app.js',
  '/public/img/logo.png',
  '/public/img/icon-192x192.png',
  '/public/img/icon-512x512.png',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
];

// Install event
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Opened cache');
        return cache.addAll(urlsToCache);
      })
      .then(() => self.skipWaiting())
  );
});

// Activate event
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            console.log('Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch event
self.addEventListener('fetch', event => {
  // Skip non-GET requests
  if (event.request.method !== 'GET') return;

  // Skip Chrome extensions
  if (event.request.url.indexOf('chrome-extension') !== -1) return;

  event.respondWith(
    caches.match(event.request)
      .then(response => {
        // Cache hit - return response
        if (response) {
          return response;
        }

        // Clone the request
        const fetchRequest = event.request.clone();

        return fetch(fetchRequest)
          .then(response => {
            // Check if valid response
            if (!response || response.status !== 200 || response.type !== 'basic') {
              return response;
            }

            // Clone the response
            const responseToCache = response.clone();

            caches.open(CACHE_NAME)
              .then(cache => {
                // Cache new response
                cache.put(event.request, responseToCache);
              });

            return response;
          })
          .catch(error => {
            console.log('Fetch failed:', error);
            // Return offline page or cached data
            if (event.request.headers.get('accept').includes('text/html')) {
              return caches.match('/?page=offline');
            }
          });
      })
  );
});

// Background sync for offline data
self.addEventListener('sync', event => {
  if (event.tag === 'sync-pelanggaran') {
    event.waitUntil(syncPelanggaran());
  }
});

// Push notifications
self.addEventListener('push', event => {
  const options = {
    body: event.data ? event.data.text() : 'Notifikasi dari sistem',
    icon: '/public/img/icon-192x192.png',
    badge: '/public/img/badge-72x72.png',
    vibrate: [100, 50, 100],
    data: {
      dateOfArrival: Date.now(),
      primaryKey: 1
    },
    actions: [
      {
        action: 'explore',
        title: 'Buka Aplikasi',
        icon: '/public/img/checkmark.png'
      },
      {
        action: 'close',
        title: 'Tutup',
        icon: '/public/img/xmark.png'
      }
    ]
  };

  event.waitUntil(
    self.registration.showNotification('Sistem Point Pelanggaran', options)
  );
});

// Notification click event
self.addEventListener('notificationclick', event => {
  console.log('Notification click received.', event.notification.data);
  event.notification.close();

  if (event.action === 'explore') {
    event.waitUntil(
      clients.openWindow('/?page=admin/dashboard')
    );
  } else if (event.action === 'close') {
    // Do nothing
  } else {
    event.waitUntil(
      clients.openWindow('/')
    );
  }
});

// Function to sync offline data
function syncPelanggaran() {
  return new Promise((resolve, reject) => {
    // Get offline data from IndexedDB
    const request = indexedDB.open('PointPelanggaranDB', 1);

    request.onsuccess = function(event) {
      const db = event.target.result;
      const transaction = db.transaction(['pelanggaran'], 'readonly');
      const store = transaction.objectStore('pelanggaran');
      const getAllRequest = store.getAll();

      getAllRequest.onsuccess = function() {
        const pelanggaranData = getAllRequest.result;
        
        // Send data to server
        pelanggaranData.forEach(data => {
          fetch('/api/pelanggaran/sync', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
          })
          .then(response => {
            if (response.ok) {
              // Remove from IndexedDB after successful sync
              const deleteTransaction = db.transaction(['pelanggaran'], 'readwrite');
              const deleteStore = deleteTransaction.objectStore('pelanggaran');
              deleteStore.delete(data.id);
            }
          });
        });

        resolve();
      };
    };

    request.onerror = function(event) {
      console.error('IndexedDB error:', event.target.error);
      reject();
    };
  });
}