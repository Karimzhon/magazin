import { drawBarcode } from './barcode';
import { describeProduct, formatMoney } from './format';

const FONT = "'Golos Text Variable', 'Segoe UI', Arial, sans-serif";
const BLACK_LIMIT = 140;

/**
 * Canvas не ждёт шрифт сам и без этого рисует запасным.
 */
export function loadLabelFont() {
    return document.fonts.load(`700 20px ${FONT}`, 'Чехол iPhone 2500 ₸').catch(() => {});
}

/**
 * Делит название на строки по ширине этикетки. Лишнее обрывается многоточием.
 */
function splitLines(context, text, maxWidth, maxLines) {
    const lines = [];
    let line = '';

    text.split(' ').forEach((word) => {
        const longerLine = line ? `${line} ${word}` : word;

        if (line && context.measureText(longerLine).width > maxWidth) {
            lines.push(line);
            line = word;
        } else {
            line = longerLine;
        }
    });

    lines.push(line);

    if (lines.length > maxLines) {
        lines.length = maxLines;
        lines[maxLines - 1] = `${lines[maxLines - 1]}…`;
    }

    return lines.map((item) => fitText(context, item, maxWidth));
}

function fitText(context, text, maxWidth) {
    let result = text;

    while (result.length > 1 && context.measureText(result).width > maxWidth) {
        result = `${result.slice(0, -2)}…`;
    }

    return result;
}

function setFont(context, size, weight) {
    context.font = `${weight} ${Math.round(size)}px ${FONT}`;
}

/**
 * Цену и цифры штрихкода обрезать нельзя, поэтому они уменьшаются до ширины.
 */
function drawWholeText(context, text, { center, top, maxWidth, size, weight }) {
    setFont(context, size, weight);

    const { width } = context.measureText(text);
    const scale = Math.min(1, maxWidth / width);

    setFont(context, Math.floor(size * scale), weight);
    context.fillText(text, center, top + (size * (1 - scale)) / 2);
}

/**
 * Термопринтер умеет только чёрное и белое: серые края букв
 * без этого напечатались бы кляксами.
 */
function makeBlackAndWhite(context, width, height) {
    const image = context.getImageData(0, 0, width, height);
    const { data } = image;

    for (let index = 0; index < data.length; index += 4) {
        const brightness = data[index] * 0.299 + data[index + 1] * 0.587 + data[index + 2] * 0.114;
        const color = brightness < BLACK_LIMIT ? 0 : 255;

        data[index] = color;
        data[index + 1] = color;
        data[index + 2] = color;
        data[index + 3] = 255;
    }

    context.putImageData(image, 0, 0);
}

/**
 * Этикетка товара: название, цена и штрихкод. Размеры — в точках принтера.
 *
 * Возвращает canvas и признак, поместился ли штрихкод.
 */
export function drawLabel(product, width, height) {
    const canvas = document.createElement('canvas');

    canvas.width = width;
    canvas.height = height;

    const context = canvas.getContext('2d', { willReadFrequently: true });
    const padding = Math.round(Math.min(width, height) * 0.06);
    const contentWidth = width - padding * 2;

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, width, height);
    context.fillStyle = '#000000';
    context.textAlign = 'center';
    context.textBaseline = 'top';

    // Узкая лента: текст слева, штрихкод справа.
    const isStrip = width / height > 2.4;
    const hasBarcode = Boolean(product.barcode);
    const textWidth = isStrip && hasBarcode ? Math.round(contentWidth * 0.46) : contentWidth;
    const textCenter = padding + textWidth / 2;

    const nameSize = height * (isStrip ? 0.21 : 0.115);
    const priceSize = height * (isStrip ? 0.32 : 0.2);
    const codeSize = height * (isStrip ? 0.17 : 0.095);
    const name = [product.name, describeProduct(product)].filter(Boolean).join(', ');

    let top = padding;

    setFont(context, nameSize, 600);
    splitLines(context, name, textWidth, 2).forEach((line) => {
        context.fillText(line, textCenter, top);
        top += nameSize * 1.12;
    });

    top += height * 0.02;
    drawWholeText(context, formatMoney(product.sale_price), {
        center: textCenter,
        top,
        maxWidth: textWidth,
        size: priceSize,
        weight: 700,
    });
    top += priceSize * 1.12;

    let isBarcodeDrawn = false;

    if (hasBarcode) {
        const barcodeTop = isStrip ? padding : top;
        const barcodeHeight = Math.round(height - padding - codeSize * 1.15 - barcodeTop);
        const barcodeWidth = isStrip ? contentWidth - textWidth - padding * 2 : contentWidth;
        const barcode = drawBarcode(product.barcode, barcodeWidth, barcodeHeight);

        if (barcode) {
            const areaLeft = isStrip ? padding * 3 + textWidth : padding;
            const left = Math.round(areaLeft + (barcodeWidth - barcode.width) / 2);

            context.drawImage(barcode, left, Math.round(barcodeTop));
            drawWholeText(context, product.barcode, {
                center: areaLeft + barcodeWidth / 2,
                top: barcodeTop + barcodeHeight + codeSize * 0.1,
                maxWidth: barcodeWidth,
                size: codeSize,
                weight: 500,
            });
            isBarcodeDrawn = true;
        }
    }

    makeBlackAndWhite(context, width, height);

    return { canvas, isBarcodeDrawn };
}
