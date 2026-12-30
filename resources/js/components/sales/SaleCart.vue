<template>
    <section class="cart" aria-label="Чек">
        <header class="cart-header">
            <h2>Чек</h2>
            <button v-if="cart.items.length > 0" type="button" class="text-button" @click="clear">
                Очистить
            </button>
            <button type="button" class="icon-button cart-close" aria-label="Закрыть чек" @click="$emit('close')">
                <X :size="24" />
            </button>
        </header>

        <div v-if="cart.items.length === 0" class="cart-empty">
            <template v-if="cart.lastSale">
                <p>
                    Продажа №{{ cart.lastSale.id }} на {{ formatMoney(cart.lastSale.total) }} оформлена
                </p>
                <button type="button" class="button button-secondary" @click="printing.print(cart.lastSale)">
                    <Printer :size="20" aria-hidden="true" />
                    Напечатать чек
                </button>
            </template>
            <p class="text-muted">Нажмите на товар или отсканируйте штрихкод</p>
        </div>

        <template v-else>
            <div v-if="isCustomerVisible" class="customer">
                <CustomerPicker v-model="cart.customer" :is-focused="isPickerRequested" />
                <button
                    v-if="!cart.isDebt"
                    type="button"
                    class="text-button"
                    @click="removeCustomer"
                >
                    Продать без клиента
                </button>
            </div>
            <button v-else type="button" class="customer-button" @click="isPickerRequested = true">
                <UserPlus :size="18" aria-hidden="true" />
                Выбрать клиента
            </button>

            <ul class="cart-items">
                <li v-for="item in cart.items" :key="item.productId" class="cart-item">
                    <p class="cart-item-name">{{ item.name }}</p>
                    <button
                        type="button"
                        class="icon-button cart-item-remove"
                        :aria-label="`Убрать ${item.name}`"
                        @click="cart.remove(item.productId)"
                    >
                        <X :size="18" />
                    </button>
                    <QuantityInput v-model="item.quantity" class="cart-quantity" :max="item.stock" />
                    <div class="cart-item-total">
                        <strong>{{ formatMoney(item.price * item.quantity) }}</strong>
                        <span v-if="item.quantity > 1" class="text-muted">
                            по {{ formatMoney(item.price) }}
                        </span>
                    </div>
                </li>
            </ul>

            <div v-if="cart.suggestions.length > 0" class="suggestions">
                <p class="text-muted">С этим берут</p>
                <button
                    v-for="product in cart.suggestions"
                    :key="product.id"
                    type="button"
                    class="suggestion"
                    @click="addSuggestion(product)"
                >
                    <Plus :size="16" aria-hidden="true" />
                    <span class="suggestion-name">{{ product.name }}</span>
                    {{ formatMoney(product.sale_price) }}
                </button>
            </div>

            <div class="payment">
                <div class="payment-methods" role="group" aria-label="Способ оплаты">
                    <button
                        v-for="method in paymentMethods"
                        :key="method"
                        type="button"
                        class="payment-method"
                        :class="{ 'is-active': cart.paymentMethod === method }"
                        :aria-pressed="cart.paymentMethod === method"
                        @click="cart.paymentMethod = method"
                    >
                        {{ labels[method] }}
                    </button>
                </div>
                <button
                    type="button"
                    class="payment-method debt-button"
                    :class="{ 'is-active': cart.isDebt }"
                    :aria-pressed="cart.isDebt"
                    @click="cart.toggleDebt()"
                >
                    <Check v-if="cart.isDebt" :size="18" aria-hidden="true" />
                    В долг
                </button>

                <template v-if="cart.isDebt">
                    <p class="text-muted">Оплатил сейчас, можно оставить пустым:</p>
                    <div class="paid-fields">
                        <FormField v-if="cart.paymentMethod !== 'transfer'" v-slot="{ id }" label="Наличными, ₸">
                            <NumberInput :id="id" v-model="cart.paidCash" placeholder="0" />
                        </FormField>
                        <FormField v-if="cart.paymentMethod !== 'cash'" v-slot="{ id }" label="Переводом, ₸">
                            <NumberInput :id="id" v-model="cart.paidTransfer" placeholder="0" />
                        </FormField>
                    </div>
                </template>

                <div v-else-if="cart.paymentMethod === 'mixed'" class="paid-fields">
                    <FormField v-slot="{ id }" label="Наличными, ₸">
                        <NumberInput :id="id" v-model="cart.paidCash" />
                    </FormField>
                    <div class="rest">
                        <p>Переводом</p>
                        <strong>{{ formatMoney(Math.max(cart.payment.transfer, 0)) }}</strong>
                    </div>
                </div>
            </div>
        </template>

        <footer v-if="cart.items.length > 0" class="cart-footer">
            <p class="cart-line cart-total">
                <span>Итого</span>
                <strong>{{ formatMoney(cart.total) }}</strong>
            </p>
            <p v-if="cart.isDebt && cart.payment.debt > 0" class="cart-line text-danger">
                <span>Останется в долг</span>
                <strong>{{ formatMoney(cart.payment.debt) }}</strong>
            </p>
            <div class="cart-discount">
                <label for="cart-discount">
                    Скидка
                    <span v-if="cart.discount > 0" class="text-muted">−{{ formatMoney(cart.discount) }}</span>
                </label>
                <NumberInput id="cart-discount" v-model="cart.discountValue" placeholder="0" />
                <SegmentedControl v-model="cart.discountType" label="Вид скидки" :options="discountTypes" />
            </div>
            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>
            <p v-else-if="cart.hint" class="cart-hint">{{ cart.hint }}</p>
            <button
                type="button"
                class="button button-wide cart-submit"
                :disabled="isSaving || cart.hint !== ''"
                @click="submit"
            >
                {{ isSaving ? 'Оформляем…' : 'Оформить продажу' }}
            </button>
        </footer>
    </section>
