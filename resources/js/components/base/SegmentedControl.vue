<template>
    <div class="segments" role="group" :aria-label="label">
        <button
            v-for="option in options"
            :key="String(option.value)"
            type="button"
            class="segment"
            :class="{ 'is-active': option.value === modelValue }"
            :aria-pressed="option.value === modelValue"
            @click="$emit('update:modelValue', option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>

<script>
export default {
    name: 'SegmentedControl',

    props: {
        modelValue: {
            type: [String, Boolean],
            required: true,
        },

        // [{ value, label }]
        options: {
            type: Array,
            required: true,
        },
        label: {
            type: String,
            required: true,
        },
    },

    emits: ['update:modelValue'],
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.segments {
    display: flex;
    gap: 2px;
    height: var(--control-height);
    padding: 4px;
    border-radius: var(--radius);
    background: var(--color-soft);
}

.segment {
    flex: 1;
    padding: 0 14px;
    border: 0;
    border-radius: var(--radius-small);
    background: none;
    color: var(--color-muted);
    font-weight: 500;
    white-space: nowrap;

    &:hover,
    &.is-active {
        color: var(--color-ink);
    }

    &.is-active {
        background: var(--color-surface);
        box-shadow: 0 1px 2px rgb(26 34 51 / 14%);
        font-weight: 600;
    }

    @include phone {
        padding: 0 5px;
        font-size: 15px;
    }
}
</style>
