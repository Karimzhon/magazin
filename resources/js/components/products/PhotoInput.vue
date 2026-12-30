<template>
    <div class="photo">
        <label class="photo-frame" :class="{ 'has-photo': previewUrl }">
            <input
                ref="input"
                class="photo-input"
                type="file"
                accept="image/*"
                aria-label="Фото товара"
                @change="onChange"
            >
            <img v-if="previewUrl" :src="previewUrl" alt="Фото товара">
            <span v-else class="photo-empty">
                <ImagePlus :size="28" aria-hidden="true" />
                Добавить фото
            </span>
        </label>
        <button v-if="previewUrl" type="button" class="text-button photo-remove" @click="remove">
            Убрать фото
        </button>
        <p v-if="errorText" class="text-danger">{{ errorText }}</p>
    </div>
</template>

<script>
import { ImagePlus } from '@lucide/vue';
import { resizePhoto } from '@/utils/resizePhoto';

/**
 * Выбор фото с предпросмотром. Значение: File — новое фото,
 * null — фото убрали, undefined — ничего не меняли.
 */
export default {
    name: 'PhotoInput',

    components: {
        ImagePlus,
    },

    props: {
        // Фото, которое уже сохранено у товара.
        savedUrl: {
            type: String,
            default: null,
        },
        modelValue: {
            type: File,
            default: undefined,
        },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            localUrl: '',
            errorText: '',
        };
    },

    computed: {
        previewUrl() {
            if (this.modelValue === undefined) {
                return this.savedUrl;
            }

            return this.modelValue === null ? '' : this.localUrl;
        },
    },

    beforeUnmount() {
        this.releaseLocalUrl();
    },

    methods: {
        async onChange(event) {
            const [file] = event.target.files;

            // Чтобы тот же файл можно было выбрать ещё раз.
            event.target.value = '';
            this.errorText = '';

            if (!file) {
                return;
            }

            try {
                const photo = await resizePhoto(file);

                this.releaseLocalUrl();
                this.localUrl = URL.createObjectURL(photo);
                this.$emit('update:modelValue', photo);
            } catch (error) {
                this.errorText = error.message;
            }
        },

        remove() {
            this.releaseLocalUrl();
            this.$emit('update:modelValue', null);
        },

        releaseLocalUrl() {
            URL.revokeObjectURL(this.localUrl);
            this.localUrl = '';
        },
    },
};
</script>

<style lang="scss" scoped>
.photo {
    display: grid;
    align-content: start;
    justify-items: center;
    gap: 8px;
}

.photo-frame {
    position: relative;
    display: grid;
    place-items: center;
    width: 100%;
    aspect-ratio: 1;
    overflow: hidden;
    border-radius: var(--radius);
    background: var(--color-soft);
    cursor: pointer;

    &:hover {
        background: var(--color-soft-dark);
    }

    &:focus-within {
        outline: 3px solid var(--color-primary);
    }

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
}

.photo-input {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
}

.photo-empty {
    display: grid;
    justify-items: center;
    gap: 8px;
    padding: 8px;
    color: var(--color-muted);
    font-size: 15px;
    text-align: center;
}

.photo-remove {
    min-height: 32px;
    font-size: 15px;
}
</style>
