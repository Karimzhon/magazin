<template>
    <BaseModal title="Сканер штрихкода" size="small" @close="$emit('close')">
        <div class="scanner">
            <template v-if="isLive">
                <div class="view">
                    <video ref="video" class="video" autoplay muted playsinline />
                    <span class="frame" aria-hidden="true" />
                </div>
                <p class="text-muted">Наведите рамку на штрихкод</p>
            </template>

            <label class="button button-wide" :class="{ 'button-secondary': isLive }">
                <Camera :size="22" aria-hidden="true" />
                {{ isReading ? 'Читаем…' : 'Сфотографировать штрихкод' }}
                <input
                    class="photo-input"
                    type="file"
                    accept="image/*"
                    capture="environment"
                    :disabled="isReading"
                    @change="readPhoto"
                >
            </label>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>
            <p v-if="!isLive" class="text-muted">
                Снимайте ближе, чтобы штрихкод был чётким и целиком в кадре.
            </p>
        </div>
    </BaseModal>
</template>

<script>
import { Camera } from '@lucide/vue';
import BaseModal from '@/components/base/BaseModal.vue';
import { prepareBarcodeReader, readBarcode } from '@/utils/barcodeReader';
import { resizePhoto } from '@/utils/resizePhoto';

const READ_INTERVAL = 150;
const PHOTO_SIZE = 2000;

/**
 * Сканер камерой телефона. Живую картинку браузер даёт только по HTTPS,
 * по обычному адресу остаётся снимок: он работает везде.
 */
export default {
    name: 'ScannerModal',

    components: {
        BaseModal,
        Camera,
    },

    emits: ['close', 'scan'],

    data() {
        return {
            isLive: false,
            isReading: false,
            errorText: '',
        };
    },

    created() {
        this.stream = null;
        this.timer = null;
        this.isClosed = false;
    },

    mounted() {
        prepareBarcodeReader().catch(() => {
            this.errorText = 'Сканер не загрузился. Проверьте связь и откройте его снова.';
        });
        this.startCamera();
    },

    beforeUnmount() {
        this.stop();
    },

    methods: {
        async startCamera() {
            if (!navigator.mediaDevices?.getUserMedia) {
                return;
            }

            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'environment',
                        width: { ideal: 1280 },
                    },
                });

                this.stream = stream;

                // Пока ждали разрешения, окно могли закрыть.
                if (this.isClosed) {
                    this.stop();

                    return;
                }

                this.isLive = true;
                await this.$nextTick();

                this.$refs.video.srcObject = stream;
                this.scheduleRead();
            } catch {
                // Камеру не разрешили: остаётся снимок.
                this.isLive = false;
            }
        },

        scheduleRead() {
            if (!this.isClosed) {
                this.timer = setTimeout(this.readFrame, READ_INTERVAL);
            }
        },

        async readFrame() {
            const { video } = this.$refs;

            if (video?.videoWidth) {
                const code = await readBarcode(this.takeFrame(video)).catch(() => '');

                if (code && !this.isClosed) {
                    this.finish(code);

                    return;
                }
            }

            this.scheduleRead();
        },

        takeFrame(video) {
            const canvas = document.createElement('canvas');

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            const context = canvas.getContext('2d', { willReadFrequently: true });

            context.drawImage(video, 0, 0);

            return context.getImageData(0, 0, canvas.width, canvas.height);
        },

        async readPhoto(event) {
            const [file] = event.target.files;

            event.target.value = '';

            if (!file) {
                return;
            }

            this.isReading = true;
            this.errorText = '';

            try {
                const code = await readBarcode(await resizePhoto(file, PHOTO_SIZE));

                if (code) {
                    this.finish(code);
                } else {
                    this.errorText = 'Штрихкод не распознан. Снимите ближе и ровнее.';
                }
            } catch {
                this.errorText = 'Не получилось прочитать снимок. Попробуйте ещё раз.';
            } finally {
                this.isReading = false;
            }
        },

        finish(code) {
            this.stop();

            // Короткая вибрация, чтобы не смотреть на экран.
            navigator.vibrate?.(80);
            this.$emit('scan', code);
        },

        stop() {
            this.isClosed = true;
            clearTimeout(this.timer);
            this.stream?.getTracks().forEach((track) => track.stop());
        },
    },
};
</script>

<style lang="scss" scoped>
.scanner {
    display: grid;
    gap: 14px;
    text-align: center;
}

.view {
    position: relative;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    border-radius: var(--radius);
    background: #000000;
}

.video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.frame {
    position: absolute;
    inset: 28% 10%;
    border: 3px solid #ffffff;
    border-radius: var(--radius);
    box-shadow: 0 0 0 999px rgb(0 0 0 / 35%);
}

.photo-input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
}

.button {
    position: relative;
    cursor: pointer;
}
</style>
