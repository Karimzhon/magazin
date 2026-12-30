<template>
    <div class="page">
        <header class="page-header">
            <h1>Движение денег</h1>
            <div class="page-header-actions">
                <button type="button" class="button button-secondary" @click="formType = 'income'">
                    <Plus :size="20" />
                    Доход
                </button>
                <button type="button" class="button button-secondary" @click="formType = 'expense'">
                    <Minus :size="20" />
                    Расход
                </button>
            </div>
        </header>

        <dl v-if="summary" class="card balance">
            <div>
                <dt>Сейчас денег</dt>
                <dd class="balance-main" :class="{ 'text-danger': balance < 0 }">
                    {{ formatMoney(balance) }}
                </dd>
            </div>
            <div>
                <dt>Наличными</dt>
                <dd>{{ formatMoney(summary.balance_cash) }}</dd>
            </div>
            <div>
                <dt>На счёте</dt>
                <dd>{{ formatMoney(summary.balance_transfer) }}</dd>
            </div>
        </dl>

        <section class="card">
            <div class="card-toolbar">
                <DateFilter @change="load" />
                <p v-if="summary" class="period-totals">
                    <span>
                        Доходы <strong>{{ formatMoney(summary.income) }}</strong>
                    </span>
                    <span>
                        Расходы <strong>{{ formatMoney(summary.expense) }}</strong>
                    </span>
                </p>
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Причина</th>
                        <th>Дата</th>
                        <th>Способ оплаты</th>
                        <th class="is-number">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="operation in list.items" :key="operation.id">
                        <td class="is-title">{{ operation.reason }}</td>
                        <td class="is-secondary is-nowrap">{{ formatDateTime(operation.operated_at) }}</td>
                        <td class="is-secondary is-side">{{ labels[operation.payment_method] }}</td>
                        <td class="is-number is-main">
                            <span :class="{ 'text-income': operation.type === 'income' }">
                                {{ operation.type === 'income' ? '+' : '−' }}{{ formatMoney(operation.amount) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" empty-text="Операций нет" />
        </section>

        <CashOperationForm
            v-if="formType"
            :type="formType"
            @close="formType = ''"
            @saved="onSaved"
        />
    </div>
</template>

<script>
import { Minus, Plus } from '@lucide/vue';
import { cashApi } from '@/api';
import DateFilter from '@/components/base/DateFilter.vue';
import ListState from '@/components/base/ListState.vue';
import CashOperationForm from '@/components/cash/CashOperationForm.vue';
import { createList } from '@/utils/createList';
import { formatDateTime, formatMoney } from '@/utils/format';
import { PAYMENT_LABELS } from '@/utils/labels';

export default {
    name: 'CashFlowPage',

    components: {
        CashOperationForm,
        DateFilter,
        ListState,
        Minus,
        Plus,
    },

    data() {
        return {
            list: createList(cashApi.list),
            labels: PAYMENT_LABELS,
            formType: '',
        };
    },

    computed: {
        summary() {
            return this.list.extra.summary;
        },

        balance() {
            return this.summary.balance_cash + this.summary.balance_transfer;
        },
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

        onSaved() {
            this.formType = '';
            this.load();
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.balance {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 16px 56px;
    margin: 0;
    padding: 20px 24px;

    dt {
        color: var(--color-muted);
        font-size: 14px;
    }

    dd {
        margin: 2px 0 0;
        font-size: 20px;
        font-weight: 600;
        line-height: 1.3;
        font-variant-numeric: tabular-nums;
    }

    .balance-main {
        font-size: 32px;
        font-weight: 680;
        line-height: 1.15;
        letter-spacing: -0.02em;
    }

    @include phone {
        gap: 16px 32px;
        padding: 16px;

        div:first-child {
            width: 100%;
        }
    }
}

.period-totals {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 24px;
    margin-left: auto;
    color: var(--color-muted);

    strong {
        margin-left: 4px;
        color: var(--color-ink);
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    @include phone {
        justify-content: space-between;
        width: 100%;
        margin-left: 0;
        padding: 4px;
        font-size: 15px;
    }
}
</style>
