import JsBarcode from 'jsbarcode';

/**
 * EAN-13 читают все сканеры, для остальных кодов подходит Code 128.
 */
function getFormat(code) {
    return isEan13(code) ? 'EAN13' : 'CODE128';
}

function getCheckDigit(digits) {
    const sum = Array.from(digits).reduce((total, digit, index) => {
        return total + Number(digit) * (index % 2 === 0 ? 1 : 3);
    }, 0);

    return (10 - (sum % 10)) % 10;
}

function isEan13(code) {
    return /^\d{13}$/.test(code) && getCheckDigit(code.slice(0, 12)) === Number(code[12]);
}

/**
 * Рисует полоски так, чтобы они поместились в ширину.
 * Возвращает null, если код слишком длинный или в нём недопустимые символы.
 */
export function drawBarcode(code, maxWidth, height) {
    const canvas = document.createElement('canvas');

    // Ширина полоски — целое число точек, иначе сканер её не прочитает.
    for (let barWidth = 4; barWidth >= 1; barWidth -= 1) {
        try {
            JsBarcode(canvas, code, {
                format: getFormat(code),
                width: barWidth,
                height,
                margin: 0,
                displayValue: false,
                flat: true,
            });
        } catch {
            return null;
        }

        if (canvas.width <= maxWidth) {
            return canvas;
        }
    }

    return null;
}
