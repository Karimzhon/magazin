<template>
    <div class="receipt" :class="{ 'is-narrow': settings.receipt_width === '58' }">
        <header class="receipt-header">
            <h1>{{ settings.shop_name }}</h1>
            <p v-if="settings.shop_address">{{ settings.shop_address }}</p>
            <p v-if="settings.shop_phone">{{ settings.shop_phone }}</p>
            <p class="receipt-title">Товарный чек №{{ sale.id }}</p>
            <p>{{ formatDateTime(sale.created_at) }}</p>
        </header>

        <section class="receipt-section">
            <div v-for="item in sale.items" :key="item.id" class="receipt-item">
                <p>{{ item.product_name }}</p>
                <p class="receipt-line">
                    <span>{{ item.quantity }} × {{ formatMoney(item.price) }}</span>
                    <span>{{ formatMoney(item.total) }}</span>
                </p>
            </div>
        </section>

        <section class="receipt-section">
            <template v-if="sale.discount > 0">
                <p class="receipt-line">
                    <span>Сумма</span>
                    <span>{{ formatMoney(sale.subtotal) }}</span>
                </p>
                <p class="receipt-line">
                    <span>Скидка</span>
                    <span>{{ formatMoney(-sale.discount) }}</span>
                </p>
            </template>
            <p class="receipt-line receipt-total">
                <span>Итого</span>
                <span>{{ formatMoney(sale.total) }}</span>
            </p>
            <p v-for="line in getPaymentLines(sale)" :key="line.label" class="receipt-line">
                <span>{{ line.label }}</span>
                <span>{{ formatMoney(line.amount) }}</span>
            </p>
        </section>

        <section v-if="sale.customer" class="receipt-section">
            <p>Клиент: {{ sale.customer.name }}</p>
            <p>{{ formatPhone(sale.customer.phone) }}</p>
        </section>

        <footer v-if="settings.receipt_footer" class="receipt-section receipt-footer">
            {{ settings.receipt_footer }}
        </footer>
    </div>
</template>

<script>
import { formatDateTime, formatMoney, formatPhone } from '@/utils/format';
import { getPaymentLines } from '@/utils/labels';

/**
 * Содержимое чека. Стили лежат в scss/receipt.scss.
 */
export default {
    name: 'ReceiptPaper',

    props: {
        sale: {
            type: Object,
            required: true,
        },
        settings: {
            type: Object,
            required: true,
        },
    },

    methods: {
        formatDateTime,
        formatMoney,
        formatPhone,
        getPaymentLines,
    },
};
</script>
