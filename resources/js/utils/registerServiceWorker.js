/**
 * Подключает public/sw.js. При разработке не нужен: он сохранял бы старые файлы.
 */
export function registerServiceWorker() {
    const isSupported = 'serviceWorker' in navigator;

    if (!isSupported || import.meta.env.DEV) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Без него система работает как обычный сайт.
        });
    });
}
