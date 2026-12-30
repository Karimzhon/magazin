<template>
    <BaseModal :title="`Продажа №${sale.id}`" @close="$emit('close')">
        <p class="text-muted">{{ formatDateTime(sale.created_at) }}</p>
        <p v-if="sale.customer" class="sale-customer">
            {{ sale.customer.name }}, {{ formatPhone(sale.customer.phone) }}
        </p>
        <DocumentItems :items="sale.items" />
        <dl class="sale-summary">
            <template v-for="line in summary" :key="line.label">
                <dt>{{ line.label }}</dt>
                <dd>{{ formatMoney(line.amount) }}</dd>
            </template>
            <dt class="sale-total">Итого</dt>
            <dd class="sale-total">{{ formatMoney(sale.total) }}</dd>
            <template v-for="line in payments" :key="line.label">
                <dt>{{ line.label }}</dt>
                <dd>{{ formatMoney(line.amount) }}</dd>
            </template>
        </dl>
        <button type="button" class="button button-secondary button-wide print-button" @click="printing.print(sale)">
            <Printer :size="20" aria-hidden="true" />
            Напечатать чек
        </button>
    </BaseModal>
</template>

<script>
import { Printer } from '@lucide/vue';
import BaseModal from '@/components/base/BaseModal.vue';
import DocumentItems from '@/components/DocumentItems.vue';
import { printingStore } from '@/stores/printing';
import { formatDateTime, formatMoney, formatPhone } from '@/utils/format';
import { getPaymentLines } from '@/utils/labels';

export default {
    name: 'SaleDetails',

    components: {
        BaseModal,
        DocumentItems,
        Printer,
    },

    props: {
        sale: {
            type: Object,
            required: true,
        },
    },

    emits: ['close'],

    data() {
        return {
            printing: printingStore,
        };
    },

    computed: {
        summary() {
            if (this.sale.discount === 0) {
                return [];
            }

            return [
                { label: 'Сумма', amount: this.sale.subtotal },
                { label: 'Скидка', amount: -this.sale.discount },
            ];
        },

        payments() {
            return getPaymentLines(this.sale);
        },
    },

    methods: {
        formatDateTime,
        formatMoney,
        formatPhone,
    },
};
</script>

<style lang="scss" scoped>
.sale-customer {
    margin-top: 4px;
    font-weight: 500;
}

.sale-summary {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 8px 16px;
    margin: 16px 0 0;

    dd {
        margin: 0;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
}

.print-button {
    margin-top: 20px;
}

.sale-total {
    font-size: 20px;
    font-weight: 650;
}
</style>
