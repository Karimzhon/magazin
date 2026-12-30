<template>
    <input
        class="input number-input"
        type="text"
        inputmode="numeric"
        data-keyboard="number"
        autocomplete="off"
        :value="displayValue"
        @focus="onFocus"
        @blur="isFocused = false"
        @input="onInput"
    >
</template>

<script>
import { formatNumber } from '@/utils/format';

const MAX_DIGITS = 11;

/**
 * Поле для целых чисел: сумм и количества.
 * Пустое поле — это null, а не ноль.
 */
export default {
    name: 'NumberInput',

    props: {
        modelValue: {
            type: Number,
            default: null,
        },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            isFocused: false,
        };
    },

    computed: {
        displayValue() {
            if (this.modelValue === null) {
                return '';
            }

            if (this.isFocused) {
                return String(this.modelValue);
            }

            return formatNumber(this.modelValue);
        },
    },

    methods: {
        async onFocus(event) {
            this.isFocused = true;

            await this.$nextTick();
            event.target.select();
        },

        onInput(event) {
            const digits = event.target.value.replace(/\D/g, '').slice(0, MAX_DIGITS);
            const value = digits === '' ? null : Number(digits);

            event.target.value = value ?? '';
            this.$emit('update:modelValue', value);
        },
    },
};
</script>

<style lang="scss" scoped>
.number-input {
    font-variant-numeric: tabular-nums;
}
</style>
