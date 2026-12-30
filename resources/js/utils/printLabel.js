/**
 * Печатает этикетку через обычный драйвер принтера: каждая копия — отдельная страница.
 */
export async function printLabelWithDriver(canvas, size, quantity) {
    const frame = document.createElement('iframe');

    frame.title = 'Этикетка для печати';
    frame.style.cssText = 'position: fixed; right: 100%; bottom: 100%; border: 0;';
    document.body.append(frame);

    const frameDocument = frame.contentDocument;
    const style = frameDocument.createElement('style');

    style.textContent = `
        @page {
            size: ${size.width}mm ${size.height}mm;
            margin: 0;
        }

        body {
            margin: 0;
        }

        img {
            display: block;
            width: ${size.width}mm;
            height: ${size.height}mm;
            break-inside: avoid;
            image-rendering: pixelated;
        }

        img + img {
            break-before: page;
        }
    `;
    frameDocument.head.append(style);

    const images = Array.from({ length: quantity }, () => {
        const image = frameDocument.createElement('img');

        image.src = canvas.toDataURL('image/png');
        frameDocument.body.append(image);

        return image.decode();
    });

    await Promise.all(images);

    frame.contentWindow.addEventListener('afterprint', () => frame.remove());
    frame.contentWindow.focus();
    frame.contentWindow.print();
}

/**
 * Сохраняет этикетку картинкой, чтобы напечатать её из приложения NIIMBOT.
 */
export function downloadLabel(canvas, fileName) {
    const link = document.createElement('a');

    link.href = canvas.toDataURL('image/png');
    link.download = `${fileName.replace(/[\\/:*?"<>|]/g, ' ')}.png`;
    link.click();
}
