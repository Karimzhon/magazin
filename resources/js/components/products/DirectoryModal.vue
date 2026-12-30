<template>
    <BaseModal :title="isPicking ? texts.newTitle : 'Бренды и категории'" size="small" @close="$emit('close')">
        <div class="form">
            <SegmentedControl v-if="!isPicking" v-model="directory" label="Справочник" :options="tabs" />

            <form class="add" @submit.prevent="add">
                <input
                    v-model="newName"
                    class="input"
                    autocomplete="off"
                    :aria-label="texts.newTitle"
                    :placeholder="texts.placeholder"
                    :autofocus="isPicking"
                >
                <button type="submit" class="button" :disabled="isSaving || newName.trim() === ''">
                    Добавить
                </button>
            </form>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <ul v-if="!isPicking && items.length > 0" class="items">
                <li v-for="item in items" :key="item.id" class="item">
                    <form v-if="item.id === editedId" class="add" @submit.prevent="rename(item)">
                        <input v-model="editedName" class="input" autocomplete="off" aria-label="Название">
                        <button type="submit" class="button" :disabled="isSaving || editedName.trim() === ''">
                            Сохранить
                        </button>
                    </form>
                    <template v-else>
                        <span class="item-name">{{ item.name }}</span>
                        <span class="text-muted">{{ describeCount(item.products_count) }}</span>
                        <button
                            type="button"
                            class="icon-button"
                            :aria-label="`Переименовать ${item.name}`"
                            @click="startRename(item)"
                        >
                            <Pencil :size="19" />
                        </button>
                        <button
                            type="button"
                            class="icon-button"
                            :aria-label="`Удалить ${item.name}`"
                            :disabled="isSaving"
                            @click="remove(item)"
                        >
                            <Trash2 :size="19" />
                        </button>
                    </template>
                </li>
            </ul>
            <p v-else-if="!isPicking && isLoaded" class="text-muted">Список пуст. Добавьте первое название.</p>
        </div>
    </BaseModal>
</template>

<script>
import { Pencil, Trash2 } from '@lucide/vue';
import { directoriesApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { pluralize } from '@/utils/format';

const TEXTS = {
    brands: {
        newTitle: 'Новый бренд',
        placeholder: 'Например, Apple',
    },
    categories: {
        newTitle: 'Новая категория',
        placeholder: 'Например, Чехлы',
    },
};

/**
 * Справочники брендов и категорий.
 *
 * Открывается двумя способами: целиком из номенклатуры или в виде
 * одного поля из карточки товара (is-picking), чтобы быстро добавить нужное.
 */
export default {
    name: 'DirectoryModal',

    components: {
        BaseModal,
        Pencil,
        SegmentedControl,
        Trash2,
    },

    props: {
        // brands или categories
        initialDirectory: {
            type: String,
            default: 'brands',
        },
        isPicking: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['close', 'created', 'changed'],

    data() {
        return {
            directory: this.initialDirectory,
            tabs: [
                { value: 'brands', label: 'Бренды' },
                { value: 'categories', label: 'Категории' },
            ],
            items: [],
            isLoaded: false,
            isSaving: false,
            newName: '',
            editedId: null,
            editedName: '',
            errorText: '',
        };
    },

    computed: {
        texts() {
            return TEXTS[this.directory];
        },
    },

    watch: {
        directory() {
            this.items = [];
            this.isLoaded = false;
            this.newName = '';
            this.editedId = null;
            this.errorText = '';
            this.load();
        },
    },

    mounted() {
        if (!this.isPicking) {
            this.load();
        }
    },

    methods: {
        describeCount(count) {
            return `${count} ${pluralize(count, 'товар', 'товара', 'товаров')}`;
        },

        async load() {
            const { directory } = this;

            try {
                const { data } = await directoriesApi.list(directory);

                // Пока шёл запрос, могли переключить вкладку.
                if (directory === this.directory) {
                    this.items = data;
                    this.isLoaded = true;
                }
            } catch (error) {
                this.errorText = error.message;
            }
        },

        add() {
            return this.save(async () => {
                const { data } = await directoriesApi.create(this.directory, { name: this.newName });

                this.newName = '';
                this.$emit('created', data);
            });
        },

        startRename(item) {
            this.editedId = item.id;
            this.editedName = item.name;
        },

        rename(item) {
            return this.save(async () => {
                await directoriesApi.update(this.directory, item.id, { name: this.editedName });

                this.editedId = null;
            });
        },

        remove(item) {
            return this.save(() => directoriesApi.remove(this.directory, item.id));
        },

        async save(action) {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                await action();

                this.$emit('changed');

                if (!this.isPicking) {
                    await this.load();
                }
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
.add {
    display: grid;
    flex: 1;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 8px;
}

.items {
    margin: 0;
    padding: 0;
    list-style: none;
}

.item {
    display: flex;
    align-items: center;
    gap: 4px;
    min-height: 56px;
    padding: 4px 0;
    border-top: 1px solid var(--color-line);
}

.item-name {
    flex: 1;
    min-width: 0;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.item .text-muted {
    margin-right: 8px;
    font-size: 14px;
}
</style>
