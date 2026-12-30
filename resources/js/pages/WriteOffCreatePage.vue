<template>
    <div class="page">
        <header class="page-header">
            <div>
                <RouterLink to="/write-offs" class="back-link">
                    <ChevronLeft :size="22" aria-hidden="true" />
                    Все списания
                </RouterLink>
                <h1>Новое списание</h1>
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
                <ProductSelect placeholder="Найдите товар или отсканируйте штрихкод" @select="addProduct" />
            </div>

            <table v-if="draft.items.length > 0" class="data-table is-form document-form-table">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th class="is-number">На складе</th>
                        <th>Списать</th>
                        <th class="is-number">Останется</th>
                        <th class="is-action"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in draft.items" :key="item.productId" :class="{ 'is-removed': item.isRemoved }">
                        <td class="is-title">{{ item.name }}</td>
                        <td class="is-number" data-label="На складе">{{ formatQuantity(item.stock) }}</td>
                        <td data-label="Списать">
                            <template v-if="item.isRemoved">{{ formatQuantity(item.quantity) }}</template>
                            <QuantityInput v-else v-model="item.quantity" :max="item.stock" />
                        </td>
                        <td class="is-number" data-label="Останется">
                            {{ formatQuantity(item.stock - item.quantity) }}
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
            <p v-else class="document-empty text-muted">Выберите товары, которые нужно списать</p>
        </section>

        <section class="card document-summary">
            <div class="form-row">
                <FormField v-slot="{ id }" label="Причина">
                    <select :id="id" v-model="draft.reason" class="input select">
                        <option v-for="(label, reason) in reasons" :key="reason" :value="reason">{{ label }}</option>
                    </select>
                </FormField>
                <FormField v-slot="{ id }" label="Комментарий" hint="Если нужно уточнить">
                    <input :id="id" v-model="draft.comment" class="input" autocomplete="off">
                </FormField>
            </div>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <div class="document-footer">
                <p class="document-total">
                    На сумму <strong>{{ formatMoney(draft.total) }}</strong>
                    <span class="document-choice-hint total-hint">По цене закупки. Сумма денег не изменится</span>
                </p>
                <button
                    type="button"
                    class="button"
                    :disabled="isSaving || draft.activeItems.length === 0"
                    @click="save"
                >
                    Списать
                </button>
            </div>
        </section>

        <ConfirmDialog
            v-if="isClearOpen"
            title="Очистить списание?"
            text="Все выбранные товары уберутся, начать придётся заново."
            confirm-text="Очистить"
            @cancel="isClearOpen = false"
            @confirm="clear"
        />
    </div>
</template>

<script>
import { ChevronLeft } from '@lucide/vue';
import { writeOffsApi } from '@/api';
import ConfirmDialog from '@/components/base/ConfirmDialog.vue';
import FormField from '@/components/base/FormField.vue';
import QuantityInput from '@/components/base/QuantityInput.vue';
import RemoveButton from '@/components/base/RemoveButton.vue';
import ProductSelect from '@/components/products/ProductSelect.vue';
import { toastStore } from '@/stores/toast';
import { writeOffDraftStore } from '@/stores/writeOffDraft';
import { formatMoney, formatQuantity } from '@/utils/format';
import { WRITE_OFF_REASONS } from '@/utils/labels';

export default {
    name: 'WriteOffCreatePage',

    components: {
        ChevronLeft,
        ConfirmDialog,
        FormField,
        ProductSelect,
        QuantityInput,
        RemoveButton,
    },

    data() {
        return {
            draft: writeOffDraftStore,
            reasons: WRITE_OFF_REASONS,
            isClearOpen: false,
            isSaving: false,
            errorText: '',
        };
    },

    methods: {
        formatMoney,
        formatQuantity,

        addProduct(product) {
            this.errorText = '';

            if (product.stock === 0) {
                this.errorText = `«${product.name}» нет на складе, списывать нечего.`;

                return;
            }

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

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = await writeOffsApi.create(this.draft.toRequest());

                this.draft.clear();
                toastStore.success(`Списание №${data.id} сохранено`);
                this.$router.replace(`/write-offs/${data.id}`);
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
.total-hint {
    display: block;
}
</style>
