<template>
    <BaseModal :title="isNew ? 'Новый товар' : 'Товар'" @close="$emit('close')">
        <form class="form" @submit.prevent="save">
            <div class="main-fields">
                <PhotoInput v-model="photo" :saved-url="savedProduct?.photo_url" />
                <div class="form">
                    <FormField v-slot="{ id }" label="Название" :error="errors.name">
                        <input :id="id" v-model="form.name" class="input" autocomplete="off" autofocus>
                    </FormField>
                    <FormField
                        v-slot="{ id }"
                        label="Штрихкод"
                        hint="Если есть. Можно отсканировать"
                        :error="errors.barcode"
                    >
                        <div class="barcode">
                            <input
                                :id="id"
                                v-model="form.barcode"
                                class="input"
                                data-keyboard="phone"
                                autocomplete="off"
                                @keydown.enter.prevent
                            >
                            <ScanButton v-if="hasCamera" class="barcode-scan" @scan="form.barcode = $event" />
                        </div>
                    </FormField>
                </div>
            </div>

            <div class="form-row">
                <FormField v-slot="{ id }" label="Бренд" :error="errors.brand_id">
                    <DirectorySelect :id="id" v-model="form.brand_id" directory="brands" />
                </FormField>
                <FormField v-slot="{ id }" label="Категория" :error="errors.category_id">
                    <DirectorySelect :id="id" v-model="form.category_id" directory="categories" />
                </FormField>
            </div>

            <div class="form-row">
                <FormField v-slot="{ id }" label="Память" :error="errors.memory">
                    <input
                        :id="id"
                        v-model="form.memory"
                        class="input"
                        autocomplete="off"
                        placeholder="Например, 128 ГБ"
                    >
                </FormField>
                <div class="condition">
                    <p class="condition-label">Состояние</p>
                    <SegmentedControl v-model="form.condition" label="Состояние" :options="conditions" />
                </div>
            </div>

            <div class="form-row">
                <FormField v-slot="{ id }" label="Цена закупки, ₸" :error="errors.purchase_price">
                    <NumberInput :id="id" v-model="form.purchase_price" />
                </FormField>
                <FormField v-slot="{ id }" label="Цена продажи, ₸" :error="errors.sale_price">
                    <NumberInput :id="id" v-model="form.sale_price" />
                </FormField>
            </div>

            <div class="form-row">
                <FormField
                    v-if="isNew && !isStockHidden"
                    v-slot="{ id }"
                    label="Начальный остаток, шт."
                    :error="errors.stock"
                >
                    <NumberInput :id="id" v-model="form.stock" />
                </FormField>
                <div v-if="!isNew" class="stock">
                    <p class="stock-label">Остаток</p>
                    <p class="stock-value">{{ formatQuantity(savedProduct.stock) }}</p>
                    <p class="stock-hint">Меняется через «Поступление» и «Списание»</p>
                </div>
                <FormField
                    v-slot="{ id }"
                    label="Предупреждать, когда осталось"
                    :error="errors.min_stock"
                >
                    <NumberInput :id="id" v-model="form.min_stock" />
                </FormField>
            </div>

            <RelatedProductsInput v-model="related" :product-id="savedProduct?.id" />

            <p v-if="errorText" class="form-error">{{ errorText }}</p>

            <div class="form-actions">
                <button
                    v-if="!isNew"
                    type="button"
                    class="button button-secondary delete-button"
                    @click="isDeleteOpen = true"
                >
                    Удалить
                </button>
                <button
                    v-if="!isNew"
                    type="button"
                    class="button button-secondary"
                    @click="isLabelOpen = true"
                >
                    Этикетка
                </button>
                <button type="submit" class="button" :disabled="isSaving">
                    Сохранить
                </button>
            </div>
        </form>

        <ConfirmDialog
            v-if="isDeleteOpen"
            title="Удалить товар?"
            :text="deleteText"
            confirm-text="Удалить"
            :is-loading="isSaving"
            @cancel="isDeleteOpen = false"
            @confirm="remove"
        />
        <LabelModal
            v-if="isLabelOpen"
            :product="savedProduct"
            @close="isLabelOpen = false"
            @updated="onBarcodeCreated"
        />
    </BaseModal>
</template>

