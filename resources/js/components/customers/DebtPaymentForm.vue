<template>
    <BaseModal title="Оплата долга" size="small" @close="$emit('close')">
        <form class="form" @submit.prevent="save">
            <p>
                {{ customer.name }}, осталось оплатить
                <strong>{{ formatMoney(customer.remaining_debt) }}</strong>
            </p>
            <FormField v-slot="{ id }" label="Сколько оплатил, ₸">
                <NumberInput :id="id" v-model="amount" autofocus />
            </FormField>
            <button type="button" class="text-button" @click="amount = customer.remaining_debt">
                Оплатил весь долг
            </button>
            <SegmentedControl v-model="paymentMethod" label="Способ оплаты" :options="paymentMethods" />

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving || !amount">
                Принять оплату
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { customersApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { toastStore } from '@/stores/toast';
import { formatMoney } from '@/utils/format';
import { CASH_OR_TRANSFER } from '@/utils/labels';
import { createOperationKey } from '@/utils/operationKey';

export default {
    name: 'DebtPaymentForm',

    components: {
        BaseModal,
        FormField,
        NumberInput,
        SegmentedControl,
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
            paymentMethod: 'cash',
            paymentMethods: CASH_OR_TRANSFER,
            operationKey: createOperationKey(),
            errorText: '',
            isSaving: false,
        };
    },

    methods: {
        formatMoney,

        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                await customersApi.acceptPayment(this.customer.id, {
                    operation_key: this.operationKey,
                    amount: this.amount,
                    payment_method: this.paymentMethod,
                });

                toastStore.success(`Оплата ${formatMoney(this.amount)} принята`);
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
