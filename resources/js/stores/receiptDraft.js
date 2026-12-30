import { reactive } from 'vue';
import { createOperationKey } from '@/utils/operationKey';

function createEmptyDraft() {
    return {
        items: [],
        paymentMethod: 'cash',
        comment: '',
        operationKey: createOperationKey(),
    };
}

/**
 * Новое поступление. Хранится отдельно от страницы,
 * поэтому не пропадает, если открыть другой раздел.
 */
export const receiptDraftStore = reactive({
    ...createEmptyDraft(),

    get activeItems() {
        return receiptDraftStore.items.filter((item) => !item.isRemoved);
    },

    get total() {
        return receiptDraftStore.activeItems.reduce((sum, item) => sum + receiptDraftStore.getItemTotal(item), 0);
    },

    getItemTotal(item) {
        return (item.price ?? 0) * item.quantity;
    },

    add(product) {
        const item = receiptDraftStore.items.find((draftItem) => draftItem.productId === product.id);

        if (item?.isRemoved) {
            item.isRemoved = false;

            return;
        }

        if (item) {
            item.quantity += 1;

            return;
        }

        receiptDraftStore.items.push({
            productId: product.id,
            name: product.name,
            quantity: 1,
            price: product.purchase_price,
            isRemoved: false,
        });
    },

    clear() {
        Object.assign(receiptDraftStore, createEmptyDraft());
    },

    toRequest() {
        return {
            operation_key: receiptDraftStore.operationKey,
            payment_method: receiptDraftStore.paymentMethod,
            comment: receiptDraftStore.comment,
            items: receiptDraftStore.activeItems.map((item) => ({
                product_id: item.productId,
                quantity: item.quantity,
                price: item.price,
            })),
        };
    },
});
