<template>
    <div ref="menu" class="user-menu" @keydown.esc="close">
        <button
            type="button"
            class="user-button"
            :aria-expanded="isOpen"
            aria-haspopup="true"
            aria-label="Меню пользователя"
            @click="isOpen ? close() : (isOpen = true)"
        >
            <span class="user-avatar" aria-hidden="true">{{ avatarLetter }}</span>
        </button>

        <nav v-if="isOpen" class="user-panel" aria-label="Меню пользователя">
            <p class="user-info">
                <strong>{{ session.user?.login }}</strong>
                {{ roleLabel }}
            </p>
            <template v-for="item in menu" :key="item.title">
                <button
                    v-if="item.sections"
                    type="button"
                    class="user-link"
                    :aria-expanded="openGroup === item.key"
                    @click="toggleGroup(item.key)"
                >
                    <component :is="item.icon" :size="20" aria-hidden="true" />
                    {{ item.title }}
                    <ChevronDown
                        class="user-arrow"
                        :class="{ 'is-open': openGroup === item.key }"
                        :size="18"
                        aria-hidden="true"
                    />
                </button>
                <template v-if="!item.sections || openGroup === item.key">
                    <RouterLink
                        v-for="section in item.sections ?? [item]"
                        :key="section.path"
                        :to="section.path"
                        class="user-link"
                        :class="{ 'is-nested': item.sections }"
                        @click="close"
                    >
                        <component :is="section.icon" :size="20" aria-hidden="true" />
                        {{ section.title }}
                    </RouterLink>
                </template>
            </template>
            <button
                type="button"
                class="user-link"
                role="switch"
                :aria-checked="keyboard.isEnabled"
                @click="keyboard.toggle()"
            >
                <Keyboard :size="20" aria-hidden="true" />
                Экранная клавиатура
                <span class="switch" :class="{ 'is-on': keyboard.isEnabled }" aria-hidden="true" />
            </button>
            <button v-if="installation.prompt" type="button" class="user-link" @click="install">
                <MonitorDown :size="20" aria-hidden="true" />
                Установить приложение
            </button>
            <button type="button" class="user-link user-logout" @click="logout">
                <LogOut :size="20" aria-hidden="true" />
                Выйти
            </button>
        </nav>
    </div>
</template>

<script>
import { ChevronDown, Keyboard, LogOut, MonitorDown } from '@lucide/vue';
import { installStore } from '@/stores/install';
import { keyboardStore } from '@/stores/keyboard';
import { sessionStore } from '@/stores/session';
import { toastStore } from '@/stores/toast';
import { ROLE_LABELS } from '@/utils/roles';
import { groupSections } from '@/utils/sections';

export default {
    name: 'UserMenu',

    components: {
        ChevronDown,
        Keyboard,
        LogOut,
        MonitorDown,
    },

    props: {
        isSaleMode: {
            type: Boolean,
            required: true,
        },
    },

    data() {
        return {
            session: sessionStore,
            keyboard: keyboardStore,
            installation: installStore,
            isOpen: false,
            openGroup: null,
        };
    },

    computed: {
        avatarLetter() {
            return this.session.user?.login.charAt(0).toUpperCase();
        },

        roleLabel() {
            return ROLE_LABELS[this.session.user?.role];
        },

        /**
         * В режиме продаж левого меню нет, поэтому разделы показываем здесь.
         */
        menu() {
            return this.isSaleMode ? groupSections(this.session.sections) : [];
        },
    },

    mounted() {
        document.addEventListener('pointerdown', this.closeOutside);
    },

    beforeUnmount() {
        document.removeEventListener('pointerdown', this.closeOutside);
    },

    methods: {
        close() {
            this.isOpen = false;
            this.openGroup = null;
        },

        toggleGroup(key) {
            this.openGroup = this.openGroup === key ? null : key;
        },

        closeOutside(event) {
            if (!this.$refs.menu.contains(event.target)) {
                this.close();
            }
        },

        install() {
            this.close();
            this.installation.install();
        },

        async logout() {
            try {
                await this.session.logout();
                this.$router.replace('/login');
            } catch (error) {
                toastStore.error(error.message);
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.user-menu {
    position: relative;
    flex-shrink: 0;

    @include phone {
        order: 2;
    }
}

.user-button {
    display: block;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: none;
}

.user-avatar {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--color-primary-tint);
    color: var(--color-primary);
    font-size: 17px;
    font-weight: 650;
}

.user-info {
    display: grid;
    padding: 8px 12px 10px;
    color: var(--color-muted);
    font-size: 14px;

    strong {
        color: var(--color-ink);
        font-size: 16px;
        overflow-wrap: anywhere;
    }
}

.user-panel {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    width: 310px;
    max-height: calc(100dvh - var(--top-bar-height) - 24px);
    padding: 8px;
    overflow-y: auto;
    border: 1px solid var(--color-line);
    border-radius: var(--radius);
    background: var(--color-surface);
    box-shadow: var(--shadow-floating);

    @include phone {
        position: fixed;
        top: calc(var(--top-bar-height) + 4px);
        right: 8px;
        left: 8px;
        width: auto;
    }
}

.user-link {
    display: flex;
    align-items: center;
    gap: 14px;
    width: 100%;
    min-height: 46px;
    padding: 0 12px;
    border: 0;
    border-radius: var(--radius-small);
    background: none;
    color: var(--color-ink);
    font-weight: 500;
    text-align: left;
    text-decoration: none;
    white-space: nowrap;

    &:hover {
        background: var(--color-hover);
    }

    &.is-nested {
        padding-left: 30px;
    }

    @include phone {
        min-height: 50px;
    }
}

.user-arrow {
    margin-left: auto;
    color: var(--color-muted);
    transition: transform 0.15s;

    &.is-open {
        transform: rotate(180deg);
    }
}

.switch {
    position: relative;
    flex-shrink: 0;
    width: 44px;
    height: 26px;
    margin-left: auto;
    border-radius: 13px;
    background: #c5ccd9;

    &::after {
        content: '';
        position: absolute;
        top: 3px;
        left: 3px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #ffffff;
        transition: transform 0.15s;
    }

    &.is-on {
        background: var(--color-primary);

        &::after {
            transform: translateX(18px);
        }
    }
}

.user-logout {
    color: var(--color-danger);

    &:hover {
        background: var(--color-danger-tint);
        color: var(--color-danger);
    }
}

.user-link + .user-logout {
    margin-top: 4px;
}
</style>
