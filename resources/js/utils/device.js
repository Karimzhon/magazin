/**
 * Телефон или планшет: у них своя клавиатура и камера.
 */
export function isMobileDevice() {
    const isMobile = /Android|iPhone|iPad/i.test(navigator.userAgent);
    const isIpad = /Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1;

    return isMobile || isIpad;
}
