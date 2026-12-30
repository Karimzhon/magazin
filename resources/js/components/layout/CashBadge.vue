<template>
    <div class="cash">
        <p class="cash-text">
            <span class="cash-label">Сумма денег:</span>
            <strong v-if="cash.isHidden" aria-label="Сумма скрыта">••••••</strong>
            <strong v-else-if="cash.amount !== null">
                {{ amount }}<span class="cash-cents">,00</span>&nbsp;₸
            </strong>
            <strong v-else>…</strong>
        </p>
        <button
            type="button"
            class="cash-toggle"
            :aria-label="cash.isHidden ? 'Показать сумму денег' : 'Скрыть сумму денег'"
            :aria-pressed="cash.isHidden"
            @click="cash.toggle()"
        >
            <EyeOff v-if="cash.isHidden" :size="22" />
            <Eye v-else :size="22" />
        </button>
    </div>
</template>

<script>
import { Eye, EyeOff } from '@lucide/vue';
import { cashStore } from '@/stores/cash';
import { formatNumber } from '@/utils/format';

/**
 * Все деньги: наличные и переводы. Глаз скрывает сумму от посторонних.
 */
export default {
    name: 'CashBadge',

    components: {
        Eye,
        EyeOff,
    },

    data() {
        return {
            cash: cashStore,
        };
    },

    computed: {
        amount() {
            return formatNumber(this.cash.amount);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.cash {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    gap: 10px;

    @include phone {
        gap: 6px;

        // Кнопка продажи и пользователь остаются справа.
        margin-right: auto;
    }
}

.cash-text {
    display: flex;
    gap: 6px;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;

    strong {
        font-weight: 650;
    }
}

.cash-toggle {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 0;
    border-radius: var(--radius);
    background: var(--color-primary-tint);
    color: var(--color-primary);
}

@include phone {
    .cash-label,
    .cash-cents {
        display: none;
    }
}
</style>
