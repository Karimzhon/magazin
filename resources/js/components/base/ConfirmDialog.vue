<template>
    <BaseModal :title="title" size="small" @close="$emit('cancel')">
        <p class="confirm-text">{{ text }}</p>
        <div class="form-actions">
            <button type="button" class="button button-secondary" @click="$emit('cancel')">
                Отмена
            </button>
            <button
                type="button"
                class="button button-danger"
                :disabled="isLoading"
                @click="$emit('confirm')"
            >
                {{ confirmText }}
            </button>
        </div>
    </BaseModal>
</template>

<script>
import BaseModal from './BaseModal.vue';

export default {
    name: 'ConfirmDialog',

    components: {
        BaseModal,
    },

    props: {
        title: {
            type: String,
            required: true,
        },
        text: {
            type: String,
            required: true,
        },
        confirmText: {
            type: String,
            required: true,
        },
        isLoading: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['cancel', 'confirm'],
};
</script>

<style lang="scss" scoped>
.confirm-text {
    margin-bottom: 24px;
}
</style>
