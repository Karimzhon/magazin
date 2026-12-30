/**
 * Делает систему приложением: быстрее открывает её и показывает
 * понятную страницу, если сервер не запущен.
 *
 * Товары, продажи и деньги здесь не сохраняются никогда:
 * остатки и касса всегда приходят свежими с сервера.
 */
const PAGE_CACHE = 'page-v1';
const BUILD_CACHE = 'build-v1';
const OFFLINE_PAGE = '/offline.html';

// Файлы прошлых версий постепенно вытесняются новыми.
const MAX_BUILD_FILES = 30;

self.addEventListener('install', (event) => {
    event.waitUntil(saveOfflinePage());
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(deleteOldCaches());
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    const isOurFile = request.method === 'GET' && url.origin === self.location.origin;

    if (!isOurFile) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(openPage(request));

        return;
    }

    // В имени этих файлов есть хеш содержимого, поэтому они не устаревают.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(openBuildFile(request));
    }
});

async function saveOfflinePage() {
    const cache = await caches.open(PAGE_CACHE);

    await cache.add(new Request(OFFLINE_PAGE, { cache: 'reload' }));
}

async function deleteOldCaches() {
    const names = await caches.keys();
    const oldNames = names.filter((name) => ![PAGE_CACHE, BUILD_CACHE].includes(name));

    await Promise.all(oldNames.map((name) => caches.delete(name)));
}

async function openPage(request) {
    try {
        return await fetch(request);
    } catch {
        return caches.match(OFFLINE_PAGE);
    }
}

async function openBuildFile(request) {
    const cache = await caches.open(BUILD_CACHE);
    const savedFile = await cache.match(request);

    if (savedFile) {
        return savedFile;
    }

    const response = await fetch(request);

    if (response.status === 200) {
        await cache.put(request, response.clone());
        await deleteExtraFiles(cache);
    }

    return response;
}

async function deleteExtraFiles(cache) {
    const requests = await cache.keys();
    const extraRequests = requests.slice(0, Math.max(requests.length - MAX_BUILD_FILES, 0));

    await Promise.all(extraRequests.map((request) => cache.delete(request)));
}
