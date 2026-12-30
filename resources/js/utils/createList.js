import { reactive } from 'vue';

/**
 * Список с поиском и подгрузкой страниц. Используется во всех разделах.
 *
 * request — функция, которая принимает параметры и возвращает ответ сервера.
 */
export function createList(request) {
    let lastRequestId = 0;

    const list = reactive({
        items: [],
        extra: {},
        params: {},
        page: 1,
        hasMore: false,
        isLoading: false,
        isLoaded: false,
        error: '',

        async load(params = list.params) {
            list.params = params;

            await fetchPage(1);
        },

        async loadMore() {
            await fetchPage(list.page + 1);
        },
    });

    async function fetchPage(page) {
        // Ответ на старый запрос не должен затереть результат нового.
        lastRequestId += 1;
        const requestId = lastRequestId;

        list.isLoading = true;
        list.error = '';

        try {
            const { data, meta, links, ...extra } = await request({ ...list.params, page });

            if (requestId !== lastRequestId) {
                return;
            }

            list.items = page === 1 ? data : [...list.items, ...data];
            list.extra = extra;
            list.page = page;
            list.hasMore = meta.current_page < meta.last_page;
            list.isLoaded = true;
        } catch (error) {
            if (requestId === lastRequestId) {
                list.error = error.message;
            }
        } finally {
            if (requestId === lastRequestId) {
                list.isLoading = false;
            }
        }
    }

    return list;
}
