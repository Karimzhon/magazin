import { reactive } from 'vue';
import { settingsApi } from '@/api';
import { toastStore } from '@/stores/toast';
import { printReceipt } from '@/utils/printReceipt';

const STORAGE_KEY = 'isAutoPrintEnabled';

function readSavedState() {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'true';
    } catch {
        return false;
    }
}

/**
 * Печать чеков. Автопечать включается на каждом устройстве отдельно:
 * принтер подключён к моноблоку, а не к телефону.
 */
export const printingStore = reactive({
    isAutomatic: readSavedState(),

    setAutomatic(isAutomatic) {
        printingStore.isAutomatic = isAutomatic;

        try {
            localStorage.setItem(STORAGE_KEY, isAutomatic);
        } catch {
            // Память браузера закрыта: выбор действует до перезагрузки.
        }
    },

    async print(sale) {
        try {
            const { data } = await settingsApi.get();

            printReceipt(sale, data);
        } catch (error) {
            toastStore.error(`Чек не напечатан. ${error.message}`);
        }
    },
});
