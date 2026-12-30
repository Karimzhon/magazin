import client from './client';

export const sessionApi = {
    get: () => client.get('/session'),
    login: (data) => client.post('/session', data),
    logout: () => client.delete('/session'),
};

export const usersApi = {
    list: (params) => client.get('/users', params),
    create: (data) => client.post('/users', data),
    update: (id, data) => client.put(`/users/${id}`, data),
};

export const settingsApi = {
    get: () => client.get('/settings'),
    save: (data) => client.put('/settings', data),
};

export const productsApi = {
    list: (params) => client.get('/products', params),
    get: (id) => client.get(`/products/${id}`),
    findByBarcode: (barcode) => client.get(`/products/barcode/${encodeURIComponent(barcode)}`),
    create: (data) => client.post('/products', data),
    update: (id, data) => client.put(`/products/${id}`, data),
    remove: (id) => client.delete(`/products/${id}`),
    uploadPhoto: (id, photo) => client.postForm(`/products/${id}/photo`, { photo }),
    removePhoto: (id) => client.delete(`/products/${id}/photo`),
    createBarcode: (id) => client.post(`/products/${id}/barcode`),
    movements: (id, params) => client.get(`/products/${id}/movements`, params),
};

export const salesApi = {
    list: (params) => client.get('/sales', params),
    get: (id) => client.get(`/sales/${id}`),
    create: (data) => client.post('/sales', data),
};

export const directoriesApi = {
    list: (directory) => client.get(`/directories/${directory}`),
    create: (directory, data) => client.post(`/directories/${directory}`, data),
    update: (directory, id, data) => client.put(`/directories/${directory}/${id}`, data),
    remove: (directory, id) => client.delete(`/directories/${directory}/${id}`),
};

export const receiptsApi = {
    list: (params) => client.get('/receipts', params),
    get: (id) => client.get(`/receipts/${id}`),
    removeItem: (id, itemId) => client.delete(`/receipts/${id}/items/${itemId}`),
    restoreItem: (id, itemId) => client.post(`/receipts/${id}/items/${itemId}/restore`),
    create: (data) => client.post('/receipts', data),
};

export const writeOffsApi = {
    list: (params) => client.get('/write-offs', params),
    get: (id) => client.get(`/write-offs/${id}`),
    removeItem: (id, itemId) => client.delete(`/write-offs/${id}/items/${itemId}`),
    restoreItem: (id, itemId) => client.post(`/write-offs/${id}/items/${itemId}/restore`),
    create: (data) => client.post('/write-offs', data),
};

export const cashApi = {
    balance: () => client.get('/cash-balance'),
    list: (params) => client.get('/cash-operations', params),
    create: (data) => client.post('/cash-operations', data),
};

export const customersApi = {
    list: (params) => client.get('/customers', params),
    get: (id) => client.get(`/customers/${id}`),
    create: (data) => client.post('/customers', data),
    addDebt: (id, data) => client.post(`/customers/${id}/debts`, data),
    acceptPayment: (id, data) => client.post(`/customers/${id}/payments`, data),
};
