<template>
    <dialog
        ref="dialog"
        class="modal"
        :class="`is-${size}`"
        :aria-label="title"
        @cancel.prevent="$emit('close')"
    >
        <header class="modal-header">
            <h2>{{ title }}</h2>
            <button type="button" class="icon-button" aria-label="Закрыть" @click="$emit('close')">
                <X :size="24" />
            </button>
        </header>
        <div class="modal-body">
            <slot />
        </div>
    </dialog>
</template>

<script>
import { X } from '@lucide/vue';
import { keyboardStore } from '@/stores/keyboard';

export default {
    name: 'BaseModal',

    components: {
        X,
    },

    props: {
        title: {
            type: String,
            required: true,
        },

        // small, medium или large
        size: {
            type: String,
            default: 'medium',
        },
    },

    emits: ['close'],

    mounted() {
        this.$refs.dialog.showModal();
    },

    beforeUnmount() {
        // Клавиатура стоит внутри этого окна и должна закрыться раньше него.
        keyboardStore.close();
        this.$refs.dialog.close();
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.modal {
    bottom: var(--keyboard-height);
    width: calc(100vw - 48px);
    max-height: calc(100dvh - 48px - var(--keyboard-height));
    padding: 0;
    overflow-y: auto;
    scroll-padding: 76px 0 16px;
    border: 0;
    border-radius: var(--radius-large);
    color: inherit;

    &::backdrop {
        background: rgb(26 34 51 / 40%);
    }

    &.is-small {
        max-width: 440px;
    }

    &.is-medium {
        max-width: 620px;
    }

    &.is-large {
        max-width: 960px;
    }

    @include phone {
        width: 100vw;
        max-width: none;
        max-height: calc(92dvh - var(--keyboard-height));
        margin-bottom: 0;
        border-radius: var(--radius-large) var(--radius-large) 0 0;

        &.is-small,
        &.is-medium,
        &.is-large {
            max-width: none;
        }
    }
}

.modal-header {
    position: sticky;
    top: 0;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 16px 10px 24px;
    background: var(--color-surface);

    @include phone {
        padding-left: 16px;
    }
}

.modal-body {
    padding: 8px 24px 24px;

    @include phone {
        padding: 8px 16px 20px;
    }
}
</style>