</template>

<script>
import {
    Check,
    Plus,
    Printer,
    UserPlus,
    X,
} from '@lucide/vue';
import { productsApi, salesApi } from '@/api';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import QuantityInput from '@/components/base/QuantityInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import CustomerPicker from '@/components/customers/CustomerPicker.vue';
import { addToCart, cartStore } from '@/stores/cart';
import { printingStore } from '@/stores/printing';
import { toastStore } from '@/stores/toast';
import { formatMoney } from '@/utils/format';
import { PAYMENT_LABELS } from '@/utils/labels';

export default {
    name: 'SaleCart',

    components: {
        Check,
        CustomerPicker,
        FormField,
        NumberInput,
        Plus,
        Printer,
        QuantityInput,
        SegmentedControl,
        UserPlus,
        X,
    },

    emits: ['close', 'sold', 'outdated'],

    data() {
        return {
            cart: cartStore,
            labels: PAYMENT_LABELS,
            printing: printingStore,
            paymentMethods: ['cash', 'transfer', 'mixed'],
            discountTypes: [
                { value: 'money', label: '₸' },
                { value: 'percent', label: '%' },
            ],
            isPickerRequested: false,
            isSaving: false,
            errorText: '',
        };
    },

    computed: {
        // Для долга клиент обязателен, поэтому поле открывается само.
        isCustomerVisible() {
            return this.isPickerRequested || this.cart.isDebt || this.cart.customer !== null;
        },
    },

    watch: {
        'cart.items': {
            deep: true,
            handler() {
                if (!this.isSaving) {
                    this.errorText = '';
                }
            },
        },
    },

    methods: {
        formatMoney,

        clear() {
            this.cart.clear();
            this.isPickerRequested = false;
        },

        removeCustomer() {
            this.cart.customer = null;
            this.isPickerRequested = false;
        },

        /**
         * Берём товар заново: цена и остаток могли измениться.
         */
        async addSuggestion(product) {
            try {
                const { data } = await productsApi.get(product.id);

                addToCart(data);
            } catch (error) {
                toastStore.error(error.message);
            }
        },

        async submit() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = await salesApi.create(this.cart.toRequest());

                this.clear();
                this.cart.lastSale = data;
                toastStore.success(`Продажа №${data.id} на ${formatMoney(data.total)} оформлена`);
                this.$emit('sold');

                if (this.printing.isAutomatic) {
                    this.printing.print(data);
                }
            } catch (error) {
                this.errorText = error.message;

                if (error.fields.items) {
                    await this.cart.refresh();
                    this.$emit('outdated');
                }
            } finally {
                await this.$nextTick();
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.cart {
    // Поля и кнопки в чеке ниже обычных, чтобы всё помещалось на экран.
    --control-height: 40px;

    display: flex;
    flex-direction: column;
    gap: 14px;
    min-height: 100%;
    padding: 20px 24px 0;

    @include tablet {
        padding: 20px 20px 0;
    }

    @include phone {
        padding: 12px 16px 0;
    }
}

.cart-header {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;

    h2 {
        margin-right: auto;
    }
}

.cart-close {
    display: none;

    @include phone {
        display: inline-flex;
        margin-right: -10px;
    }
}

.cart-empty {
    display: grid;
    justify-items: center;
    gap: 14px;
    margin: auto 0;
    padding: 0 24px;
    text-align: center;
}

.customer {
    display: grid;
    justify-items: start;
    gap: 8px;

    > :first-child {
        width: 100%;
    }
}

.customer-button {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 40px;
    padding: 0 14px;
    border: 0;
    border-radius: var(--radius-small);
    background: var(--color-soft);
    font-weight: 500;

    &:hover {
        background: var(--color-soft-dark);
    }
}

.cart-items {
    margin: -6px 0 0;
    padding: 0;
    list-style: none;
}

.cart-item {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 4px 12px;
    padding: 10px 0;
    border-bottom: 1px solid var(--color-line);
}

.cart-item-name {
    font-weight: 500;
    overflow-wrap: anywhere;
}

.cart-item-remove {
    justify-self: end;
    width: 36px;
    height: 36px;
    margin-right: -9px;

    &:hover {
        background: var(--color-danger-tint);
        color: var(--color-danger);
    }
}

.cart-quantity {
    justify-self: start;
    height: 38px;
}

.cart-item-total {
    display: grid;
    justify-items: end;
    font-variant-numeric: tabular-nums;

    strong {
        font-weight: 600;
    }

    span {
        font-size: 14px;
    }
}

.suggestions {
    display: grid;
    gap: 6px;
}

.suggestion {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 38px;
    padding: 4px 12px 4px 10px;
    border: 0;
    border-radius: var(--radius-small);
    background: var(--color-soft);
    text-align: left;
    font-variant-numeric: tabular-nums;

    &:hover {
        background: var(--color-soft-dark);
    }
}

.suggestion-name {
    flex: 1;
    min-width: 0;
}

.cart-discount {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 96px 92px;
    align-items: center;
    gap: 8px;
}

.payment {
    display: grid;
    gap: 8px;
}

.payment-methods {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

.payment-method {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 40px;
    padding: 0 4px;
    border: 0;
    border-radius: var(--radius-small);
    background: var(--color-soft);
    font-size: 15px;
    font-weight: 500;
    transition: background-color 0.15s, transform 0.1s;

    &:hover {
        background: var(--color-soft-dark);
    }

    &:active {
        transform: scale(0.98);
    }

    &.is-active {
        background: #dfe8fd;
        color: var(--color-primary);
        font-weight: 600;
    }
}

.debt-button.is-active {
    background: var(--color-danger-tint);
    color: var(--color-danger);
}

.paid-fields {
    display: grid;
    grid-auto-columns: minmax(0, 1fr);
    grid-auto-flow: column;
    gap: 8px;
}

.rest {
    display: grid;
    align-content: start;
    gap: 6px;

    strong {
        line-height: 40px;
    }
}

// Итог и кнопка всегда на виду, даже если чек длинный.
.cart-footer {
    position: sticky;
    bottom: 0;
    display: grid;
    gap: 10px;
    margin: auto -24px 0;
    padding: 12px 24px calc(16px + env(safe-area-inset-bottom));
    border-top: 1px solid var(--color-line);
    background: var(--color-surface);

    @include tablet {
        margin-inline: -20px;
        padding-inline: 20px;
    }

    @include phone {
        margin-inline: -16px;
        padding-inline: 16px;
    }
}

// С клавиатурой места мало: итог уходит вниз, чтобы не закрывать поле ввода.
:global(.has-keyboard .cart-footer) {
    position: static;
}

.cart-line {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
    font-variant-numeric: tabular-nums;
}

.cart-total strong {
    font-size: 24px;
    font-weight: 680;
    line-height: 1.15;
    letter-spacing: -0.02em;
}

.cart-hint {
    color: var(--color-muted);
    font-size: 15px;
}

.cart-submit {
    min-height: 48px;
}
</style>
