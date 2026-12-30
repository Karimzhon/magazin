<template>
    <div ref="container" class="toasts" popover="manual" role="status">
        <p
            v-for="toast in toasts"
            :key="toast.id"
            class="toast"
            :class="`is-${toast.type}`"
        >
            {{ toast.text }}
        </p>
    </div>
</template>

<script>
import { toastStore } from '@/stores/toast';

export default {
    name: 'ToastList',

    computed: {
        toasts() {
            return toastStore.items;
        },
    },

    watch: {
        toasts: {
            deep: true,
            handler() {
                this.showAboveDialogs();
            },
        },
    },

    methods: {
        /**
         * Повторное открытие поднимает уведомление поверх открытых окон.
         */
        showAboveDialogs() {
            const { container } = this.$refs;

            if (!container.showPopover) {
                return;
            }

            if (container.matches(':popover-open')) {
                container.hidePopover();
            }

            if (this.toasts.length > 0) {
                container.showPopover();
            }
        },
    },
};
</script>

<style lang="scss" scoped>
.toasts {
    pointer-events: none;
    position: fixed;
    // Сверху, чтобы не закрывать кнопки и клавиатуру внизу.
    inset: calc(var(--top-bar-height) + 12px) auto auto 50%;
    z-index: 100;
    width: max-content;
    max-width: calc(100vw - 32px);
    padding: 0;
    border: 0;
    background: none;
    transform: translateX(-50%);
}

.toast {
    margin-top: 8px;
    padding: 14px 20px;
    border-radius: var(--radius);
    background: var(--color-ink);
    color: #ffffff;
    font-weight: 500;
    text-align: center;

    &.is-error {
        background: var(--color-danger);
    }
}
</style>
