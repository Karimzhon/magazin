<template>
    <div v-if="list.error" class="list-state">
        <p>{{ list.error }}</p>
        <button type="button" class="button button-secondary" @click="list.load()">
            Повторить
        </button>
    </div>
    <div v-else-if="list.isLoaded && list.items.length === 0" class="list-state">
        <p>{{ emptyText }}</p>
        <slot />
    </div>
    <p v-else-if="!list.isLoaded" class="list-state text-muted">Загрузка…</p>
    <button
        v-else-if="list.hasMore"
        type="button"
        class="button button-secondary list-more"
        :disabled="list.isLoading"
        @click="list.loadMore()"
    >
        Показать ещё
    </button>
</template>

<script>
/**
 * Что показать под списком: загрузку, ошибку, пустое состояние
 * или кнопку «Показать ещё».
 */
export default {
    name: 'ListState',

    props: {
        list: {
            type: Object,
            required: true,
        },
        emptyText: {
            type: String,
            required: true,
        },
    },
};
</script>

<style lang="scss" scoped>
.list-state {
    display: grid;
    justify-items: center;
    gap: 16px;
    padding: 48px 16px;
    border-top: 1px solid var(--color-line);
    color: var(--color-muted);
    text-align: center;
}

.list-more {
    display: flex;
    margin: 0 auto 16px;
}
</style>
