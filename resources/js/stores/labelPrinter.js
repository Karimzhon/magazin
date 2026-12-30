import { reactive } from 'vue';
import { isMobileDevice } from '@/utils/device';

const STORAGE_KEY = 'labelPrinter';

const DEFAULTS = {
    size: '50x30',
    connection: 'bluetooth',
};

export const LABEL_SIZES = ['50x30', '40x30', '40x20', '30x20', '50x15', '40x12', '30x12'];

export const LABEL_CONNECTIONS = isMobileDevice()
    ? [
        { value: 'bluetooth', label: 'Bluetooth' },
        { value: 'image', label: 'Картинка' },
    ]
    : [
        { value: 'bluetooth', label: 'Bluetooth' },
        { value: 'usb', label: 'USB' },
        { value: 'driver', label: 'Драйвер' },
    ];

function readSavedState() {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
        const isSizeKnown = LABEL_SIZES.includes(saved.size);
        const isConnectionKnown = LABEL_CONNECTIONS.some(({ value }) => value === saved.connection);

        return {
            size: isSizeKnown ? saved.size : DEFAULTS.size,
            connection: isConnectionKnown ? saved.connection : DEFAULTS.connection,
        };
    } catch {
        return { ...DEFAULTS };
    }
}

/**
 * Размер этикетки и способ подключения. Запоминаются на каждом
 * устройстве отдельно, как и сам принтер.
 */
export const labelPrinterStore = reactive({
    ...readSavedState(),

    save() {
        const { size, connection } = labelPrinterStore;

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({ size, connection }));
        } catch {
            // Память браузера закрыта: выбор действует до перезагрузки.
        }
    },
});
