<template>
    <button v-if="isRemoved" type="button" class="restore" :disabled="isDisabled" @click="$emit('toggle')">
        <Undo2 :size="18" aria-hidden="true" />
        Восстановить
    </button>
    <button
        v-else
        type="button"
        class="icon-button"
        :aria-label="`Убрать ${name}`"
        :disabled="isDisabled"
        @click="$emit('toggle')"
    >
        <Trash2 :size="20" />
    </button>
</template>

<script>
import { Trash2, Undo2 } from '@lucide/vue';

/**
 * Убирает позицию поступления или списания, а у зачёркнутой превращается в «Восстановить».
 */
export default {
    name: 'RemoveButton',

    components: {
        Trash2,
        Undo2,
    },

    props: {
        name: {
            type: String,
            required: true,
        },
        isRemoved: {
            type: Boolean,
            required: true,
        },
        isDisabled: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['toggle'],
};
</script>

<style lang="scss" scoped>
.restore {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 44px;
    padding: 0 14px;
    border: 0;
    border-radius: var(--radius);
    background: var(--color-primary-tint);
    color: var(--color-primary);
    font-weight: 600;
    white-space: nowrap;
}

.icon-button {
    margin-left: auto;
}
</style>
