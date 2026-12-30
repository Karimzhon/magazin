<template>
    <div class="quantity">
        <button
            type="button"
            class="quantity-button"
            aria-label="Уменьшить количество"
            :disabled="modelValue <= 1"
            @click="change(modelValue - 1)"
        >
            <Minus :size="18" />
        </button>
        <input
            class="quantity-value"
            type="text"
            inputmode="numeric"
            data-keyboard="number"
            aria-label="Количество"
            :value="modelValue"
            @focus="$event.target.select()"
            @input="onInput"
            @change="onChange"
        >
        <button
            type="button"
            class="quantity-button"
            aria-label="Увеличить количество"
            :disabled="modelValue >= max"
            @click="change(modelValue + 1)"
        >
            <Plus :size="18" />
        </button>
    </div>
</template>

<script>
import { Minus, Plus } from '@lucide/vue';

export default {
    name: 'QuantityInput',

    components: {
        Minus,
        Plus,
    },

    props: {
        modelValue: {
            type: Number,
            required: true,
        },
        max: {
            type: Number,
            default: 10000,
        },
    },

    emits: ['update:modelValue'],

    methods: {
        change(value) {
            const quantity = Math.max(1, Math.min(value, this.max));

            this.$emit('update:modelValue', quantity);

            return quantity;
        },

        onInput(event) {
            const value = this.readNumber(event);

            // Пока поле пустое, прежнее количество остаётся.
            event.target.value = value === 0 ? '' : this.change(value);
        },

        onChange(event) {
            event.target.value = this.change(this.readNumber(event) || this.modelValue);
        },

        readNumber(event) {
            return Number(event.target.value.replace(/\D/g, ''));
        },
    },
};
</script>

<style lang="scss" scoped>
.quantity {
    display: inline-flex;
    height: 46px;
    border-radius: var(--radius);
    background: var(--color-soft);

    &:has(.quantity-value:focus) {
        box-shadow: 0 0 0 2px var(--color-primary);
    }
}

.quantity-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 46px;
    padding: 0;
    border: 0;
    border-radius: var(--radius);
    background: none;
    color: var(--color-ink);

    &:hover:not(:disabled) {
        background: var(--color-soft-dark);
    }

    &:disabled {
        color: #a3acbd;
    }
}

.quantity-value {
    width: 46px;
    padding: 0;
    border: 0;
    background: none;
    font-weight: 600;
    text-align: center;
    font-variant-numeric: tabular-nums;

    // Рамку показывает весь счётчик.
    &:focus-visible {
        outline: none;
    }
}
</style>
