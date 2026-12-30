<template>
    <div class="page">
        <header class="page-header">
            <h1>Поступление</h1>
            <div class="page-header-actions">
                <RouterLink to="/receipts/new" class="button">
                    <Plus :size="20" />
                    {{ draft.items.length > 0 ? 'Продолжить поступление' : 'Новое поступление' }}
                </RouterLink>
            </div>
        </header>

        <section class="card">
            <div class="card-toolbar">
                <DateFilter @change="load" />
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Поступление</th>
                        <th>Дата</th>
                        <th>Товары</th>
                        <th>Комментарий</th>
                        <th class="is-number">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="receipt in list.items"
                        :key="receipt.id"
                        class="is-clickable"
                        tabindex="0"
                        @click="$router.push(`/receipts/${receipt.id}`)"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title">
                            №{{ receipt.id }}
                        </td>
                        <td class="is-secondary is-nowrap">{{ formatDateTime(receipt.created_at) }}</td>
                        <td>{{ describeReceipt(receipt) }}</td>
                        <td class="is-secondary is-hidden-on-phone">{{ receipt.comment ?? '—' }}</td>
                        <td class="is-number is-main">{{ formatMoney(receipt.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" empty-text="Поступлений нет" />
        </section>
    </div>
</template>

<script>
import { Plus } from '@lucide/vue';
import { receiptsApi } from '@/api';
import DateFilter from '@/components/base/DateFilter.vue';
import ListState from '@/components/base/ListState.vue';
import { receiptDraftStore } from '@/stores/receiptDraft';
import { createList } from '@/utils/createList';
import { describeItems, formatDateTime, formatMoney } from '@/utils/format';

export default {
    name: 'ReceiptsPage',

    components: {
        DateFilter,
        ListState,
        Plus,
    },

    data() {
        return {
            list: createList(receiptsApi.list),
            draft: receiptDraftStore,
        };
    },

    mounted() {
        this.load();
    },

    methods: {
        formatDateTime,
        formatMoney,

        load(range) {
            this.list.load(range);
        },

        /**
         * Убранные позиции в кратком списке не показываем.
         */
        describeReceipt(receipt) {
            const items = receipt.items.filter((item) => !item.is_removed);

            return items.length > 0 ? describeItems(items) : 'Все товары убраны';
        },
    },
};
</script>
