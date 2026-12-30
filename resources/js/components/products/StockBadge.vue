<template>
    <span class="stock" :class="{ 'is-low': product.is_low_stock, 'is-empty': product.stock === 0 }">
        {{ text }}
    </span>
</template>

<script>
import { formatQuantity } from '@/utils/format';

export default {
    name: 'StockBadge',

    props: {
        product: {
            type: Object,
            required: true,
        },
    },

    computed: {
        text() {
            return formatQuantity(this.product.stock);
        },
    },
};
</script>

<style lang="scss" scoped>
.stock {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;

    // Точка привлекает внимание только там, где товар заканчивается.
    &.is-low::before,
    &.is-empty::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--color-warning-dot);
    }

    &.is-low {
        color: var(--color-warning);
        font-weight: 600;
    }

    &.is-empty {
        color: var(--color-danger);

        &::before {
            background: var(--color-danger);
        }
    }
}
</style>
