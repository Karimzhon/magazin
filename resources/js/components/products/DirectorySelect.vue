<template>
    <div class="directory-select">
        <select
            v-bind="$attrs"
            class="input select"
            :value="modelValue ?? ''"
            @change="$emit('update:modelValue', Number($event.target.value) || null)"
        >
            <option value="">Не выбрано</option>
            <option v-for="item in items" :key="item.id" :value="item.id">{{ item.name }}</option>
        </select>
        <button
            type="button"
            class="add-button"
            :aria-label="directory === 'brands' ? 'Новый бренд' : 'Новая категория'"
            @click="isModalOpen = true"
        >
            <Plus :size="22" />
        </button>

        <!-- Окно вынесено из формы товара: иначе его отправка сохранила бы и сам товар. -->
        <Teleport to="body">
            <DirectoryModal
                v-if="isModalOpen"
                is-picking
                :initial-directory="directory"
                @close="isModalOpen = false"
                @created="onCreated"
            />
        </Teleport>
    </div>
</template>

<script>
import { Plus } from '@lucide/vue';
import { directoriesApi } from '@/api';
import { toastStore } from '@/stores/toast';
import DirectoryModal from './DirectoryModal.vue';

/**
 * Выбор бренда или категории из списка. Рядом кнопка, чтобы добавить новое.
 */
export default {
    name: 'DirectorySelect',

    components: {
        DirectoryModal,
        Plus,
    },

    inheritAttrs: false,

    props: {
        modelValue: {
            type: Number,
            default: null,
        },

        // brands или categories
        directory: {
            type: String,
            required: true,
        },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            items: [],
            isModalOpen: false,
        };
    },

    mounted() {
        this.load();
    },

    methods: {
        async load() {
            try {
                const { data } = await directoriesApi.list(this.directory);

                this.items = data;
            } catch (error) {
                toastStore.error(error.message);
            }
        },

        async onCreated(item) {
            this.isModalOpen = false;

            await this.load();
            this.$emit('update:modelValue', item.id);
        },
    },
};
</script>

<style lang="scss" scoped>
.directory-select {
    display: grid;
    grid-template-columns: minmax(0, 1fr) var(--control-height);
    gap: 8px;
}

.add-button {
    display: grid;
    place-items: center;
    height: var(--control-height);
    padding: 0;
    border: 0;
    border-radius: var(--radius);
    background: var(--color-soft);

    &:hover {
        background: var(--color-soft-dark);
    }
}
</style>
