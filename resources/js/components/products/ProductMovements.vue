<template>
    <BaseModal :title="product.name" @close="$emit('close')">
        <p class="current-stock">
            Сейчас на складе:
            <StockBadge :product="product" />
        </p>

        <ul class="movements">
            <li v-for="movement in list.items" :key="movement.id" class="movement">
                <div>
                    <p class="movement-title">{{ getTitle(movement) }}</p>
                    <p class="text-muted">{{ formatDateTime(movement.created_at) }}</p>
                </div>
                <div class="movement-numbers">
                    <p
                        class="movement-quantity"
                        :class="movement.quantity > 0 ? 'text-income' : 'text-danger'"
                    >
                        {{ formatChange(movement.quantity) }}
                    </p>
                    <p class="text-muted">стало {{ movement.stock_after }}</p>
                </div>
            </li>
        </ul>

        <ListState :list="list" empty-text="Движения пока не было" />
    </BaseModal>
</template>

<script>
import { productsApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import ListState from '@/components/base/ListState.vue';
import { createList } from '@/utils/createList';
import { formatDateTime, formatNumber } from '@/utils/format';
import { MOVEMENT_LABELS } from '@/utils/labels';
import StockBadge from './StockBadge.vue';

export default {
    name: 'ProductMovements',

    components: {
        BaseModal,
        ListState,
        StockBadge,
    },

    props: {
        product: {
            type: Object,
            required: true,
        },
    },

    emits: ['close'],

    data() {
        return {
            list: createList((params) => productsApi.movements(this.product.id, params)),
        };
    },

    mounted() {
        this.list.load();
    },

    methods: {
        formatDateTime,

        getTitle(movement) {
            const label = MOVEMENT_LABELS[movement.type];
            const documentId = movement.sale_id ?? movement.receipt_id ?? movement.write_off_id;

            return documentId ? `${label} №${documentId}` : label;
        },

        formatChange(quantity) {
            const sign = quantity > 0 ? '+' : '−';

            return `${sign}${formatNumber(Math.abs(quantity))}`;
        },
    },
};
</script>

<style lang="scss" scoped>
.current-stock {
    margin-bottom: 12px;
}

.movements {
    margin: 0;
    padding: 0;
    list-style: none;
}

.movement {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-top: 1px solid var(--color-line);
}

.movement-title {
    font-weight: 500;
}

.movement-numbers {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.movement-quantity {
    font-size: 18px;
    font-weight: 600;
}
</style>
