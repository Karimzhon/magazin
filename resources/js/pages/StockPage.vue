<template>
    <div class="page">
        <header class="page-header">
            <h1>Склад</h1>
        </header>

        <section class="card">
            <div class="card-toolbar">
                <SearchInput
                    v-model="search"
                    placeholder="Название или штрихкод"
                    @search="load"
                    @enter="load"
                />
                <SegmentedControl v-model="onlyLowStock" label="Какие товары показать" :options="filters" />
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Категория</th>
                        <th class="is-number">Предупреждать при</th>
                        <th class="is-number">Остаток</th>
                        <th class="is-action"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in list.items"
                        :key="product.id"
                        class="is-clickable"
                        tabindex="0"
                        @click="selectedProduct = product"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title">{{ product.name }}</td>
                        <td class="is-secondary">{{ product.category ?? '—' }}</td>
                        <td class="is-number is-secondary is-hidden-on-phone">{{ product.min_stock }}</td>
                        <td class="is-number is-main">
                            <StockBadge :product="product" />
                        </td>
                        <td class="is-action">
                            <ChevronRight :size="20" aria-hidden="true" />
                        </td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" :empty-text="emptyText" />
        </section>

        <ProductMovements
            v-if="selectedProduct"
            :product="selectedProduct"
            @close="selectedProduct = null"
        />
    </div>
</template>

<script>
import { ChevronRight } from '@lucide/vue';
import { productsApi } from '@/api';
import ListState from '@/components/base/ListState.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import ProductMovements from '@/components/products/ProductMovements.vue';
import StockBadge from '@/components/products/StockBadge.vue';
import { createList } from '@/utils/createList';

export default {
    name: 'StockPage',

    components: {
        ChevronRight,
        ListState,
        ProductMovements,
        SearchInput,
        SegmentedControl,
        StockBadge,
    },

    data() {
        return {
            list: createList(productsApi.list),
            search: '',
            onlyLowStock: false,
            selectedProduct: null,
        };
    },

    computed: {
        filters() {
            const lowStockCount = this.list.extra.low_stock_count ?? 0;

            return [
                { value: false, label: 'Все товары' },
                { value: true, label: `Заканчиваются: ${lowStockCount}` },
            ];
        },

        emptyText() {
            if (this.search) {
                return 'Ничего не найдено';
            }

            return this.onlyLowStock ? 'Всего хватает' : 'На складе пока пусто';
        },
    },

    watch: {
        onlyLowStock() {
            this.load();
        },
    },

    mounted() {
        this.load();
    },

    methods: {
        load() {
            this.list.load({
                search: this.search,
                low_stock: this.onlyLowStock ? 1 : 0,
            });
        },
    },
};
</script>
