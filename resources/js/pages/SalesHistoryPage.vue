<template>
    <div class="page">
        <header class="page-header">
            <h1>История продаж</h1>
            <p v-if="list.isLoaded" class="sales-total">
                Продано на <strong>{{ formatMoney(list.extra.total) }}</strong>
            </p>
        </header>

        <section class="card">
            <div class="card-toolbar">
                <SearchInput
                    v-model="search"
                    placeholder="Товар, клиент или номер продажи"
                    @search="load"
                    @enter="load"
                />
                <DateFilter @change="onRangeChange" />
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Продажа</th>
                        <th>Дата и время</th>
                        <th>Товары</th>
                        <th>Клиент</th>
                        <th>Оплата</th>
                        <th class="is-number">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sale in list.items"
                        :key="sale.id"
                        class="is-clickable"
                        tabindex="0"
                        @click="selectedSale = sale"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title">
                            №{{ sale.id }}
                        </td>
                        <td class="is-secondary is-nowrap">{{ formatDateTime(sale.created_at) }}</td>
                        <td>{{ describeItems(sale.items) }}</td>
                        <td :class="{ 'is-hidden-on-phone': !sale.customer }">{{ sale.customer?.name ?? '—' }}</td>
                        <td class="is-side">
                            <span :class="{ 'text-danger': sale.payment_method === 'debt' }">
                                {{ labels[sale.payment_method] }}
                            </span>
                            <span v-if="isPartlyPaid(sale)" class="partly-paid">
                                оплачено {{ formatMoney(sale.total - sale.debt_amount) }}
                            </span>
                        </td>
                        <td class="is-number is-main">{{ formatMoney(sale.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" empty-text="Продаж не найдено" />
        </section>

        <SaleDetails v-if="selectedSale" :sale="selectedSale" @close="selectedSale = null" />
    </div>
</template>

<script>
import { salesApi } from '@/api';
import DateFilter from '@/components/base/DateFilter.vue';
import ListState from '@/components/base/ListState.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SaleDetails from '@/components/sales/SaleDetails.vue';
import { createList } from '@/utils/createList';
import { describeItems, formatDateTime, formatMoney } from '@/utils/format';
import { PAYMENT_LABELS } from '@/utils/labels';

export default {
    name: 'SalesHistoryPage',

    components: {
        DateFilter,
        ListState,
        SaleDetails,
        SearchInput,
    },

    data() {
        return {
            list: createList(salesApi.list),
            labels: PAYMENT_LABELS,
            search: '',
            range: {},
            selectedSale: null,
        };
    },

    mounted() {
        this.load();
    },

    methods: {
        describeItems,
        formatDateTime,
        formatMoney,

        isPartlyPaid(sale) {
            return sale.debt_amount > 0 && sale.debt_amount < sale.total;
        },

        load() {
            this.list.load({ search: this.search, ...this.range });
        },

        onRangeChange(range) {
            this.range = range;
            this.load();
        },
    },
};
</script>

<style lang="scss" scoped>
.partly-paid {
    display: block;
    color: var(--color-muted);
    font-size: 14px;
}

.sales-total strong {
    font-size: 20px;
}
</style>
