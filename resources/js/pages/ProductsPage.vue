<template>
    <div class="page">
        <header class="page-header">
            <h1>Номенклатура</h1>
            <div class="page-header-actions">
                <button type="button" class="button button-secondary" @click="isDirectoryOpen = true">
                    Бренды и категории
                </button>
                <button type="button" class="button" @click="openNew">
                    <Plus :size="20" />
                    Добавить товар
                </button>
            </div>
        </header>

        <section class="card">
            <div class="card-toolbar">
                <SearchInput
                    v-model="search"
                    placeholder="Название или штрихкод"
                    @search="load"
                    @enter="load"
                />
                <select v-model="brandId" class="input select filter" aria-label="Бренд" @change="load">
                    <option value="">Все бренды</option>
                    <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
                </select>
                <select v-model="categoryId" class="input select filter" aria-label="Категория" @change="load">
                    <option value="">Все категории</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">
                        {{ category.name }}
                    </option>
                </select>
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th class="is-hidden-on-tablet">Бренд</th>
                        <th>Категория</th>
                        <th class="is-hidden-on-tablet">Штрихкод</th>
                        <th class="is-number">Закупка</th>
                        <th class="is-number">Продажа</th>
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
                        @click="openProduct(product)"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title is-tall">
                            <span class="product">
                                <ProductThumb :product="product" />
                                <span>
                                    {{ product.name }}
                                    <span class="product-details">{{ describeProduct(product) }}</span>
                                </span>
                            </span>
                        </td>
                        <td class="is-secondary is-hidden-on-tablet">{{ product.brand ?? '—' }}</td>
                        <td class="is-secondary is-hidden-on-phone">{{ product.category ?? '—' }}</td>
                        <td class="is-secondary is-hidden-on-tablet">{{ product.barcode ?? '—' }}</td>
                        <td class="is-number is-secondary is-hidden-on-phone">{{ formatMoney(product.purchase_price) }}</td>
                        <td class="is-number is-main">{{ formatMoney(product.sale_price) }}</td>
                        <td class="is-number is-side">
                            <StockBadge :product="product" />
                        </td>
                        <td class="is-action">
                            <button
                                type="button"
                                class="icon-button"
                                :aria-label="`Напечатать этикетку: ${product.name}`"
                                title="Напечатать этикетку"
                                @click.stop="labelProduct = product"
                                @keydown.enter.stop
                            >
                                <Tag :size="20" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" :empty-text="emptyText">
                <button v-if="!isFiltered" type="button" class="button" @click="openNew">
                    Добавить товар
                </button>
            </ListState>
        </section>

        <ProductForm
            v-if="isFormOpen"
            :product="selectedProduct"
            @close="isFormOpen = false"
            @saved="onChanged"
            @deleted="onChanged"
            @updated="load"
        />
        <LabelModal
            v-if="labelProduct"
            :product="labelProduct"
            @close="labelProduct = null"
            @updated="onBarcodeCreated"
        />
        <DirectoryModal v-if="isDirectoryOpen" @close="isDirectoryOpen = false" @changed="onDirectoryChanged" />
    </div>
</template>

<script>
import { Plus, Tag } from '@lucide/vue';
import { directoriesApi, productsApi } from '@/api';
import ListState from '@/components/base/ListState.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import LabelModal from '@/components/labels/LabelModal.vue';
import DirectoryModal from '@/components/products/DirectoryModal.vue';
import ProductForm from '@/components/products/ProductForm.vue';
import ProductThumb from '@/components/products/ProductThumb.vue';
import StockBadge from '@/components/products/StockBadge.vue';
import { toastStore } from '@/stores/toast';
import { createList } from '@/utils/createList';
import { describeProduct, formatMoney } from '@/utils/format';

export default {
    name: 'ProductsPage',

    components: {
        DirectoryModal,
        LabelModal,
        ListState,
        Plus,
        ProductForm,
        ProductThumb,
        SearchInput,
        StockBadge,
        Tag,
    },

    data() {
        return {
            list: createList(productsApi.list),
            search: '',
            brandId: '',
            categoryId: '',
            brands: [],
            categories: [],
            selectedProduct: null,
            labelProduct: null,
            isFormOpen: false,
            isDirectoryOpen: false,
        };
    },

    computed: {
        isFiltered() {
            return Boolean(this.search || this.brandId || this.categoryId);
        },

        emptyText() {
            return this.isFiltered ? 'Ничего не найдено' : 'Товаров пока нет. Добавьте первый';
        },
    },

    mounted() {
        this.load();
        this.loadDirectories();
    },

    methods: {
        describeProduct,
        formatMoney,

        load() {
            this.list.load({
                search: this.search,
                brand_id: this.brandId,
                category_id: this.categoryId,
            });
        },

        async loadDirectories() {
            try {
                const [brands, categories] = await Promise.all([
                    directoriesApi.list('brands'),
                    directoriesApi.list('categories'),
                ]);

                this.brands = brands.data;
                this.categories = categories.data;
            } catch (error) {
                toastStore.error(error.message);
            }
        },

        onDirectoryChanged() {
            this.loadDirectories();
            this.load();
        },

        openNew() {
            this.selectedProduct = null;
            this.isFormOpen = true;
        },

        openProduct(product) {
            this.selectedProduct = product;
            this.isFormOpen = true;
        },

        onBarcodeCreated(product) {
            this.labelProduct = product;
            this.load();
        },

        onChanged() {
            this.isFormOpen = false;
            this.load();
            this.loadDirectories();
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.filter {
    flex: 0 1 200px;
    width: auto;

    @include tablet {
        flex: 1;
    }

    @include phone {
        width: calc(50% - 6px);
        flex: 0 0 auto;
    }
}

.product {
    display: flex;
    align-items: center;
    gap: 12px;
}

.product-details {
    display: block;
    color: var(--color-muted);
    font-size: 14px;
    font-weight: 400;
}
</style>
