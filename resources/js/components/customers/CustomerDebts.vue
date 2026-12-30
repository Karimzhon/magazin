<template>
    <section class="card customer" aria-label="Долги клиента">
        <p v-if="errorText" class="form-error">{{ errorText }}</p>
        <p v-else-if="!customer" class="text-muted">Загрузка…</p>

        <template v-else>
            <header>
                <h2 class="customer-name">{{ customer.name }}</h2>
                <a class="customer-phone" :href="`tel:+${customer.phone}`">
                    {{ formatPhone(customer.phone) }}
                </a>
            </header>

            <dl class="totals">
                <div>
                    <dt>Весь долг</dt>
                    <dd>{{ formatMoney(customer.debt_total) }}</dd>
                </div>
                <div>
                    <dt>Оплачено</dt>
                    <dd>{{ formatMoney(customer.paid_total) }}</dd>
                </div>
                <div>
                    <dt>Осталось</dt>
                    <dd :class="{ 'text-danger': customer.remaining_debt > 0 }">
                        {{ formatMoney(customer.remaining_debt) }}
                    </dd>
                </div>
            </dl>

            <div class="actions">
                <button
                    v-if="customer.remaining_debt > 0"
                    type="button"
                    class="button"
                    @click="isPaymentOpen = true"
                >
                    Принять оплату
                </button>
                <button type="button" class="button button-secondary" @click="isDebtFormOpen = true">
                    <Plus :size="20" />
                    Добавить долг
                </button>
            </div>

            <SegmentedControl v-model="tab" label="История клиента" :options="tabs" />

            <template v-if="tab === 'debts'">
                <table v-if="debts.length > 0" class="data-table debts">
                    <thead>
                        <tr>
                            <th>За что</th>
                            <th class="is-number">Долг</th>
                            <th class="is-number">Оплачено</th>
                            <th class="is-number">Осталось</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="debt in debts" :key="debt.id">
                            <td class="is-title">
                                <div>
                                    {{ getDebtTitle(debt) }}
                                    <p class="record-date">{{ formatDateTime(debt.created_at) }}</p>
                                </div>
                            </td>
                            <td class="is-number is-secondary is-side">{{ formatMoney(debt.amount) }}</td>
                            <td class="is-number is-secondary is-hidden-on-phone">{{ formatMoney(debt.paid_amount) }}</td>
                            <td class="is-number is-main">
                                <template v-if="debt.remaining_amount > 0">{{ formatMoney(debt.remaining_amount) }}</template>
                                <span v-else class="text-income">Закрыт</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="records-empty">Долгов нет</p>
            </template>

            <template v-else>
                <ul v-if="records.length > 0" class="records">
                    <li v-for="record in records" :key="record.id" class="record">
                        <div>
                            <p class="record-title">{{ record.title }}</p>
                            <p class="record-date">{{ formatDateTime(record.date) }}</p>
                        </div>
                        <div class="record-numbers">
                            <strong>{{ formatMoney(record.amount) }}</strong>
                            <p class="record-date">{{ record.note }}</p>
                        </div>
                    </li>
                </ul>
                <p v-else class="records-empty">Пока пусто</p>
            </template>
        </template>

        <DebtForm
            v-if="isDebtFormOpen"
            :customer="customer"
            @close="isDebtFormOpen = false"
            @saved="onChanged('debts')"
        />
        <DebtPaymentForm
            v-if="isPaymentOpen"
            :customer="customer"
            @close="isPaymentOpen = false"
            @saved="onChanged('debts')"
        />
    </section>
</template>

<script>
import { Plus } from '@lucide/vue';
import { customersApi } from '@/api';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { describeItems, formatDateTime, formatMoney, formatPhone } from '@/utils/format';
import { PAYMENT_LABELS } from '@/utils/labels';
import DebtForm from './DebtForm.vue';
import DebtPaymentForm from './DebtPaymentForm.vue';

/**
 * Клиент и связанные с ним записи: долги, оплаты и покупки.
 */
