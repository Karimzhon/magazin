<template>
    <BaseModal title="Новый долг" size="small" @close="$emit('close')">
        <form class="form" @submit.prevent="save">
            <p>
                {{ customer.name }}, {{ formatPhone(customer.phone) }}
            </p>
            <FormField v-slot="{ id }" label="Сумма долга, ₸">
                <NumberInput :id="id" v-model="amount" autofocus />
            </FormField>
            <FormField v-slot="{ id }" label="За что" hint="Продажу в долг записывать не нужно, она попадает сюда сама">
                <input :id="id" v-model="comment" class="input" autocomplete="off">
            </FormField>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving || !amount">
                Записать долг
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { customersApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import { toastStore } from '@/stores/toast';
import { formatPhone } from '@/utils/format';
import { createOperationKey } from '@/utils/operationKey';

export default {
    name: 'DebtForm',

    components: {
        BaseModal,
        FormField,
        NumberInput,
    },

    props: {
        customer: {
            type: Object,
            required: true,
        },
    },

    emits: ['close', 'saved'],

    data() {
        return {
            amount: null,
            comment: '',
            operationKey: createOperationKey(),
            errorText: '',
            isSaving: false,
        };
    },

    methods: {
        formatPhone,

        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                await customersApi.addDebt(this.customer.id, {
                    operation_key: this.operationKey,
                    amount: this.amount,
                    comment: this.comment,
                });

                toastStore.success('Долг записан');
                this.$emit('saved');
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>
