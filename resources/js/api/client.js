import axios from 'axios';

const http = axios.create({
    baseURL: '/api',
    timeout: 20000,
    headers: {
        Accept: 'application/json',
    },
});

/**
 * Ошибка в понятном виде: общий текст и тексты для отдельных полей.
 */
export class ApiError extends Error {
    constructor(message, fields = {}, status = 0) {
        super(message);
        this.fields = fields;
        this.status = status;
    }
}

let handleUnauthorized = () => {};

/**
 * Что сделать, если вход закончился. Настраивается в router.js.
 */
export function onUnauthorized(handler) {
    handleUnauthorized = handler;
}

let handleDataChange = () => {};

/**
 * Что обновить после любого сохранения. Настраивается в App.vue.
 */
export function onDataChange(handler) {
    handleDataChange = handler;
}

function toApiError(error) {
    if (!error.response) {
        return new ApiError('Нет связи с системой. Попробуйте ещё раз: дважды операция не проведётся.');
    }

    const { status, data } = error.response;

    if (status === 422 && data.errors) {
        const fields = {};

        Object.entries(data.errors).forEach(([field, messages]) => {
            fields[field] = messages[0];
        });

        return new ApiError(Object.values(fields)[0], fields, status);
    }

    if (status === 401) {
        handleUnauthorized();

        return new ApiError('Войдите в систему ещё раз.', {}, status);
    }

    if (status === 403) {
        return new ApiError('Для этого действия нет доступа.', {}, status);
    }

    if (status === 404) {
        return new ApiError('Запись не найдена. Обновите страницу.', {}, status);
    }

    return new ApiError('Не получилось выполнить действие. Попробуйте ещё раз.', {}, status);
}

async function send(config) {
    try {
        return await http.request(config);
    } catch (error) {
        const isSessionExpired = error.response?.status === 419;

        if (!isSessionExpired) {
            throw error;
        }

        // Страница была открыта очень долго: обновляем сессию и повторяем запрос.
        await http.get('/session');

        return http.request(config);
    }
}

async function request(config) {
    try {
        const response = await send(config);

        const isSessionRequest = config.url === '/session';

        if (config.method !== 'get' && !isSessionRequest) {
            handleDataChange();
        }

        return response.data;
    } catch (error) {
        throw toApiError(error);
    }
}

export default {
    get(url, params = {}) {
        return request({ method: 'get', url, params });
    },

    post(url, data) {
        return request({ method: 'post', url, data });
    },

    /**
     * Отправка файла.
     */
    postForm(url, data) {
        return request({
            method: 'post',
            url,
            data,
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },

    put(url, data) {
        return request({ method: 'put', url, data });
    },

    delete(url) {
        return request({ method: 'delete', url });
    },
};
