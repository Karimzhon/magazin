<template>
    <div class="page">
        <header class="page-header" :class="{ 'is-hidden-with-customer': customerId }">
            <div>
                <h1>Долги клиентов</h1>
                <p v-if="list.isLoaded" class="text-muted">
                    Всего должны {{ formatMoney(list.extra.remaining_total) }}
                </p>
            </div>
            <div class="page-header-actions">
                <button type="button" class="button" @click="isFormOpen = true">
                    <Plus :size="20" />
                    Новый клиент
                </button>
            </div>
        </header>

        <div class="columns">
            <section class="card customers" :class="{ 'is-hidden-with-customer': customerId }">
                <div class="card-toolbar customers-toolbar">
                    <SearchInput
                        v-model="search"
                        placeholder="Телефон или имя"
                        @search="load"
                        @enter="load"
                    />
                    <SegmentedControl v-model="onlyDebtors" label="Каких клиентов показать" :options="filters" />
                </div>

                <ul v-if="list.items.length > 0" class="customers-list">
                    <li v-for="customer in list.items" :key="customer.id">
                        <RouterLink
                            :to="`/debts/${customer.id}`"
                            class="customer-link"
                            active-class="is-active"
                        >
                            <span class="customer-name">{{ customer.name }}</span>
                            <span v-if="customer.remaining_debt > 0" class="customer-debt">
                                {{ formatMoney(customer.remaining_debt) }}
                            </span>
                            <span v-else class="text-muted">Нет долга</span>
                            <span class="customer-phone">{{ formatPhone(customer.phone) }}</span>
                        </RouterLink>
                    </li>
                </ul>

                <ListState :list="list" :empty-text="emptyText">
                    <button v-if="!search && !onlyDebtors" type="button" class="button" @click="isFormOpen = true">
                        Добавить клиента
                    </button>
                </ListState>
            </section>

            <div class="details" :class="{ 'is-empty': !customerId }">
                <template v-if="customerId">
                    <RouterLink to="/debts" class="back-link">
                        <ChevronLeft :size="22" aria-hidden="true" />
                        Все клиенты
                    </RouterLink>
                    <CustomerDebts :key="customerId" :customer-id="customerId" @changed="load" />
                </template>
                <p v-else class="card details-empty text-muted">
                    Выберите клиента, чтобы увидеть его долги
                </p>
            </div>
        </div>

        <CustomerForm v-if="isFormOpen" @close="isFormOpen = false" @saved="onCustomerSaved" />
    </div>
</template>

<script>
import { ChevronLeft, Plus } from '@lucide/vue';
import { customersApi } from '@/api';
import ListState from '@/components/base/ListState.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import CustomerDebts from '@/components/customers/CustomerDebts.vue';
import CustomerForm from '@/components/customers/CustomerForm.vue';
import { createList } from '@/utils/createList';
import { formatMoney, formatPhone } from '@/utils/format';

/**
 * Слева клиенты, справа долги выбранного клиента.
 * На телефоне и планшете долги открываются отдельным экраном.
 */
export default {
    name: 'DebtsPage',

    components: {
        ChevronLeft,
        CustomerDebts,
        CustomerForm,
        ListState,
        Plus,
        SearchInput,
        SegmentedControl,
    },

    data() {
        return {
            list: createList(customersApi.list),
            search: '',
            onlyDebtors: false,
            filters: [
                { value: false, label: 'Все клиенты' },
                { value: true, label: 'Должники' },
            ],
            isFormOpen: false,
        };
    },

    computed: {
        customerId() {
            return Number(this.$route.params.customerId) || null;
        },

        emptyText() {
            if (this.search) {
                return 'Никого не нашли';
            }

            return this.onlyDebtors ? 'Никто не должен' : 'Клиентов пока нет';
        },
    },

    watch: {
        onlyDebtors() {
            this.load();
        },
    },

    mounted() {
        this.load();
    },

    methods: {
        formatMoney,
        formatPhone,

        load() {
            this.list.load({
                search: this.search,
                only_debtors: this.onlyDebtors ? 1 : 0,
            });
        },

        onCustomerSaved(customer) {
            this.isFormOpen = false;
            this.load();
            this.$router.push(`/debts/${customer.id}`);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.columns {
    display: grid;
    grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
    align-items: start;
    gap: 20px;

    @include tablet {
        grid-template-columns: minmax(0, 1fr);
    }
}

// На телефоне и планшете виден либо список, либо выбранный клиент.
.is-hidden-with-customer,
.details.is-empty {
    @include tablet {
        display: none;
    }
}

.customers {
    overflow: hidden;
}

.customers-toolbar {
    flex-direction: column;
    align-items: stretch;

    // В столбце поле не должно растягиваться в высоту.
    > * {
        flex: none;
    }
}

.customers-list {
    margin: 0;
    padding: 0;
    list-style: none;
}

.customer-link {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: baseline;
    gap: 2px 16px;
    padding: 14px 20px;
    border-top: 1px solid var(--color-line);
    color: inherit;
    text-decoration: none;

    &:hover {
        background: var(--color-hover);
    }

    &.is-active {
        background: var(--color-primary-tint);
    }

    @include phone {
        padding: 14px 16px;
    }
}

.customer-name {
    font-weight: 550;
    overflow-wrap: anywhere;
}

.customer-debt {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.customer-phone {
    color: var(--color-muted);
    font-size: 14px;
}

.details {
    position: sticky;
    top: calc(var(--top-bar-height) + 20px);
    min-width: 0;

    @include tablet {
        position: static;
    }
}

.details-empty {
    padding: 72px 24px;
    text-align: center;
}

.back-link {
    display: none;

    @include tablet {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        min-height: 44px;
        margin: -8px 0 8px -6px;
        color: var(--color-primary);
        font-weight: 550;
        text-decoration: none;
    }
}
</style>
