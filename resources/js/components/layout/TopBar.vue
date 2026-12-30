<template>
    <header class="top-bar">
        <button
            v-if="!isSaleMode"
            type="button"
            class="icon-button collapse-button"
            :aria-label="layout.isSidebarCollapsed ? 'Развернуть меню' : 'Свернуть меню'"
            :aria-expanded="!layout.isSidebarCollapsed"
            @click="layout.toggleSidebar()"
        >
            <PanelLeftOpen v-if="layout.isSidebarCollapsed" :size="22" />
            <PanelLeftClose v-else :size="22" />
        </button>

        <h1 v-if="isSaleMode" class="top-bar-title">Продажа</h1>
        <p v-else class="top-bar-title" :class="{ 'is-hidden-on-phone': session.canSeeCash }">Магазин</p>

        <RouterLink v-if="!isSaleMode" to="/sale" class="button sale-button">
            <ShoppingCart :size="19" aria-hidden="true" />
            <span class="sale-button-text">Перейти в режим продаж</span>
            <span class="sale-button-short-text">Продажа</span>
        </RouterLink>

        <time class="date" :class="{ 'is-wide-only': !isSaleMode }" :datetime="isoDate">{{ formatLongDate(now) }}</time>
        <CashBadge v-if="session.canSeeCash" />
        <UserMenu :is-sale-mode="isSaleMode" />
    </header>
</template>

<script>
import { PanelLeftClose, PanelLeftOpen, ShoppingCart } from '@lucide/vue';
import { layoutStore } from '@/stores/layout';
import { cashStore } from '@/stores/cash';
import { sessionStore } from '@/stores/session';
import { formatLongDate, toIsoDate } from '@/utils/format';
import CashBadge from './CashBadge.vue';
import UserMenu from './UserMenu.vue';

const REFRESH_INTERVAL = 60000;

export default {
    name: 'TopBar',

    components: {
        CashBadge,
        PanelLeftClose,
        PanelLeftOpen,
        ShoppingCart,
        UserMenu,
    },

    props: {
        // В режиме продаж левого меню нет, разделы открываются из меню пользователя.
        isSaleMode: {
            type: Boolean,
            required: true,
        },
    },

    data() {
        return {
            layout: layoutStore,
            session: sessionStore,
            now: new Date(),
        };
    },

    computed: {
        isoDate() {
            return toIsoDate(this.now);
        },
    },

    created() {
        this.refresh();

        // Раз в минуту: на другом устройстве могли продать, а ночью меняется дата.
        this.timer = setInterval(this.refresh, REFRESH_INTERVAL);
    },

    beforeUnmount() {
        clearInterval(this.timer);
    },

    methods: {
        formatLongDate,

        refresh() {
            this.now = new Date();

            if (this.session.canSeeCash) {
                cashStore.load();
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.top-bar {
    position: sticky;
    top: 0;
    z-index: 14;
    display: flex;
    align-items: center;
    gap: 12px;
    height: var(--top-bar-height);
    padding: 0 16px;
    border-bottom: 1px solid var(--color-line);
    background: var(--color-surface);

    @include phone {
        gap: 8px;
        padding: 0 12px 0 16px;
    }
}

.top-bar-title {
    min-width: 0;
    margin-right: auto;
    padding-left: 8px;
    overflow: hidden;
    font-size: 19px;
    font-weight: 650;
    text-overflow: ellipsis;

    @include phone {
        padding-left: 0;

        &.is-hidden-on-phone {
            display: none;
        }
    }
}

.date {
    margin: 0 8px;
    color: var(--color-muted);
    white-space: nowrap;

    // Рядом с кнопкой режима продаж дате на узком экране не хватает места.
    &.is-wide-only {
        @include tablet {
            display: none;
        }
    }

    @include phone {
        display: none;
    }
}

.collapse-button {
    @include phone {
        display: none;
    }
}

.sale-button {
    flex-shrink: 0;
    min-height: 42px;

    @include phone {
        order: 1;
        padding: 0 14px;

        svg {
            display: none;
        }
    }
}

.sale-button-short-text {
    display: none;
}

@include phone {
    .sale-button-text {
        display: none;
    }

    .sale-button-short-text {
        display: inline;
    }
}
</style>
