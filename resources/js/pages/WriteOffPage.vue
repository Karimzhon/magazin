<template>
    <div class="page">
        <header class="page-header">
            <div>
                <RouterLink to="/write-offs" class="back-link">
                    <ChevronLeft :size="22" aria-hidden="true" />
                    Все списания
                </RouterLink>
                <h1>Списание №{{ $route.params.writeOffId }}</h1>
            </div>
        </header>

        <p v-if="!writeOff && !errorText" class="text-muted">Загрузка…</p>
        <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

        <template v-if="writeOff">
            <dl class="card document-details">
                <div>
                    <dt>На сумму</dt>
                    <dd class="is-total">{{ formatMoney(writeOff.total) }}</dd>
                </div>
                <div>
                    <dt>Дата</dt>
                    <dd>{{ formatDateTime(writeOff.created_at) }}</dd>
                </div>
                <div>
                    <dt>Причина</dt>
                    <dd>{{ reasonLabel }}</dd>
                </div>
                <div v-if="writeOff.comment">
                    <dt>Комментарий</dt>
                    <dd>{{ writeOff.comment }}</dd>
                </div>
            </dl>

            <section class="card document-table">
                <table class="data-table is-form">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th class="is-number">Количество</th>
                            <th class="is-number">Цена закупки</th>
                            <th class="is-number">Сумма</th>
                            <th class="is-action"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in writeOff.items" :key="item.id" :class="{ 'is-removed': item.is_removed }">
                            <td class="is-title">{{ item.product_name }}</td>
                            <td class="is-number" data-label="Количество">{{ formatQuantity(item.quantity) }}</td>
                            <td class="is-number" data-label="Цена закупки">{{ formatMoney(item.price) }}</td>
                            <td class="is-number" data-label="Сумма">{{ formatMoney(item.total) }}</td>
                            <td class="is-action">
                                <RemoveButton
                                    :name="item.product_name"
                                    :is-removed="item.is_removed"
                                    :is-disabled="isSaving"
                                    @toggle="toggleItem(item)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <p class="text-muted">
                Если убрать товар, он вернётся на склад. Его всегда можно списать снова.
            </p>
        </template>
    </div>
</template>

<script>
import { ChevronLeft } from '@lucide/vue';
import { writeOffsApi } from '@/api';
import RemoveButton from '@/components/base/RemoveButton.vue';
import { toastStore } from '@/stores/toast';
import { formatDateTime, formatMoney, formatQuantity } from '@/utils/format';
import { WRITE_OFF_REASONS } from '@/utils/labels';

export default {
    name: 'WriteOffPage',

    components: {
        ChevronLeft,
        RemoveButton,
    },

    data() {
        return {
            writeOff: null,
            isSaving: false,
            errorText: '',
        };
    },

    computed: {
        reasonLabel() {
            return WRITE_OFF_REASONS[this.writeOff.reason];
        },
    },

    mounted() {
        this.load();
    },

    methods: {
        formatDateTime,
        formatMoney,
        formatQuantity,

        async load() {
            try {
                const { data } = await writeOffsApi.get(this.$route.params.writeOffId);

                this.writeOff = data;
            } catch (error) {
                this.errorText = error.message;
            }
        },

        async toggleItem(item) {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = item.is_removed
                    ? await writeOffsApi.restoreItem(this.writeOff.id, item.id)
                    : await writeOffsApi.removeItem(this.writeOff.id, item.id);

                this.writeOff = data;
                toastStore.success(item.is_removed ? 'Товар снова списан' : 'Товар вернулся на склад');
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>
