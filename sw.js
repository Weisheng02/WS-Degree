const CACHE_NAME = 'academic-portal-v1';
const ASSETS_TO_CACHE = [
  '/ws/public/',
  '/ws/public/dashboard.php',
  '/ws/public/courses.php',
  '/ws/public/assignments.php',
  '/ws/public/learning_records.php',
  '/ws/public/assets/css/style.css',
  '/ws/public/assets/js/modal-form.js',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js'
];

// 安装 Service Worker - 缓存资源
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      return cache.addAll(ASSETS_TO_CACHE).catch(err => {
        console.log('缓存资源失败:', err);
      });
    })
  );
  self.skipWaiting();
});

// 激活 Service Worker - 清理旧缓存
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// 拦截请求 - 网络优先策略
self.addEventListener('fetch', event => {
  const { request } = event;
  const { method, url } = request;

  // 只缓存 GET 请求
  if (method !== 'GET') {
    return;
  }

  // 跳过某些请求（如 XHR、WebSocket 等）
  if (url.includes('/api/') || url.includes('.php')) {
    // PHP 页面：先网络后缓存
    event.respondWith(
      fetch(request)
        .then(response => {
          // 缓存成功的响应
          if (response.ok) {
            const responseClone = response.clone();
            caches.open(CACHE_NAME).then(cache => {
              cache.put(request, responseClone);
            });
          }
          return response;
        })
        .catch(() => {
          // 网络失败，使用缓存
          return caches.match(request).then(response => {
            return response || new Response('离线 - 页面不可用', {
              status: 503,
              statusText: 'Service Unavailable',
              headers: new Headers({
                'Content-Type': 'text/plain'
              })
            });
          });
        })
    );
  } else {
    // 静态资源：先缓存后网络
    event.respondWith(
      caches.match(request).then(response => {
        return response || fetch(request).then(networkResponse => {
          if (!networkResponse || networkResponse.status !== 200) {
            return networkResponse;
          }
          const responseClone = networkResponse.clone();
          caches.open(CACHE_NAME).then(cache => {
            cache.put(request, responseClone);
          });
          return networkResponse;
        });
      }).catch(() => {
        return new Response('离线模式', {
          status: 503,
          statusText: 'Service Unavailable'
        });
      })
    );
  }
});

// 后台同步（可选）
self.addEventListener('sync', event => {
  if (event.tag === 'sync-data') {
    event.waitUntil(
      fetch('/ws/public/api/sync.php')
        .then(response => response.json())
        .catch(err => console.log('同步失败:', err))
    );
  }
});

// 推送通知（可选）
self.addEventListener('push', event => {
  const options = {
    body: event.data ? event.data.text() : '新消息',
    icon: '/ws/public/assets/icon-192x192.png',
    badge: '/ws/public/assets/badge-72x72.png',
    tag: 'notification',
    requireInteraction: false
  };

  event.waitUntil(
    self.registration.showNotification('学术门户', options)
  );
});
