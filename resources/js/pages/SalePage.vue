<template>
    <div class="sale">
        <section class="sale-products">
            <SearchInput
                ref="search"
                v-model="search"
                placeholder="Название или штрихкод"
                @search="load"
                @enter="onEnter"
            />

            <ul class="tiles">
                <li v-for="product in list.items" :key="product.id">
                    <button
                        type="button"
                        class="tile"
                        :class="{ 'is-in-cart': getCartQuantity(product) > 0 }"
                        @click="add(product)"
                    >
                        <span class="tile-main">
                            <ProductThumb :product="product" />
                            <span class="tile-name">
                                {{ product.name }}
                                <span class="tile-details">{{ describeProduct(product) }}</span>
                            </span>
                        </span>
                        <span class="tile-price">{{ formatMoney(product.sale_price) }}</span>
                        <StockBadge class="tile-stock" :product="product" />
                        <span v-if="getCartQuantity(product) > 0" class="tile-count">
                            {{ getCartQuantity(product) }}
                        </span>
                    </button>
                </li>
            </ul>

            <ListState class="tiles-state" :list="list" :empty-text="emptyText">
                <RouterLink v-if="!search && canOpenProducts" to="/products" class="button">
                    Перейти в номенклатуру
                </RouterLink>
            </ListState>
        </section>

        <aside class="sale-cart" :class="{ 'is-open': isCartOpen }">
            <SaleCart @close="isCartOpen = false" @sold="onSold" @outdated="load" />
        </aside>

        <button
            v-if="cart.items.length > 0 && !isCartOpen"
            type="button"
            class="button cart-opener"
            @click="isCartOpen = true"
        >
            <span>{{ cartTitle }}</span>
            <span>{{ formatMoney(cart.total) }}</span>
        </button>
    </div>
</template>

<script>
import { productsApi } from '@/api';
import ListState from '@/components/base/ListState.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import ProductThumb from '@/components/products/ProductThumb.vue';
import StockBadge from '@/components/products/StockBadge.vue';
import SaleCart from '@/components/sales/SaleCart.vue';
import { addToCart, cartStore } from '@/stores/cart';
import { sessionStore } from '@/stores/session';
import { toastStore } from '@/stores/toast';
import { createList } from '@/utils/createList';
import { describeProduct, formatMoney, pluralize } from '@/utils/format';

export default {
    name: 'SalePage',

    components: {
        ListState,
        ProductThumb,
        SaleCart,
        SearchInput,
        StockBadge,
    },

    data() {
        return {
            cart: cartStore,
            list: createList(productsApi.list),
            search: '',
            isCartOpen: false,
        };
    },

    computed: {
        // Продавцу номенклатура закрыта, кнопка ему не нужна.
        canOpenProducts() {
            return sessionStore.sections.some((section) => section.path === '/products');
        },

        cartTitle() {
            const { count } = this.cart;

            return `Чек: ${count} ${pluralize(count, 'товар', 'товара', 'товаров')}`;
        },

        emptyText() {
            return this.search ? 'В наличии ничего не нашлось' : 'Товаров в наличии нет';
        },
    },

    mounted() {
        this.load();
        this.focusSearch();
    },

    methods: {
        describeProduct,
        formatMoney,

        load() {
            this.list.load({ search: this.search, in_stock: 1 });
        },

        getCartQuantity(product) {
            const item = this.cart.items.find((cartItem) => cartItem.productId === product.id);

            return item?.quantity ?? 0;
        },

        add(product) {
            return addToCart(product);
        },

        /**
         * Сканер вводит штрихкод и нажимает Enter: товар сразу попадает в чек.
         */
        async onEnter(text) {
            if (text === '') {
                return;
            }

            // Поле очищается сразу, чтобы следующий код не приклеился к этому.
            this.search = '';

            try {
                const { data } = await productsApi.findByBarcode(text);

                this.add(data);
                this.load();
            } catch (error) {
                if (error.status !== 404) {
                    toastStore.error(error.message);

                    return;
                }

                this.searchByName(text);
            }
        },

        async searchByName(text) {
            this.search = text;
            await this.list.load({ search: text, in_stock: 1 });

            const { items } = this.list;

            if (items.length === 1 && this.add(items[0])) {
                this.search = '';
                this.load();
            }
        },

        onSold() {
            this.isCartOpen = false;
            this.search = '';
            this.load();
            this.focusSearch();
        },

        /**
         * На телефоне фокус открыл бы клавиатуру на пол-экрана.
         */
        focusSearch() {
            const hasMouse = window.matchMedia('(hover: hover)').matches;

            if (hasMouse) {
                this.$refs.search.focus();
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.sale {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 400px;
    align-items: start;

    @include tablet {
        grid-template-columns: minmax(0, 1fr) 340px;
    }

    @include phone {
        display: block;
    }
}

.sale-products {
    display: grid;
    gap: 20px;
    padding: 24px;

    @include tablet {
        padding: 20px;
    }

    @include phone {
        gap: 12px;
        padding: 16px 16px 96px;
    }
}

.tiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;

    @include phone {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}

.tile {
    position: relative;
    display: grid;
    grid-template-columns: 1fr auto;
    align-content: space-between;
    align-items: baseline;
    gap: 14px 8px;
    width: 100%;
    height: 100%;
    min-height: 112px;
    padding: 16px;
    border: 1px solid var(--color-line);
    border-radius: var(--radius-large);
    background: var(--color-surface);
    text-align: left;

    &:hover {
        border-color: #b9c3d6;
    }

    &:active {
        background: var(--color-primary-tint);
    }

    &.is-in-cart {
        border-color: var(--color-primary);
        box-shadow: inset 0 0 0 1px var(--color-primary);
    }

    @include phone {
        gap: 6px 12px;
        min-height: 0;
        padding: 14px 16px;
        border-radius: var(--radius);
    }
}

.tile-main {
    display: flex;
    grid-column: 1 / -1;
    align-items: flex-start;
    gap: 12px;
}

.tile-details {
    display: block;
    color: var(--color-muted);
    font-size: 14px;
    font-weight: 400;
}

.tile-name {
    display: -webkit-box;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    font-weight: 500;
    line-height: 1.35;
    overflow-wrap: anywhere;
    text-wrap: pretty;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
}

.tile-price {
    font-size: 18px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.tile-stock {
    color: var(--color-muted);
    font-size: 14px;
}

.tiles-state {
    border-top: 0;
}

.tile-count {
    position: absolute;
    top: -6px;
    right: -6px;
    min-width: 26px;
    padding: 0 8px;
    border-radius: 13px;
    background: var(--color-primary);
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    line-height: 26px;
    text-align: center;
}

// Чек занимает всю правую сторону, кнопка продажи всегда внизу.
.sale-cart {
    position: sticky;
    top: var(--top-bar-height);
    height: calc(100vh - var(--top-bar-height) - var(--keyboard-height));
    overflow-y: auto;
    scroll-padding: 40px 0 16px;
    border-left: 1px solid var(--color-line);
    background: var(--color-surface);

    @include phone {
        position: fixed;
        inset: 0 0 var(--keyboard-height);
        z-index: 15;
        display: none;
        height: auto;
        border-left: 0;

        &.is-open {
            display: block;
        }
    }
}

.cart-opener {
    display: none;

    @include phone {
        position: fixed;
        right: 16px;
        bottom: calc(env(safe-area-inset-bottom) + var(--keyboard-height) + 12px);
        left: 16px;
        z-index: 10;
        display: flex;
        justify-content: space-between;
        min-height: 56px;
        box-shadow: var(--shadow-floating);
        font-size: 17px;
    }
}
</style>