<script>
import { productsApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import ConfirmDialog from '@/components/base/ConfirmDialog.vue';
import FormField from '@/components/base/FormField.vue';
import NumberInput from '@/components/base/NumberInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import LabelModal from '@/components/labels/LabelModal.vue';
import ScanButton from '@/components/scanner/ScanButton.vue';
import { toastStore } from '@/stores/toast';
import { isMobileDevice } from '@/utils/device';
import { formatQuantity } from '@/utils/format';
import { CONDITION_LABELS } from '@/utils/labels';
import { createOperationKey } from '@/utils/operationKey';
import DirectorySelect from './DirectorySelect.vue';
import PhotoInput from './PhotoInput.vue';
import RelatedProductsInput from './RelatedProductsInput.vue';

export default {
    name: 'ProductForm',

    components: {
        BaseModal,
        ConfirmDialog,
        DirectorySelect,
        FormField,
        LabelModal,
        NumberInput,
        PhotoInput,
        RelatedProductsInput,
        ScanButton,
        SegmentedControl,
    },

    props: {
        // Без товара форма создаёт новый.
        product: {
            type: Object,
            default: null,
        },
        initialName: {
            type: String,
            default: '',
        },

        // При поступлении остаток добавит само поступление.
        isStockHidden: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['close', 'saved', 'deleted', 'updated'],

    data() {
        return {
            // Товар, который уже есть в базе. У нового появится после первого сохранения.
            savedProduct: this.product,
            form: {
                name: this.product?.name ?? this.initialName,
                barcode: this.product?.barcode ?? '',
                brand_id: this.product?.brand_id ?? null,
                category_id: this.product?.category_id ?? null,
                memory: this.product?.memory ?? '',
                condition: this.product?.condition ?? 'new',
                purchase_price: this.product?.purchase_price ?? null,
                sale_price: this.product?.sale_price ?? null,
                stock: this.product?.stock ?? 0,
                min_stock: this.product?.min_stock ?? 3,
            },
            related: this.product?.related ?? [],
            photo: undefined,
            conditions: Object.entries(CONDITION_LABELS).map(([value, label]) => ({ value, label })),
            operationKey: createOperationKey(),
            errors: {},
            errorText: '',
            isSaving: false,
            isDeleteOpen: false,
            isLabelOpen: false,
            hasCamera: isMobileDevice(),
        };
    },

    computed: {
        isNew() {
            return this.savedProduct === null;
        },

        deleteText() {
            const text = `«${this.savedProduct.name}» пропадёт из списка. История продаж сохранится.`;

            if (this.savedProduct.stock === 0) {
                return text;
            }

            return `На складе ещё ${formatQuantity(this.savedProduct.stock)} ${text}`;
        },
    },

    methods: {
        formatQuantity,

        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errors = {};
            this.errorText = '';

            try {
                const { data } = await this.sendForm();

                // Если фото не загрузится, повторное сохранение не создаст второй товар.
                this.savedProduct = data;
                await this.sendPhoto();

                toastStore.success('Товар сохранён');
                this.$emit('saved', this.savedProduct);
            } catch (error) {
                this.showError(error);
            } finally {
                this.isSaving = false;
            }
        },

        sendForm() {
            const form = {
                ...this.form,
                related_ids: this.related.map((product) => product.id),
            };

            if (this.isNew) {
                return productsApi.create({
                    ...form,
                    operation_key: this.operationKey,
                });
            }

            return productsApi.update(this.savedProduct.id, form);
        },

        async sendPhoto() {
            if (this.photo === undefined) {
                return;
            }

            const { data } = this.photo === null
                ? await productsApi.removePhoto(this.savedProduct.id)
                : await productsApi.uploadPhoto(this.savedProduct.id, this.photo);

            this.savedProduct = data;
            this.photo = undefined;
        },

        onBarcodeCreated(product) {
            this.savedProduct = product;
            this.form.barcode = product.barcode;
            this.$emit('updated');
        },

        showError(error) {
            this.errors = error.fields;

            const isShownNearField = Object.keys(error.fields).some((field) => field in this.form);

            if (!isShownNearField) {
                this.errorText = error.message;
            }
        },

        async remove() {
            this.isSaving = true;

            try {
                await productsApi.remove(this.savedProduct.id);

                toastStore.success('Товар удалён');
                this.$emit('deleted');
            } catch (error) {
                this.isDeleteOpen = false;
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.main-fields {
    display: grid;
    grid-template-columns: 176px minmax(0, 1fr);
    align-items: start;
    gap: 20px;

    @include phone {
        grid-template-columns: 1fr;

        .photo {
            width: 176px;
        }
    }
}

.barcode {
    position: relative;
}

.barcode-scan {
    position: absolute;
    top: 3px;
    right: 3px;
}

.condition {
    display: grid;
    align-content: start;
    gap: 6px;
}

.condition-label,
.stock-label {
    font-weight: 500;
}

.stock {
    display: grid;
    align-content: start;
    gap: 6px;
}

.stock-value {
    font-size: 20px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
}

.stock-hint {
    color: var(--color-muted);
    font-size: 14px;
}

.delete-button {
    margin-right: auto;
    color: var(--color-danger);
}
</style>
