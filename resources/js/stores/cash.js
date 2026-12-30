import { reactive } from 'vue';
import { cashApi } from '@/api';

const STORAGE_KEY = 'isCashHidden';

function readSavedState() {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'true';
    } catch {
        return false;
    }
}

/**
 * Все деньги магазина для верхней панели: наличные и переводы.
 */
export const cashStore = reactive({
    amount: null,
    isHidden: readSavedState(),

    async load() {
        try {
            const { data } = await cashApi.balance();

            cashStore.amount = data.cash + data.transfer;
        } catch {
            // Сумма в шапке — подсказка: при сбое остаётся прежняя сумма.
        }
    },

    clear() {
        cashStore.amount = null;
    },

    toggle() {
        cashStore.isHidden = !cashStore.isHidden;

        try {
            localStorage.setItem(STORAGE_KEY, cashStore.isHidden);
        } catch {
            // Память браузера закрыта: выбор действует до перезагрузки.
        }
    },
});
