<template>
    <div class="password">
        <input
            class="input"
            data-keyboard="latin"
            v-bind="$attrs"
            :type="isVisible ? 'text' : 'password'"
            :value="modelValue"
            @input="$emit('update:modelValue', $event.target.value)"
        >
        <button
            type="button"
            class="icon-button password-toggle"
            data-keyboard-keep
            :aria-label="isVisible ? 'Скрыть пароль' : 'Показать пароль'"
            @click="isVisible = !isVisible"
        >
            <EyeOff v-if="isVisible" :size="20" />
            <Eye v-else :size="20" />
        </button>
    </div>
</template>

<script>
import { Eye, EyeOff } from '@lucide/vue';

export default {
    name: 'PasswordInput',

    components: {
        Eye,
        EyeOff,
    },

    // id, name и autocomplete нужны самому полю, а не обёртке.
    inheritAttrs: false,

    props: {
        modelValue: {
            type: String,
            required: true,
        },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            isVisible: false,
        };
    },
};
</script>

<style lang="scss" scoped>
.password {
    position: relative;

    .input {
        padding-right: 50px;
    }
}

.password-toggle {
    position: absolute;
    top: 3px;
    right: 3px;
}
</style>
