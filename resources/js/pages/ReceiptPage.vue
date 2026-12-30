<template>
    <div class="page">
        <header class="page-header">
            <div>
                <RouterLink to="/receipts" class="back-link">
                    <ChevronLeft :size="22" aria-hidden="true" />
                    Все поступления
                </RouterLink>
                <h1>Поступление №{{ $route.params.receiptId }}</h1>
            </div>
        </header>

        <p v-if="!receipt && !errorText" class="text-muted">Загрузка…</p>
        <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

        <template v-if="receipt">
            <dl class="card document-details">
                <div>
                    <dt>Сумма</dt>
                    <dd class="is-total">{{ formatMoney(receipt.total) }}</dd>
                </div>
                <div>
                    <dt>Дата</dt>
                    <dd>{{ formatDateTime(receipt.created_at) }}</dd>
                </div>
                <div>
                    <dt>Оплата</dt>
                    <dd>{{ paymentLabel }}</dd>
                </div>
                <div v-if="receipt.comment">
                    <dt>Комментарий</dt>
                    <dd>{{ receipt.comment }}</dd>
                </div>
            </dl>

            <section class="card document-table">
                <table class="data-table is-form">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th class="is-number">Количество</th>
                            <th class="is-number">Цена закупки</th>
                            <th class="is-number">Сумма</th>
                            <th class="is-action"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in receipt.items" :key="item.id" :class="{ 'is-removed': item.is_removed }">
                            <td class="is-title">{{ item.product_name }}</td>
                            <td class="is-number" data-label="Количество">{{ formatQuantity(item.quantity) }}</td>
                            <td class="is-number" data-label="Цена закупки">{{ formatMoney(item.price) }}</td>
                            <td class="is-number" data-label="Сумма">{{ formatMoney(item.total) }}</td>
                            <td class="is-action">
                                <RemoveButton
                                    :name="item.product_name"
                                    :is-removed="item.is_removed"
                                    :is-disabled="isSaving"
                                    @toggle="toggleItem(item)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <p class="text-muted">
                Если убрать товар, остаток на складе и расход в ДДС пересчитаются. Его всегда можно восстановить.
            </p>
        </template>
    </div>
</template>

<script>
import { ChevronLeft } from '@lucide/vue';
import { receiptsApi } from '@/api';
import RemoveButton from '@/components/base/RemoveButton.vue';
import { toastStore } from '@/stores/toast';
import { formatDateTime, formatMoney, formatQuantity } from '@/utils/format';
import { PAYMENT_LABELS } from '@/utils/labels';

export default {
    name: 'ReceiptPage',

    components: {
        ChevronLeft,
        RemoveButton,
    },

    data() {
        return {
            receipt: null,
            isSaving: false,
            errorText: '',
        };
    },

    computed: {
        paymentLabel() {
            return PAYMENT_LABELS[this.receipt.payment_method];
        },
    },

    mounted() {
        this.load();
    },

    methods: {
        formatDateTime,
        formatMoney,
        formatQuantity,

        async load() {
            try {
                const { data } = await receiptsApi.get(this.$route.params.receiptId);

                this.receipt = data;
            } catch (error) {
                this.errorText = error.message;
            }
        },

        async toggleItem(item) {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = item.is_removed
                    ? await receiptsApi.restoreItem(this.receipt.id, item.id)
                    : await receiptsApi.removeItem(this.receipt.id, item.id);

                this.receipt = data;
                toastStore.success(item.is_removed ? 'Товар возвращён' : 'Товар убран из поступления');
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>
