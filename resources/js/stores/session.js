import { reactive } from 'vue';
import { sessionApi } from '@/api';
import { cartStore } from '@/stores/cart';
import { cashStore } from '@/stores/cash';
import { receiptDraftStore } from '@/stores/receiptDraft';
import { writeOffDraftStore } from '@/stores/writeOffDraft';
import { getSections } from '@/utils/sections';

/**
 * Кто вошёл в систему.
 */
export const sessionStore = reactive({
    user: null,
    isLoaded: false,

    get sections() {
        return getSections(sessionStore.user?.role);
    },

    // Кассу видят те, кому открыт раздел ДДС.
    get canSeeCash() {
        return sessionStore.sections.some((section) => section.path === '/cash');
    },

    async load() {
        const { data } = await sessionApi.get();

        sessionStore.user = data;
        sessionStore.isLoaded = true;
    },

    async login(login, password) {
        const { data } = await sessionApi.login({ login, password });

        sessionStore.user = data;
        sessionStore.isLoaded = true;
    },

    async logout() {
        await sessionApi.logout();

        cartStore.clear();
        cartStore.lastSale = null;
        receiptDraftStore.clear();
        writeOffDraftStore.clear();
        cashStore.clear();
        sessionStore.user = null;
    },
});
