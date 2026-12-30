<template>
    <nav class="sidebar" :class="{ 'is-collapsed': layout.isSidebarCollapsed }" aria-label="Разделы">
        <template v-for="item in menu" :key="item.title">
            <SideBarGroup v-if="item.sections" :group="item" />
            <RouterLink
                v-else
                :to="item.path"
                class="sidebar-link"
                :class="{ 'is-active': $route.path.startsWith(item.path) }"
            >
                <component :is="item.icon" :size="22" aria-hidden="true" />
                <span>{{ item.title }}</span>
            </RouterLink>
        </template>
    </nav>
</template>

<script>
import { layoutStore } from '@/stores/layout';
import { sessionStore } from '@/stores/session';
import { groupSections } from '@/utils/sections';
import SideBarGroup from './SideBarGroup.vue';

/**
 * Левое меню: развёрнутое или сложенное до значков.
 * На телефоне превращается в нижнюю панель.
 */
export default {
    name: 'SideBar',

    components: {
        SideBarGroup,
    },

    data() {
        return {
            layout: layoutStore,
        };
    },

    computed: {
        menu() {
            return groupSections(sessionStore.sections);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

// Сложенный вид пункта: значок, под ним подпись.
@mixin compact-link {
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    min-height: 64px;
    padding: 0 2px;
    font-size: 13px;
    text-align: center;
}

.sidebar {
    position: sticky;
    top: var(--top-bar-height);
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    gap: 2px;
    width: 236px;
    height: calc(100vh - var(--top-bar-height));
    padding: 16px 12px;
    overflow-y: auto;
    border-right: 1px solid var(--color-line);
    background: var(--color-surface);

    &.is-collapsed {
        width: 110px;
        padding: 12px 8px;

        // Иначе всплывающий список групп обрежется по краю меню.
        overflow: visible;
    }

    @include phone {
        position: fixed;
        top: auto;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 13;
        flex-direction: row;
        gap: 0;
        width: auto;
        height: calc(var(--tab-bar-height) + env(safe-area-inset-bottom));
        padding: 0 2px env(safe-area-inset-bottom);
        overflow: visible;
        border-top: 1px solid var(--color-line);
        border-right: 0;

        &.is-collapsed {
            width: auto;
            padding: 0 2px env(safe-area-inset-bottom);
        }
    }
}

// Стиль общий для ссылок и для кнопок групп внутри SideBarGroup.
:deep(.sidebar-link) {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    gap: 14px;
    min-height: 46px;
    padding: 0 12px;
    border-radius: var(--radius);
    color: var(--color-ink);
    font-weight: 500;
    text-decoration: none;

    &:hover {
        background: var(--color-page);
    }

    &.is-active {
        background: var(--color-primary-tint);
        color: var(--color-primary);
        font-weight: 600;
    }

    .is-collapsed & {
        @include compact-link;
    }

    @include phone {
        @include compact-link;

        flex: 1;
        min-width: 0;
        font-size: 12px;

        .is-collapsed & {
            min-height: 0;
            font-size: 12px;
        }

        &.is-active {
            background: none;
        }
    }
}
</style>
