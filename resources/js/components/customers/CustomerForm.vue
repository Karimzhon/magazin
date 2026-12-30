<template>
    <BaseModal title="Новый клиент" size="small" @close="$emit('close')">
        <form class="form" @submit.prevent="save">
            <FormField v-slot="{ id }" label="Имя" :error="errors.name">
                <input :id="id" v-model="name" class="input" autocomplete="off" autofocus>
            </FormField>
            <FormField v-slot="{ id }" label="Номер телефона" :error="errors.phone">
                <input
                    :id="id"
                    v-model="phone"
                    class="input"
                    type="tel"
                    data-keyboard="phone"
                    autocomplete="off"
                    placeholder="8 701 123 45 67"
                >
            </FormField>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving">
                Сохранить клиента
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { customersApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import { toastStore } from '@/stores/toast';

export default {
    name: 'CustomerForm',

    components: {
        BaseModal,
        FormField,
    },

    emits: ['close', 'saved'],

    data() {
        return {
            name: '',
            phone: '',
            errors: {},
            errorText: '',
            isSaving: false,
        };
    },

    methods: {
        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errors = {};
            this.errorText = '';

            try {
                const { data } = await customersApi.create({
                    name: this.name,
                    phone: this.phone,
                });

                toastStore.success('Клиент сохранён');
                this.$emit('saved', data);
            } catch (error) {
                this.errors = error.fields;
                this.errorText = Object.keys(error.fields).length === 0 ? error.message : '';
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>
