<template>
    <span>
        <button type="button" class="icon-button" aria-label="Сканировать камерой" @click="isOpen = true">
            <ScanBarcode :size="22" />
        </button>
        <Teleport to="body">
            <ScannerModal v-if="isOpen" @close="isOpen = false" @scan="onScan" />
        </Teleport>
    </span>
</template>

<script>
import { ScanBarcode } from '@lucide/vue';
import ScannerModal from './ScannerModal.vue';

/**
 * Кнопка внутри поля. Показывать её стоит только на телефоне: isMobileDevice.
 */
export default {
    name: 'ScanButton',

    components: {
        ScanBarcode,
        ScannerModal,
    },

    emits: ['scan'],

    data() {
        return {
            isOpen: false,
        };
    },

    methods: {
        onScan(code) {
            this.isOpen = false;
            this.$emit('scan', code);
        },
    },
};
</script>
