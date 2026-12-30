import { createApp } from 'vue';
import ReceiptPaper from '@/components/sales/ReceiptPaper.vue';
import receiptStyles from '@scss/receipt.scss?inline';

const MILLIMETERS_PER_PIXEL = 25.4 / 96;

function addStyles(frameDocument, css) {
    const style = frameDocument.createElement('style');

    style.textContent = css;
    frameDocument.head.append(style);
}

/**
 * Рисует чек внутри iframe. Так на него не влияют стили сайта,
 * а размер страницы для принтера можно задать точно.
 *
 * Возвращает функцию, которая убирает чек.
 */
export function renderReceipt(frame, sale, settings) {
    const frameDocument = frame.contentDocument;
    const root = frameDocument.createElement('div');

    frame.style.width = `${settings.receipt_width}mm`;
    frameDocument.head.replaceChildren();
    frameDocument.body.replaceChildren(root);
    addStyles(frameDocument, receiptStyles);

    const app = createApp(ReceiptPaper, { sale, settings });

    app.mount(root);

    // Высота по содержимому: иначе принтер протянет лишнюю ленту.
    const height = Math.ceil(root.offsetHeight * MILLIMETERS_PER_PIXEL) + 1;

    frame.style.height = `${height}mm`;
    addStyles(frameDocument, `@page { size: ${settings.receipt_width}mm ${height}mm; margin: 0; }`);

    return () => app.unmount();
}

export function printReceipt(sale, settings) {
    const frame = document.createElement('iframe');

    frame.title = 'Чек для печати';
    frame.style.cssText = 'position: fixed; right: 100%; bottom: 100%; border: 0;';
    document.body.append(frame);

    const removeReceipt = renderReceipt(frame, sale, settings);

    frame.contentWindow.addEventListener('afterprint', () => {
        removeReceipt();
        frame.remove();
    });

    frame.contentWindow.focus();
    frame.contentWindow.print();
}
