import { reactive } from 'vue';

const COLLAPSED_KEY = 'isSidebarCollapsed';
const CLOSED_GROUPS_KEY = 'closedMenuGroups';
const PHONE_WIDTH = 719;
const TABLET_WIDTH = 1099;

const phoneScreen = window.matchMedia(`(max-width: ${PHONE_WIDTH}px)`);

function read(key, defaultValue) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? defaultValue;
    } catch {
        return defaultValue;
    }
}

function save(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Память браузера закрыта: меню просто не запомнит состояние.
    }
}

/**
 * Вид левого меню. Выбор запоминается в браузере.
 */
export const layoutStore = reactive({
    isPhone: phoneScreen.matches,
    isSidebarCollapsed: read(COLLAPSED_KEY, window.innerWidth <= TABLET_WIDTH),
    closedGroups: read(CLOSED_GROUPS_KEY, []),

    // В узком меню нет места для вложенных разделов, они открываются рядом.
    get isMenuCompact() {
        return layoutStore.isPhone || layoutStore.isSidebarCollapsed;
    },

    toggleSidebar() {
        layoutStore.isSidebarCollapsed = !layoutStore.isSidebarCollapsed;
        save(COLLAPSED_KEY, layoutStore.isSidebarCollapsed);
    },

    toggleGroup(key) {
        const { closedGroups } = layoutStore;

        layoutStore.closedGroups = closedGroups.includes(key)
            ? closedGroups.filter((group) => group !== key)
            : [...closedGroups, key];
        save(CLOSED_GROUPS_KEY, layoutStore.closedGroups);
    },
});

phoneScreen.addEventListener('change', (event) => {
    layoutStore.isPhone = event.matches;
});
