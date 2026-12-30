const MILLIMETERS_PER_INCH = 25.4;

// Ширина печатающей головки, если принтер не сообщил её сам.
const DEFAULT_HEAD_MM = {
    top: 48,
    left: 12,
};

const HEAD_TOLERANCE_MM = 4;

let client = null;
let libraryPromise = null;

/**
 * Bluetooth и USB браузер открывает только на localhost или по HTTPS.
 */
export function canUseNiimbot(connection) {
    return connection === 'bluetooth' ? 'bluetooth' in navigator : 'serial' in navigator;
}

/**
 * Библиотека нужна только для этикеток, поэтому загружается отдельно.
 */
export function loadNiimbot() {
    libraryPromise ??= import('@mmote/niimbluelib').catch(() => {
        libraryPromise = null;

        throw new Error('Модуль принтера не загрузился. Проверьте связь и попробуйте ещё раз.');
    });

    return libraryPromise;
}

function isCancelled(error) {
    return error.name === 'NotFoundError' && /cancel|selected by the user/i.test(error.message);
}

function describeConnectError(error) {
    if (error.name === 'NotFoundError') {
        return 'Bluetooth выключен. Включите его и попробуйте ещё раз.';
    }

    return 'Принтер не отвечает. Включите его, закройте приложение NIIMBOT на телефоне и попробуйте ещё раз.';
}

/**
 * Подключение сохраняется, чтобы не выбирать принтер для каждой этикетки.
 * Возвращает null, если окно выбора принтера закрыли.
 */
async function connect(library, connection) {
    const Client = connection === 'bluetooth' ? library.NiimbotBluetoothClient : library.NiimbotSerialClient;

    if (client instanceof Client && client.isConnected()) {
        return client;
    }

    try {
        await client?.disconnect();
        client = new Client();
        await client.connect();
    } catch (error) {
        client = null;

        if (isCancelled(error)) {
            return null;
        }

        throw new Error(describeConnectError(error));
    }

    return client;
}

/**
 * Размер рисунка в точках. Плотность печати у моделей разная, а головка
 * бывает на пару миллиметров уже этикетки: тогда рисунок ужимается под неё.
 */
function getImageSize(printer, model, size) {
    const dotsPerMillimeter = model.dpi / MILLIMETERS_PER_INCH;
    const headWidth = printer.getPrinterInfo().printheadWidth
        || Math.floor(DEFAULT_HEAD_MM[model.printDirection] * dotsPerMillimeter);
    const width = Math.round(size.width * dotsPerMillimeter);
    const height = Math.round(size.height * dotsPerMillimeter);

    // Маленькие модели печатают этикетку боком.
    const isSideways = model.printDirection === 'left';
    const extraDots = (isSideways ? height : width) - headWidth;

    if (extraDots > HEAD_TOLERANCE_MM * dotsPerMillimeter) {
        const limit = Math.round(headWidth / dotsPerMillimeter);
        const side = isSideways ? 'высотой' : 'шириной';

        throw new Error(`Этот принтер печатает этикетки ${side} до ${limit} мм. Выберите размер меньше.`);
    }

    if (isSideways) {
        return { width, height: Math.min(height, headWidth) };
    }

    return { width: Math.min(width, headWidth), height };
}

async function sendToPrinter(library, printer, taskName, model, image, quantity) {
    const { LabelType, PageColorType } = library;
    const hasGaps = model.paperTypes.includes(LabelType.WithGaps);

    const task = printer.protocol.newPrintTask(taskName, {
        totalPages: quantity,
        density: model.densityDefault,
        labelType: hasGaps ? LabelType.WithGaps : model.paperTypes[0],
        pageColor: PageColorType.SingleColor,
    });

    try {
        await task.printInit();
        await task.printPage(image, quantity);
        await task.waitForPageFinished();
        await task.waitForFinished();
    } catch (error) {
        console.error(error);

        throw new Error('Печать прервалась. Проверьте ленту, крышку и заряд принтера.');
    } finally {
        await printer.protocol.printEnd().catch(() => {});
    }
}

/**
 * Печатает на NIIMBOT без драйвера.
 *
 * size — размер этикетки в миллиметрах, draw получает размер в точках
 * и возвращает canvas. Результат false означает, что печать отменили.
 */
export async function printOnNiimbot(connection, size, quantity, draw) {
    const library = await loadNiimbot();
    const printer = await connect(library, connection);

    if (!printer) {
        return false;
    }

    const model = printer.getModelMetadata();
    const taskName = printer.getPrintTaskType();

    if (!model || !taskName) {
        throw new Error('Эта модель пока не поддерживается. Попробуйте печать через драйвер Windows.');
    }

    const { width, height } = getImageSize(printer, model, size);
    const image = library.ImageEncoder.encodeCanvas(
        draw(width, height),
        library.PageColorType.SingleColor,
        model.printDirection,
    );

    await sendToPrinter(library, printer, taskName, model, image, quantity);

    return true;
}