export default {
    name: 'CustomerDebts',

    components: {
        DebtForm,
        DebtPaymentForm,
        Plus,
        SegmentedControl,
    },

    props: {
        customerId: {
            type: Number,
            required: true,
        },
    },

    emits: ['changed'],

    data() {
        return {
            customer: null,
            sales: [],
            debts: [],
            payments: [],
            tab: 'debts',
            tabs: [
                { value: 'debts', label: 'Долги' },
                { value: 'payments', label: 'Оплаты' },
                { value: 'sales', label: 'Покупки' },
            ],
            isDebtFormOpen: false,
            isPaymentOpen: false,
            errorText: '',
        };
    },

    computed: {
        records() {
            if (this.tab === 'sales') {
                return this.sales.map((sale) => ({
                    id: sale.id,
                    title: describeItems(sale.items),
                    date: sale.created_at,
                    amount: sale.total,
                    note: PAYMENT_LABELS[sale.payment_method],
                }));
            }

            return this.payments.map((payment) => ({
                id: payment.id,
                title: 'Оплата долга',
                date: payment.created_at,
                amount: payment.amount,
                note: PAYMENT_LABELS[payment.payment_method],
            }));
        },
    },

    mounted() {
        this.load();
    },

    methods: {
        formatDateTime,
        formatMoney,
        formatPhone,

        getDebtTitle(debt) {
            if (debt.sale_id) {
                return `Продажа №${debt.sale_id}`;
            }

            return debt.comment || 'Долг без продажи';
        },

        async load() {
            try {
                const { data, sales, debts, payments } = await customersApi.get(this.customerId);

                this.customer = data;
                this.sales = sales;
                this.debts = debts;
                this.payments = payments;
            } catch (error) {
                this.errorText = error.message;
            }
        },

        onChanged(tab) {
            this.isDebtFormOpen = false;
            this.isPaymentOpen = false;
            this.tab = tab;
            this.load();
            this.$emit('changed');
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.customer {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-content: start;
    gap: 20px;
    padding: 24px;

    @include phone {
        gap: 16px;
        padding: 16px;
    }
}

.customer-name {
    font-size: 22px;
    overflow-wrap: anywhere;
}

.customer-phone {
    display: inline-block;
    padding: 4px 0;
    color: var(--color-primary);
    text-decoration: none;

    &:hover {
        text-decoration: underline;
    }
}

.totals {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 40px;
    margin: 0;

    dt {
        color: var(--color-muted);
        font-size: 14px;
    }

    dd {
        margin: 2px 0 0;
        font-size: 20px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    @include phone {
        justify-content: space-between;
        gap: 12px;

        dd {
            font-size: 17px;
        }
    }
}

.actions {
    display: flex;
    gap: 12px;

    .button {
        flex: 1;
        padding: 0 10px;
    }

    @include phone {
        gap: 8px;

        svg {
            display: none;
        }
    }
}

// Таблица доходит до краёв карточки.
.debts {
    width: calc(100% + 48px);
    margin: 0 -24px -24px;

    td:first-child,
    th:first-child {
        padding-left: 24px;
    }

    td:last-child,
    th:last-child {
        padding-right: 24px;
    }

    @include phone {
        width: calc(100% + 32px);
        margin: 0 -16px -16px;

        td:first-child {
            padding-left: 0;
        }

        td:last-child {
            padding-right: 0;
        }

        // Сколько было всего, рядом с остатком.
        .is-side::before {
            content: 'из ';
        }
    }
}

.records-empty {
    padding: 24px 0;
    color: var(--color-muted);
    text-align: center;
}

.records {
    margin: 0;
    padding: 0;
    list-style: none;
}

.record {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-top: 1px solid var(--color-line);
}

.record-title {
    font-weight: 500;
}

.record-date {
    color: var(--color-muted);
    font-size: 14px;
    font-weight: 400;
}

.record-numbers {
    text-align: right;
    white-space: nowrap;
}
</style>
