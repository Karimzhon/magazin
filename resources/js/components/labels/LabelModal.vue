<template>
    <BaseModal title="Печать этикетки" size="small" @close="$emit('close')">
        <form class="form" @submit.prevent="print">
            <div class="preview">
                <canvas ref="preview" class="preview-label" role="img" :aria-label="`Этикетка: ${product.name}`" />
            </div>

            <div v-if="!product.barcode" class="notice">
                <p>У товара нет штрихкода. Можно создать свой, касса будет его читать.</p>
                <button
                    type="button"
                    class="button button-secondary"
                    :disabled="isCreatingBarcode"
                    @click="createBarcode"
                >
                    Создать штрихкод
                </button>
            </div>
            <p v-else-if="!isBarcodeVisible" class="notice">
                Штрихкод не помещается. Выберите этикетку шире.
            </p>

            <div class="form-row">
                <FormField v-slot="{ id }" label="Размер, мм">
                    <select :id="id" v-model="printer.size" class="input select" @change="printer.save()">
                        <option v-for="size in sizes" :key="size" :value="size">{{ size.replace('x', ' × ') }}</option>
                    </select>
                </FormField>
                <div v-if="printer.connection !== 'image'" class="setting">
                    <p class="setting-label">Сколько</p>
                    <QuantityInput v-model="quantity" class="quantity" :max="100" />
                </div>
            </div>

            <div class="setting">
                <p class="setting-label">Как печатать</p>
                <SegmentedControl
                    v-model="printer.connection"
                    label="Как печатать"
                    :options="connections"
                    @update:model-value="printer.save()"
                />
                <p class="setting-hint">{{ hint }}</p>
            </div>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isPrinting || !isAvailable">
                {{ buttonText }}
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { productsApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import QuantityInput from '@/components/base/QuantityInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { LABEL_CONNECTIONS, LABEL_SIZES, labelPrinterStore } from '@/stores/labelPrinter';
import { toastStore } from '@/stores/toast';
import { drawLabel, loadLabelFont } from '@/utils/drawLabel';
import { canUseNiimbot, loadNiimbot, printOnNiimbot } from '@/utils/niimbot';
import { downloadLabel, printLabelWithDriver } from '@/utils/printLabel';

// 203 точки на дюйм: столько у большинства принтеров этикеток.
const DOTS_PER_MILLIMETER = 203 / 25.4;

const HINTS = {
    bluetooth: 'Включите принтер. При первой печати выберите его в списке',
    usb: 'Подключите принтер кабелем. При первой печати выберите его порт',
    driver: 'Нужен драйвер NIIMBOT для Windows. Выберите этот принтер в окне печати',
    image: 'Сохраните картинку и напечатайте её из приложения NIIMBOT',
};

export default {
    name: 'LabelModal',

    components: {
        BaseModal,
        FormField,
        QuantityInput,
        SegmentedControl,
    },

    props: {
        product: {
            type: Object,
            required: true,
        },
    },

    emits: ['close', 'updated'],

    data() {
        return {
            printer: labelPrinterStore,
            sizes: LABEL_SIZES,
            connections: LABEL_CONNECTIONS,
            quantity: 1,
            isBarcodeVisible: true,
            isPrinting: false,
            isCreatingBarcode: false,
            errorText: '',
        };
    },

    computed: {
        size() {
            const [width, height] = this.printer.size.split('x').map(Number);

            return { width, height };
        },

        isDirect() {
            return ['bluetooth', 'usb'].includes(this.printer.connection);
        },

        isAvailable() {
            return !this.isDirect || canUseNiimbot(this.printer.connection);
        },

        hint() {
            if (!this.isAvailable) {
                return 'Здесь браузер не даёт доступ к принтеру. Откройте систему в Chrome или Edge '
                    + 'на самом компьютере либо выберите другой способ';
            }

            return HINTS[this.printer.connection];
        },

        buttonText() {
            if (this.printer.connection === 'image') {
                return 'Сохранить картинку';
            }

            return this.isPrinting ? 'Печатаем…' : 'Напечатать';
        },
    },

    watch: {
        product() {
            this.showPreview();
        },

        'printer.size'() {
            this.showPreview();
        },

        'printer.connection'() {
            this.errorText = '';
        },
    },

    async mounted() {
        // Заранее: окно выбора принтера открывается только сразу после нажатия.
        loadNiimbot().catch(() => {});

        await loadLabelFont();
        this.showPreview();
    },

    methods: {
        draw(width, height) {
            return drawLabel(this.product, width, height);
        },

        drawDefault() {
            return this.draw(
                Math.round(this.size.width * DOTS_PER_MILLIMETER),
                Math.round(this.size.height * DOTS_PER_MILLIMETER),
            );
        },

        showPreview() {
            const { preview } = this.$refs;

            if (!preview) {
                return;
            }

            const { canvas, isBarcodeDrawn } = this.drawDefault();

            preview.width = canvas.width;
            preview.height = canvas.height;
            preview.getContext('2d').drawImage(canvas, 0, 0);
            this.isBarcodeVisible = isBarcodeDrawn;
        },

        async createBarcode() {
            this.isCreatingBarcode = true;
            this.errorText = '';

            try {
                const { data } = await productsApi.createBarcode(this.product.id);

                this.$emit('updated', data);
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isCreatingBarcode = false;
            }
        },

        async print() {
            if (this.isPrinting) {
                return;
            }

            this.isPrinting = true;
            this.errorText = '';

            try {
                await this.sendLabel();
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isPrinting = false;
            }
        },

        async sendLabel() {
            const { connection } = this.printer;

            if (connection === 'image') {
                downloadLabel(this.drawDefault().canvas, this.product.name);

                return;
            }

            if (connection === 'driver') {
                await printLabelWithDriver(this.drawDefault().canvas, this.size, this.quantity);

                return;
            }

            const isPrinted = await printOnNiimbot(
                connection,
                this.size,
                this.quantity,
                (width, height) => this.draw(width, height).canvas,
            );

            if (isPrinted) {
                toastStore.success('Этикетка напечатана');
            }
        },
    },
};
</script>

<style lang="scss" scoped>
.preview {
    display: grid;
    place-items: center;
    min-height: 200px;
    padding: 20px;
    border-radius: var(--radius);
    background: var(--color-hover);
}

.preview-label {
    max-width: 100%;
    max-height: 190px;
    border-radius: 6px;
    box-shadow: 0 2px 14px rgb(26 34 51 / 14%);
}

.notice {
    display: grid;
    gap: 10px;
    color: var(--color-muted);
}

.setting {
    display: grid;
    align-content: start;
    gap: 6px;
}

.setting-label {
    font-weight: 500;
}

.setting-hint {
    color: var(--color-muted);
    font-size: 14px;
}

.quantity {
    justify-self: start;
}
</style>
