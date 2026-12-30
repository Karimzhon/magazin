<template>
    <div class="field">
        <label class="field-label" :for="fieldId">{{ label }}</label>
        <slot :id="fieldId" />
        <p v-if="error" class="field-error">{{ error }}</p>
        <p v-else-if="hint" class="field-hint">{{ hint }}</p>
    </div>
</template>

<script>
import { useId } from 'vue';

export default {
    name: 'FormField',

    props: {
        label: {
            type: String,
            required: true,
        },
        hint: {
            type: String,
            default: '',
        },
        error: {
            type: String,
            default: '',
        },
    },

    data() {
        return {
            fieldId: useId(),
        };
    },
};
</script>

<style lang="scss" scoped>
.field {
    display: grid;
    align-content: start;
    gap: 6px;
}

.field-label {
    font-weight: 500;
}

.field-hint,
.field-error {
    color: var(--color-muted);
    font-size: 14px;
}

.field-error {
    color: var(--color-danger);
}
</style>
