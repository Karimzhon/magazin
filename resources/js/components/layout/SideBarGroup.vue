<template>
    <div ref="group" class="group" :class="{ 'is-compact': layout.isMenuCompact }" @keydown.esc="isPopupOpen = false">
        <button
            type="button"
            class="sidebar-link"
            :class="{ 'is-active': isActive && !isListVisible }"
            :aria-expanded="isListVisible"
            @click="toggle"
        >
            <component :is="group.icon" :size="22" aria-hidden="true" />
            <span class="group-title">{{ group.title }}</span>
            <ChevronDown class="group-arrow" :class="{ 'is-open': isListVisible }" :size="18" aria-hidden="true" />
        </button>

        <div v-if="isListVisible" class="group-list">
            <RouterLink
                v-for="section in group.sections"
                :key="section.path"
                :to="section.path"
                class="group-link"
                :class="{ 'is-active': $route.path.startsWith(section.path) }"
                @click="isPopupOpen = false"
            >
                <component :is="section.icon" :size="20" aria-hidden="true" />
                {{ section.title }}
            </RouterLink>
        </div>
    </div>
</template>

<script>
import { ChevronDown } from '@lucide/vue';
import { layoutStore } from '@/stores/layout';

/**
 * Пункт меню с вложенными разделами. В широком меню список раскрывается
 * под ним, в узком и на телефоне — всплывает рядом.
 */
export default {
    name: 'SideBarGroup',

    components: {
        ChevronDown,
    },

    props: {
        group: {
            type: Object,
            required: true,
        },
    },

    data() {
        return {
            layout: layoutStore,
            isPopupOpen: false,
        };
    },

    computed: {
        isActive() {
            return this.group.sections.some((section) => this.$route.path.startsWith(section.path));
        },

        isListVisible() {
            if (this.layout.isMenuCompact) {
                return this.isPopupOpen;
            }

            return !this.layout.closedGroups.includes(this.group.key);
        },
    },

    watch: {
        'layout.isMenuCompact'() {
            this.isPopupOpen = false;
        },
    },

    mounted() {
        document.addEventListener('pointerdown', this.closeOutside);
    },

    beforeUnmount() {
        document.removeEventListener('pointerdown', this.closeOutside);
    },

    methods: {
        toggle() {
            if (this.layout.isMenuCompact) {
                this.isPopupOpen = !this.isPopupOpen;
            } else {
                this.layout.toggleGroup(this.group.key);
            }
        },

        closeOutside(event) {
            if (!this.$refs.group.contains(event.target)) {
                this.isPopupOpen = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.group {
    position: relative;

    @include phone {
        display: flex;
        flex: 1;
        min-width: 0;
    }
}

.sidebar-link {
    width: 100%;
    border: 0;
    background: none;
    text-align: left;
}

.group-arrow {
    margin-left: auto;
    color: var(--color-muted);
    transition: transform 0.15s;

    &.is-open {
        transform: rotate(180deg);
    }

    .is-compact & {
        display: none;
    }
}

.group-list {
    display: grid;
    gap: 2px;
    padding: 2px 0 6px 18px;

    .is-compact & {
        position: absolute;
        top: 0;
        left: calc(100% + 14px);
        z-index: 14;
        width: 230px;
        padding: 8px;
        border: 1px solid var(--color-line);
        border-radius: var(--radius);
        background: var(--color-surface);
        box-shadow: var(--shadow-floating);

        // На телефоне список всплывает над нижней панелью во всю ширину.
        @include phone {
            position: fixed;
            top: auto;
            right: 8px;
            bottom: calc(var(--tab-bar-height) + env(safe-area-inset-bottom) + 8px);
            left: 8px;
            width: auto;
        }
    }
}

.group-link {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    padding: 0 12px;
    border-radius: var(--radius-small);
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

    @include phone {
        min-height: 52px;
    }
}
</style>
