<template>
    <div class="product-select">
        <SearchInput
            v-model="search"
            :placeholder="placeholder"
            @search="load"
            @enter="onEnter"
        />
        <ul v-if="search && list.isLoaded" class="options">
            <li v-for="product in products" :key="product.id">
                <button type="button" class="option" @click="select(product)">
                    <ProductThumb :product="product" />
                    <span class="option-name">{{ product.name }}</span>
                    <span class="text-muted">{{ formatQuantity(product.stock) }}</span>
                </button>
            </li>
            <li v-if="canCreate">
                <button type="button" class="option option-new" @click="create">
                    Создать новый товар «{{ search }}»
                </button>
            </li>
            <li v-else-if="products.length === 0" class="option text-muted">Ничего не найдено</li>
        </ul>
    </div>
</template>

<script>
import { productsApi } from '@/api';
import SearchInput from '@/components/base/SearchInput.vue';
import { createList } from '@/utils/createList';
import { formatQuantity } from '@/utils/format';
import ProductThumb from './ProductThumb.vue';

/**
 * Поиск товара с выбором из списка.
 */
export default {
    name: 'ProductSelect',

    components: {
        ProductThumb,
        SearchInput,
    },

    props: {
        placeholder: {
            type: String,
            required: true,
        },
        canCreate: {
            type: Boolean,
            default: false,
        },

        // Товары, которые предлагать не нужно.
        excludedIds: {
            type: Array,
            default: () => [],
        },
    },

    emits: ['select', 'create'],

    data() {
        return {
            list: createList(productsApi.list),
            search: '',
        };
    },

    computed: {
        products() {
            return this.list.items.filter((product) => !this.excludedIds.includes(product.id));
        },
    },

    methods: {
        formatQuantity,

        async load() {
            if (this.search) {
                await this.list.load({ search: this.search });
            }
        },

        async onEnter() {
            await this.load();

            if (this.products.length === 1) {
                this.select(this.products[0]);
            }
        },

        select(product) {
            this.reset();
            this.$emit('select', product);
        },

        create() {
            this.$emit('create', this.search);
            this.reset();
        },

        /**
         * Старые результаты убираем: иначе при новом поиске
         * они мелькнут, и можно нажать не тот товар.
         */
        reset() {
            this.search = '';
            this.list = createList(productsApi.list);
        },
    },
};
</script>

<style lang="scss" scoped>
.options {
    max-height: 320px;
    margin: 8px 0 0;
    padding: 0;
    overflow-y: auto;
    border: 1px solid var(--color-line);
    border-radius: var(--radius);
    background: var(--color-surface);
    list-style: none;

    li + li {
        border-top: 1px solid var(--color-line);
    }
}

.option {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-height: 56px;
    padding: 8px 14px;
    border: 0;
    background: none;
    text-align: left;
}

button.option:hover {
    background: var(--color-hover);
}

.option-name {
    flex: 1;
    min-width: 0;
    font-weight: 500;
}

.option-new {
    color: var(--color-primary);
    font-weight: 600;
}
</style>
