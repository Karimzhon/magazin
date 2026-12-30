<template>
    <div class="page">
        <header class="page-header">
            <h1>Настройки</h1>
        </header>

        <div class="columns">
            <form class="card settings form" @submit.prevent="save">
                <h2>Печать чека</h2>

                <p v-if="!settings && !errorText" class="text-muted">Загрузка…</p>

                <template v-if="settings">
                    <FormField v-slot="{ id }" label="Название магазина" :error="errors.shop_name">
                        <input :id="id" v-model="settings.shop_name" class="input" autocomplete="off">
                    </FormField>
                    <FormField v-slot="{ id }" label="Адрес" :error="errors.shop_address">
                        <input :id="id" v-model="settings.shop_address" class="input" autocomplete="off">
                    </FormField>
                    <FormField v-slot="{ id }" label="Телефон" :error="errors.shop_phone">
                        <input
                            :id="id"
                            v-model="settings.shop_phone"
                            class="input"
                            data-keyboard="phone"
                            autocomplete="off"
                        >
                    </FormField>
                    <FormField v-slot="{ id }" label="Текст внизу чека" :error="errors.receipt_footer">
                        <input :id="id" v-model="settings.receipt_footer" class="input" autocomplete="off">
                    </FormField>
                    <div class="setting">
                        <p class="setting-label">Ширина ленты</p>
                        <SegmentedControl v-model="settings.receipt_width" label="Ширина ленты" :options="widths" />
                        <p class="setting-hint">XP-58 — это 58 мм, XP-80 — 80 мм</p>
                    </div>
                    <div class="setting">
                        <p class="setting-label">Печатать сразу после продажи</p>
                        <SegmentedControl
                            :model-value="printing.isAutomatic"
                            label="Печатать сразу после продажи"
                            :options="automaticOptions"
                            @update:model-value="printing.setAutomatic"
                        />
                        <p class="setting-hint">Действует только на этом устройстве, включается сразу</p>
                    </div>
                </template>

                <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

                <div v-if="settings" class="form-actions">
                    <button type="button" class="button button-secondary" @click="printTest">
                        Пробный чек
                    </button>
                    <button type="submit" class="button" :disabled="isSaving">
                        Сохранить
                    </button>
                </div>
            </form>

            <div class="side">
                <section class="card preview">
                    <p class="text-muted">Так будет выглядеть чек</p>
                    <iframe ref="preview" class="preview-frame" title="Образец чека" />
                </section>
                <section class="card guide">
                    <h3>Как подключить Xprinter</h3>
                    <ol>
                        <li>Подключите принтер и установите его драйвер для Windows.</li>
                        <li>В параметрах Windows сделайте его принтером по умолчанию.</li>
                        <li>Нажмите «Пробный чек» и выберите этот принтер.</li>
                        <li>
                            Чтобы чек печатался без окна с вопросом, открывайте систему файлом
                            <strong>kassa.bat</strong> из папки проекта.
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </div>
</template>

<script>
import { settingsApi } from '@/api';
import FormField from '@/components/base/FormField.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { printingStore } from '@/stores/printing';
import { toastStore } from '@/stores/toast';
import { printReceipt, renderReceipt } from '@/utils/printReceipt';

const SAMPLE_SALE = {
    id: 1,
    created_at: new Date().toISOString(),
    items: [
        {
            id: 1,
            product_name: 'Чехол силиконовый iPhone 15',
            quantity: 1,
            price: 2500,
            total: 2500,
        },
        {
            id: 2,
            product_name: 'Защитное стекло iPhone 15',
            quantity: 2,
            price: 1500,
            total: 3000,
        },
    ],
    subtotal: 5500,
    discount: 500,
    total: 5000,
    cash_amount: 5000,
    transfer_amount: 0,
    debt_amount: 0,
    customer: null,
};

export default {
    name: 'SettingsPage',

    components: {
        FormField,
        SegmentedControl,
    },

    data() {
        return {
            printing: printingStore,
            settings: null,
            widths: [
                { value: '58', label: '58 мм' },
                { value: '80', label: '80 мм' },
            ],
            automaticOptions: [
                { value: false, label: 'Нет' },
                { value: true, label: 'Да' },
            ],
            errors: {},
            errorText: '',
            isSaving: false,
        };
    },

    watch: {
        settings: {
            deep: true,
            handler() {
                this.showPreview();
            },
        },
    },

    created() {
        this.removePreview = null;
    },

    mounted() {
        this.load();
    },

    beforeUnmount() {
        this.removePreview?.();
    },

    methods: {
        async load() {
            try {
                const { data } = await settingsApi.get();

                this.settings = data;
            } catch (error) {
                this.errorText = error.message;
            }
        },

        showPreview() {
            this.removePreview?.();
            this.removePreview = renderReceipt(this.$refs.preview, SAMPLE_SALE, { ...this.settings });
        },

        printTest() {
            printReceipt(SAMPLE_SALE, { ...this.settings });
        },

        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errors = {};
            this.errorText = '';

            try {
                await settingsApi.save(this.settings);

                toastStore.success('Настройки сохранены');
            } catch (error) {
                this.errors = error.fields;
                this.errorText = Object.keys(error.fields).length === 0 ? error.message : '';
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.columns {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 400px);
    align-items: start;
    gap: 20px;

    @include tablet {
        grid-template-columns: minmax(0, 1fr);
    }
}

.settings,
.preview,
.guide {
    padding: 24px;

    @include phone {
        padding: 16px;
    }
}

.setting {
    display: grid;
    gap: 6px;
}

.setting-label {
    font-weight: 500;
}

.setting-hint {
    color: var(--color-muted);
    font-size: 14px;
}

.side {
    display: grid;
    gap: 20px;
}

.preview {
    display: grid;
    justify-items: center;
    gap: 14px;
}

.preview-frame {
    max-width: 100%;
    border: 0;
    box-shadow: 0 2px 14px rgb(26 34 51 / 14%);
}

.guide ol {
    display: grid;
    gap: 8px;
    margin: 12px 0 0;
    padding-left: 22px;
}
</style>
