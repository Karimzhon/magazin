let readerPromise = null;

/**
 * Распознавание весит около мегабайта, поэтому загружается
 * только при первом открытии сканера.
 */
async function loadReader() {
    const [{ prepareZXingModule, readBarcodes }, { default: wasmUrl }] = await Promise.all([
        import('zxing-wasm/reader'),
        import('zxing-wasm/reader/zxing_reader.wasm?url'),
    ]);

    await prepareZXingModule({
        overrides: {
            locateFile: () => wasmUrl,
        },
        fireImmediately: true,
    });

    return readBarcodes;
}

export function prepareBarcodeReader() {
    readerPromise ??= loadReader().catch((error) => {
        // Следующая попытка загрузит заново.
        readerPromise = null;

        throw error;
    });

    return readerPromise;
}

/**
 * Возвращает штрихкод с картинки или пустую строку. Картинка — File или ImageData.
 */
export async function readBarcode(image) {
    const readBarcodes = await prepareBarcodeReader();
    const [barcode] = await readBarcodes(image, {
        tryHarder: true,
        maxNumberOfSymbols: 1,
    });

    return barcode?.isValid ? barcode.text.trim() : '';
}
