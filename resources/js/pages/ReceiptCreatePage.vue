<template>
    <div class="page">
        <header class="page-header">
            <div>
                <RouterLink to="/receipts" class="back-link">
                    <ChevronLeft :size="22" aria-hidden="true" />
                    Все поступления
                </RouterLink>
                <h1>Новое поступление</h1>
            </div>
            <button
                v-if="draft.items.length > 0"
                type="button"
                class="button button-secondary"
                @click="isClearOpen = true"
            >
                Очистить
            </button>
        </header>

        <section class="card">
            <div class="document-search">
                <ProductSelect
                    placeholder="Найдите товар или отсканируйте штрихкод"
                    can-create
                    @select="draft.add"
                    @create="openProductForm"
                />
            </div>

            <table v-if="draft.items.length > 0" class="data-table is-form document-form-table">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th>Количество</th>
                        <th>Цена закупки, ₸</th>
                        <th class="is-number">Сумма</th>
                        <th class="is-action"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in draft.items" :key="item.productId" :class="{ 'is-removed': item.isRemoved }">
                        <td class="is-title">{{ item.name }}</td>
                        <template v-if="item.isRemoved">
                            <td data-label="Количество">{{ formatQuantity(item.quantity) }}</td>
                            <td data-label="Цена закупки, ₸">{{ formatMoney(item.price) }}</td>
                        </template>
                        <template v-else>
                            <td data-label="Количество">
                                <QuantityInput v-model="item.quantity" />
                            </td>
                            <td data-label="Цена закупки, ₸">
                                <NumberInput
                                    v-model="item.price"
                                    class="price-input"
                                    :aria-label="`Цена закупки: ${item.name}`"
                                />
                            </td>
                        </template>
                        <td class="is-number" data-label="Сумма">
                            {{ formatMoney(draft.getItemTotal(item)) }}
                        </td>
                        <td class="is-action">
                            <RemoveButton
                                :name="item.name"
                                :is-removed="item.isRemoved"
                                @toggle="item.isRemoved = !item.isRemoved"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-else class="document-empty text-muted">Выберите товары, которые привезли</p>
        </section>

        <section class="card document-summary">
            <div class="form-row">
                <div class="document-choice">
                    <p class="document-choice-label">Чем оплатили</p>
                    <SegmentedControl v-model="draft.paymentMethod" label="Чем оплатили" :options="paymentMethods" />
                    <p class="document-choice-hint">{{ paymentHint }}</p>
                </div>
                <FormField v-slot="{ id }" label="Комментарий" hint="Например, название поставщика">
                    <input :id="id" v-model="draft.comment" class="input" autocomplete="off">
                </FormField>
            </div>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <div class="document-footer">
                <p class="document-total">
                    Итого <strong>{{ formatMoney(draft.total) }}</strong>
                </p>
                <button
                    type="button"
                    class="button"
                    :disabled="isSaving || draft.activeItems.length === 0"
                    @click="save"
                >
                    Сохранить поступление
                </button>
            </div>
        </section>

        <ProductForm
            v-if="isProductFormOpen"
            :initial-name="newProductName"
            is-stock-hidden
            @close="isProductFormOpen = false"
            @saved="onProductCreated"
        />
        <ConfirmDialog
            v-if="isClearOpen"
            title="Очистить поступление?"
            text="Все выбранные товары уберутся, начать придётся заново."
            confirm-text="Очистить"
            @cancel="isClearOpen = false"
            @confirm="clear"
        />
    </div>
</template>

<script>
import { ChevronLeft } from '@lucide/vue';
import { receiptsApi } from '@/api';
import ConfirmDialog from '@/components/base/ConfirmDialog.vue';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import QuantityInput from '@/components/base/QuantityInput.vue';
import RemoveButton from '@/components/base/RemoveButton.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import ProductForm from '@/components/products/ProductForm.vue';
import ProductSelect from '@/components/products/ProductSelect.vue';
import { receiptDraftStore } from '@/stores/receiptDraft';
import { toastStore } from '@/stores/toast';
import { formatMoney, formatQuantity } from '@/utils/format';
import { CASH_OR_TRANSFER } from '@/utils/labels';

export default {
    name: 'ReceiptCreatePage',

    components: {
        ChevronLeft,
        ConfirmDialog,
        FormField,
        NumberInput,
        ProductForm,
        ProductSelect,
        QuantityInput,
        RemoveButton,
        SegmentedControl,
    },

    data() {
        return {
            draft: receiptDraftStore,
            paymentMethods: [
                ...CASH_OR_TRANSFER,
                { value: 'none', label: 'Не записывать' },
            ],
            newProductName: '',
            isProductFormOpen: false,
            isClearOpen: false,
            isSaving: false,
            errorText: '',
        };
    },

    computed: {
        paymentHint() {
            if (this.draft.paymentMethod === 'none') {
                return 'Изменятся только остатки, расхода в ДДС не будет';
            }

            return 'Сумма запишется в ДДС как расход';
        },
    },

    methods: {
        formatMoney,
        formatQuantity,

        openProductForm(name) {
            this.newProductName = name;
            this.isProductFormOpen = true;
        },

        onProductCreated(product) {
            this.isProductFormOpen = false;
            this.draft.add(product);
        },

        clear() {
            this.draft.clear();
            this.isClearOpen = false;
            this.errorText = '';
        },

        async save() {
            if (this.isSaving) {
                return;
            }

            const itemWithoutPrice = this.draft.activeItems.find((item) => item.price === null);

            if (itemWithoutPrice) {
                this.errorText = `Введите цену закупки для «${itemWithoutPrice.name}».`;

                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = await receiptsApi.create(this.draft.toRequest());

                this.draft.clear();
                toastStore.success(`Поступление №${data.id} сохранено`);
                this.$router.replace(`/receipts/${data.id}`);
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
.price-input {
    max-width: 150px;
    height: 46px;
}
</style>
