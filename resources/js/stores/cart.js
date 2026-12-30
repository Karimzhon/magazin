import { reactive } from 'vue';
import { productsApi } from '@/api';
import { toastStore } from '@/stores/toast';
import { createOperationKey } from '@/utils/operationKey';

function createEmptyCart() {
    return {
        items: [],
        discountType: 'money',
        discountValue: null,
        customer: null,

        // Чем платят: cash, transfer или mixed.
        paymentMethod: 'cash',

        // Кнопка «В долг» включается вместе с любым способом оплаты.
        isDebt: false,

        // Сколько оплатили сейчас. При обычной продаже заполняются только для смешанной оплаты.
        paidCash: null,
        paidTransfer: null,
        operationKey: createOperationKey(),
    };
}

/**
 * Текущий чек. Хранится отдельно от страницы, поэтому не пропадает,
 * если продавец на минуту откроет другой раздел.
 */
export const cartStore = reactive({
    ...createEmptyCart(),

    // Последняя продажа: её чек можно напечатать, пока не начали новую.
    lastSale: null,

    get count() {
        return cartStore.items.reduce((sum, item) => sum + item.quantity, 0);
    },

    get subtotal() {
        return cartStore.items.reduce((sum, item) => sum + item.price * item.quantity, 0);
    },

    get discount() {
        const value = cartStore.discountValue ?? 0;

        if (cartStore.discountType === 'percent') {
            return Math.round((cartStore.subtotal * Math.min(value, 100)) / 100);
        }

        return Math.min(value, cartStore.subtotal);
    },

    get total() {
        return cartStore.subtotal - cartStore.discount;
    },

    /**
     * Сколько денег получено сейчас и сколько остаётся в долг.
     */
    get payment() {
        const { total, paymentMethod, isDebt } = cartStore;
        const paidCash = cartStore.paidCash ?? 0;
        const paidTransfer = cartStore.paidTransfer ?? 0;

        if (isDebt) {
            const cash = paymentMethod === 'transfer' ? 0 : paidCash;
            const transfer = paymentMethod === 'cash' ? 0 : paidTransfer;

            return { cash, transfer, debt: total - cash - transfer };
        }

        if (paymentMethod === 'mixed') {
            return { cash: paidCash, transfer: total - paidCash, debt: 0 };
        }

        return {
            cash: paymentMethod === 'cash' ? total : 0,
            transfer: paymentMethod === 'transfer' ? total : 0,
            debt: 0,
        };
    },

    /**
     * Что ещё нужно сделать перед продажей. Пустая строка — всё готово.
     */
    get hint() {
        const { payment, paymentMethod, isDebt } = cartStore;

        if (cartStore.items.length === 0) {
            return 'Добавьте товар в чек';
        }

        if (isDebt && !cartStore.customer) {
            return 'Для продажи в долг выберите клиента вверху чека';
        }

        if (isDebt && payment.debt < 0) {
            return 'Оплата больше суммы чека';
        }

        if (isDebt && payment.debt === 0) {
            return 'Оплачено полностью. Выключите «В долг»';
        }

        if (!isDebt && paymentMethod === 'mixed' && (payment.cash <= 0 || payment.transfer <= 0)) {
            return 'Укажите, сколько оплатили наличными';
        }

        return '';
    },

    /**
     * Прежние суммы относились к другому виду оплаты.
     */
    toggleDebt() {
        cartStore.isDebt = !cartStore.isDebt;
        cartStore.paidCash = null;
        cartStore.paidTransfer = null;
    },

    /**
     * Возвращает false, если на складе больше нет этого товара.
     */
    add(product) {
        cartStore.lastSale = null;

        const item = cartStore.items.find((cartItem) => cartItem.productId === product.id);
        const quantity = item?.quantity ?? 0;

        if (quantity >= product.stock) {
            return false;
        }

        if (item) {
            item.quantity += 1;
            item.stock = product.stock;

            return true;
        }

        cartStore.items.push({
            productId: product.id,
            name: product.name,
            price: product.sale_price,
            stock: product.stock,
            quantity: 1,
            related: product.related ?? [],
        });

        return true;
    },

    /**
     * Товары, которые обычно берут вместе с тем, что уже в чеке.
     */
    get suggestions() {
        const cartIds = cartStore.items.map((item) => item.productId);
        const products = new Map();

        cartStore.items.flatMap((item) => item.related).forEach((product) => {
            if (product.stock > 0 && !cartIds.includes(product.id)) {
                products.set(product.id, product);
            }
        });

        return Array.from(products.values());
    },

    remove(productId) {
        cartStore.items = cartStore.items.filter((item) => item.productId !== productId);
    },

    clear() {
        Object.assign(cartStore, createEmptyCart());
    },

    /**
     * Обновляет цены и остатки, если они изменились, пока чек был открыт.
     */
    async refresh() {
        const requests = cartStore.items.map((item) => productsApi.get(item.productId));
        const results = await Promise.allSettled(requests);
        const items = [...cartStore.items];

        results.forEach((result, index) => {
            const item = items[index];

            if (result.status === 'rejected') {
                if (result.reason.status === 404) {
                    cartStore.remove(item.productId);
                }

                return;
            }

            const product = result.value.data;

            if (product.stock === 0) {
                cartStore.remove(item.productId);

                return;
            }

            item.name = product.name;
            item.price = product.sale_price;
            item.stock = product.stock;
            item.quantity = Math.min(item.quantity, product.stock);
        });
    },

    toRequest() {
        const { payment } = cartStore;

        return {
            operation_key: cartStore.operationKey,
            customer_id: cartStore.customer?.id ?? null,
            payment_method: cartStore.isDebt ? 'debt' : cartStore.paymentMethod,
            discount: cartStore.discount,
            cash_amount: payment.cash,
            transfer_amount: payment.transfer,
            items: cartStore.items.map((item) => ({
                product_id: item.productId,
                quantity: item.quantity,
                price: item.price,
            })),
        };
    },
});

/**
 * Добавляет товар в чек и объясняет, если его больше нет.
 */
export function addToCart(product) {
    const isAdded = cartStore.add(product);

    if (!isAdded) {
        toastStore.error(`«${product.name}»: на складе больше нет`);
    }

    return isAdded;
}
