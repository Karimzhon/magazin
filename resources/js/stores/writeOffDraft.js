import { reactive } from 'vue';
import { createOperationKey } from '@/utils/operationKey';

function createEmptyDraft() {
    return {
        items: [],
        reason: 'defect',
        comment: '',
        operationKey: createOperationKey(),
    };
}

/**
 * Новое списание. Хранится отдельно от страницы,
 * поэтому не пропадает, если открыть другой раздел.
 */
export const writeOffDraftStore = reactive({
    ...createEmptyDraft(),

    get activeItems() {
        return writeOffDraftStore.items.filter((item) => !item.isRemoved);
    },

    get total() {
        return writeOffDraftStore.activeItems.reduce((sum, item) => sum + item.price * item.quantity, 0);
    },

    add(product) {
        const item = writeOffDraftStore.items.find((draftItem) => draftItem.productId === product.id);

        if (!item) {
            writeOffDraftStore.items.push({
                productId: product.id,
                name: product.name,
                quantity: 1,
                stock: product.stock,
                price: product.purchase_price,
                isRemoved: false,
            });

            return;
        }

        const quantity = item.isRemoved ? item.quantity : item.quantity + 1;

        // Пока списание собирали, остаток мог измениться.
        item.stock = product.stock;
        item.quantity = Math.min(quantity, product.stock);
        item.isRemoved = false;
    },

    clear() {
        Object.assign(writeOffDraftStore, createEmptyDraft());
    },

    toRequest() {
        return {
            operation_key: writeOffDraftStore.operationKey,
            reason: writeOffDraftStore.reason,
            comment: writeOffDraftStore.comment,
            items: writeOffDraftStore.activeItems.map((item) => ({
                product_id: item.productId,
                quantity: item.quantity,
            })),
        };
    },
});
