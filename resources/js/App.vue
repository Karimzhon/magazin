<template>
    <div class="app" :class="{ 'has-sidebar': hasSidebar }">
        <TopBar v-if="hasTopBar" :is-sale-mode="!hasSidebar" />
        <div class="app-body">
            <SideBar v-if="hasSidebar" />
            <main class="app-content">
                <RouterView />
            </main>
        </div>
        <ToastList />
        <OnScreenKeyboard />
    </div>
</template>

<script>
import { onDataChange } from '@/api/client';
import OnScreenKeyboard from '@/components/keyboard/OnScreenKeyboard.vue';
import SideBar from '@/components/layout/SideBar.vue';
import ToastList from '@/components/layout/ToastList.vue';
import TopBar from '@/components/layout/TopBar.vue';
import { cashStore } from '@/stores/cash';
import { sessionStore } from '@/stores/session';

export default {
    name: 'App',

    components: {
        OnScreenKeyboard,
        SideBar,
        ToastList,
        TopBar,
    },

    created() {
        // Касса в шапке обновляется сразу после любого сохранения.
        onDataChange(() => {
            if (sessionStore.canSeeCash) {
                cashStore.load();
            }
        });
    },

    computed: {
        // Пока адрес не определён, панели не показываем, чтобы они не мелькали.
        layout() {
            return this.$route.meta.layout ?? 'empty';
        },

        hasTopBar() {
            return this.layout !== 'empty';
        },

        hasSidebar() {
            return this.layout === 'sections';
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.app-body {
    display: flex;
    padding-bottom: var(--keyboard-height);
}

.app-content {
    flex: 1;
    min-width: 0;
}

// Место под нижнее меню на телефоне.
.has-sidebar .app-content {
    @include phone {
        padding-bottom: calc(var(--tab-bar-height) + env(safe-area-inset-bottom));
    }
}
</style>
