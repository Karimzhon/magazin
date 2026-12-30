<template>
    <BaseModal :title="title" size="small" @close="$emit('close')">
        <form class="form" @submit.prevent="save">
            <FormField v-slot="{ id }" label="Сумма, ₸" :error="errors.amount">
                <NumberInput :id="id" v-model="form.amount" autofocus />
            </FormField>
            <FormField
                v-slot="{ id }"
                label="Причина"
                :hint="reasonHint"
                :error="errors.reason"
            >
                <input :id="id" v-model="form.reason" class="input" autocomplete="off">
            </FormField>
            <SegmentedControl v-model="form.payment_method" label="Способ оплаты" :options="paymentMethods" />
            <FormField v-slot="{ id }" label="Дата" :error="errors.date">
                <input :id="id" v-model="form.date" class="input" type="date" :max="today">
            </FormField>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving">
                Сохранить
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { cashApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { toastStore } from '@/stores/toast';
import { toIsoDate } from '@/utils/format';
import { CASH_OR_TRANSFER } from '@/utils/labels';
import { createOperationKey } from '@/utils/operationKey';

export default {
    name: 'CashOperationForm',

    components: {
        BaseModal,
        FormField,
        NumberInput,
        SegmentedControl,
    },

    props: {
        // income или expense
        type: {
            type: String,
            required: true,
        },
    },

    emits: ['close', 'saved'],

    data() {
        const today = toIsoDate(new Date());

        return {
            form: {
                operation_key: createOperationKey(),
                type: this.type,
                amount: null,
                reason: '',
                payment_method: 'cash',
                date: today,
            },
            today,
            paymentMethods: CASH_OR_TRANSFER,
            errors: {},
            errorText: '',
            isSaving: false,
        };
    },

    computed: {
        title() {
            return this.type === 'income' ? 'Новый доход' : 'Новый расход';
        },

        reasonHint() {
            return this.type === 'income' ? 'Например, внесли в кассу' : 'Например, аренда или зарплата';
        },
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
                await cashApi.create(this.form);

                toastStore.success(this.type === 'income' ? 'Доход записан' : 'Расход записан');
                this.$emit('saved');
            } catch (error) {
                this.errors = error.fields;
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>
