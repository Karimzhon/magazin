<template>
    <button
        type="button"
        class="key"
        :class="{ 'is-soft': isSoft, 'is-main': isMain, 'is-active': isActive }"
        tabindex="-1"
        :aria-label="name || label"
        @pointerdown="start"
        @pointerup="stop"
        @pointerleave="stop"
        @pointercancel="stop"
    >
        <slot>{{ label }}</slot>
    </button>
</template>

<script>
const REPEAT_DELAY = 450;
const REPEAT_INTERVAL = 60;

/**
 * Клавиша срабатывает в момент касания, а не отпускания:
 * так печатать можно быстро.
 */
export default {
    name: 'KeyboardKey',

    props: {
        label: {
            type: String,
            default: '',
        },

        // Название клавиши со значком.
        name: {
            type: String,
            default: '',
        },
        isSoft: {
            type: Boolean,
            default: false,
        },
        isMain: {
            type: Boolean,
            default: false,
        },
        isActive: {
            type: Boolean,
            default: false,
        },

        // Повторять, пока клавишу держат.
        isRepeated: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['press'],

    created() {
        this.timer = null;
    },

    beforeUnmount() {
        this.stop();
    },

    methods: {
        start(event) {
            if (event.button !== 0) {
                return;
            }

            this.$emit('press');

            if (this.isRepeated) {
                this.timer = setTimeout(this.repeat, REPEAT_DELAY);
            }
        },

        repeat() {
            this.$emit('press');
            this.timer = setTimeout(this.repeat, REPEAT_INTERVAL);
        },

        stop() {
            clearTimeout(this.timer);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.key {
    display: flex;
    flex: 1 1 0;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-width: 0;
    max-width: 96px;
    height: 56px;
    padding: 0;
    border: 0;
    border-radius: 14px;
    background: var(--color-surface);
    box-shadow: 0 1px 2px rgb(26 34 51 / 10%);
    color: var(--color-ink);
    font-size: 22px;
    font-weight: 500;
    touch-action: none;

    &:active {
        background: #cfdcfb;
        transform: scale(0.96);
    }

    &.is-soft {
        background: #d3d9e4;
        box-shadow: none;
        font-size: 17px;

        &:active {
            background: #bfc8d8;
        }
    }

    &.is-active {
        background: var(--color-surface);
        color: var(--color-primary);
    }

    &.is-main {
        background: var(--color-primary);
        color: #ffffff;
        font-size: 18px;
        font-weight: 600;

        &:active {
            background: var(--color-primary-dark);
        }
    }

    @include phone {
        height: 46px;
        border-radius: 8px;
        font-size: 19px;
    }
}

// В цифровом блоке клавиши занимают всю ячейку.
.digit-keys .key,
.digit-actions .key {
    max-width: none;
    height: auto;
    min-height: 60px;
}

.digit-keys .key:not(.is-soft) {
    font-size: 26px;
}
</style>
