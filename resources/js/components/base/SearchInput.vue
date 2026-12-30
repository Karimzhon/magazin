<template>
    <div class="search">
        <Search class="search-icon" :size="20" aria-hidden="true" />
        <input
            ref="input"
            class="input search-input"
            type="text"
            autocomplete="off"
            data-keyboard-action="search"
            :value="modelValue"
            :placeholder="placeholder"
            :aria-label="placeholder"
            @input="onInput"
            @keydown.enter.prevent="$emit('enter', $event.target.value.trim())"
        >
        <button
            v-if="modelValue"
            type="button"
            class="icon-button search-clear"
            aria-label="Очистить поиск"
            data-keyboard-keep
            @click="clear"
        >
            <X :size="20" />
        </button>
        <ScanButton v-else-if="hasCamera" class="search-clear" @scan="onScan" />
    </div>
</template>

<script>
import { Search, X } from '@lucide/vue';
import ScanButton from '@/components/scanner/ScanButton.vue';
import { isMobileDevice } from '@/utils/device';

const TYPING_DELAY = 200;

/**
 * Событие search приходит, когда пользователь перестал печатать,
 * enter — сразу, это удобно для сканера штрихкодов.
 */
export default {
    name: 'SearchInput',

    components: {
        ScanButton,
        Search,
        X,
    },

    props: {
        modelValue: {
            type: String,
            required: true,
        },
        placeholder: {
            type: String,
            required: true,
        },
    },

    emits: ['update:modelValue', 'search', 'enter'],

    created() {
        this.hasCamera = isMobileDevice();
        this.timer = null;
    },

    beforeUnmount() {
        clearTimeout(this.timer);
    },

    methods: {
        onInput(event) {
            this.$emit('update:modelValue', event.target.value);

            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.$emit('search'), TYPING_DELAY);
        },

        /**
         * Камера телефона работает как обычный сканер: код и сразу Enter.
         */
        onScan(code) {
            clearTimeout(this.timer);
            this.$emit('update:modelValue', code);
            this.$emit('enter', code);
        },

        async clear() {
            clearTimeout(this.timer);
            this.$emit('update:modelValue', '');
            this.focus();

            await this.$nextTick();
            this.$emit('search');
        },

        focus() {
            this.$refs.input.focus();
        },
    },
};
</script>

<style lang="scss" scoped>
.search {
    position: relative;
    flex: 1 1 280px;
}

.search-icon {
    position: absolute;
    top: 15px;
    left: 14px;
    color: var(--color-muted);
    pointer-events: none;
}

.search-input {
    padding-right: 48px;
    padding-left: 44px;
}

.search-clear {
    position: absolute;
    top: 3px;
    right: 3px;
}
</style>
