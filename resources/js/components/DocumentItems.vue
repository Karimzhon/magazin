<template>
    <ul class="document-items">
        <li v-for="item in items" :key="item.id" class="document-item">
            <div>
                <p class="document-item-name">{{ item.product_name }}</p>
                <p class="text-muted">
                    {{ formatQuantity(item.quantity) }} по {{ formatMoney(item.price) }}
                </p>
            </div>
            <strong class="document-item-total">{{ formatMoney(item.total) }}</strong>
        </li>
    </ul>
</template>

<script>
import { formatMoney, formatQuantity } from '@/utils/format';

/**
 * Товары внутри продажи или поступления.
 */
export default {
    name: 'DocumentItems',

    props: {
        items: {
            type: Array,
            required: true,
        },
    },

    methods: {
        formatMoney,
        formatQuantity,
    },
};
</script>

<style lang="scss" scoped>
.document-items {
    margin: 12px 0 0;
    padding: 0;
    list-style: none;
}

.document-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--color-line);
}

.document-item-name {
    font-weight: 500;
}

.document-item-total {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
</style>
