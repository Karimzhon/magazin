import { reactive } from 'vue';

const VISIBLE_TIME = 4000;

let lastId = 0;

export const toastStore = reactive({
    items: [],

    success(text) {
        toastStore.add('success', text);
    },

    error(text) {
        toastStore.add('error', text);
    },

    add(type, text) {
        lastId += 1;
        const id = lastId;

        toastStore.items.push({ id, type, text });

        setTimeout(() => toastStore.remove(id), VISIBLE_TIME);
    },

    remove(id) {
        toastStore.items = toastStore.items.filter((item) => item.id !== id);
    },
});
