import { createRouter, createWebHistory } from 'vue-router';
import { onUnauthorized } from '@/api/client';
import CashFlowPage from '@/pages/CashFlowPage.vue';
import DebtsPage from '@/pages/DebtsPage.vue';
import LoginPage from '@/pages/LoginPage.vue';
import ProductsPage from '@/pages/ProductsPage.vue';
import ReceiptCreatePage from '@/pages/ReceiptCreatePage.vue';
import ReceiptPage from '@/pages/ReceiptPage.vue';
import ReceiptsPage from '@/pages/ReceiptsPage.vue';
import SalePage from '@/pages/SalePage.vue';
import SalesHistoryPage from '@/pages/SalesHistoryPage.vue';
import SettingsPage from '@/pages/SettingsPage.vue';
import StockPage from '@/pages/StockPage.vue';
import UsersPage from '@/pages/UsersPage.vue';
import WriteOffCreatePage from '@/pages/WriteOffCreatePage.vue';
import WriteOffPage from '@/pages/WriteOffPage.vue';
import WriteOffsPage from '@/pages/WriteOffsPage.vue';
import { sessionStore } from '@/stores/session';
import { toastStore } from '@/stores/toast';

// layout: empty — без панелей, sale — режим продаж, sections — с левым меню.
const routes = [
    {
        path: '/login',
        component: LoginPage,
        meta: { title: 'Вход', layout: 'empty' },
    },
    {
        path: '/products',
        component: ProductsPage,
        meta: { title: 'Номенклатура', layout: 'sections' },
    },
    {
        path: '/stock',
        component: StockPage,
        meta: { title: 'Склад', layout: 'sections' },
    },
    {
        path: '/sale',
        component: SalePage,
        meta: { title: 'Продажа', layout: 'sale' },
    },
    {
        path: '/receipts',
        component: ReceiptsPage,
        meta: { title: 'Поступление', layout: 'sections' },
    },
    {
        path: '/receipts/new',
        component: ReceiptCreatePage,
        meta: { title: 'Новое поступление', layout: 'sections' },
    },
    {
        path: '/receipts/:receiptId(\\d+)',
        component: ReceiptPage,
        meta: { title: 'Поступление', layout: 'sections' },
    },
    {
        path: '/write-offs',
        component: WriteOffsPage,
        meta: { title: 'Списание', layout: 'sections' },
    },
    {
        path: '/write-offs/new',
        component: WriteOffCreatePage,
        meta: { title: 'Новое списание', layout: 'sections' },
    },
    {
        path: '/write-offs/:writeOffId(\\d+)',
        component: WriteOffPage,
        meta: { title: 'Списание', layout: 'sections' },
    },
    {
        path: '/history',
        component: SalesHistoryPage,
        meta: { title: 'История продаж', layout: 'sections' },
    },
    {
        path: '/cash',
        component: CashFlowPage,
        meta: { title: 'ДДС', layout: 'sections' },
    },
    {
        path: '/debts/:customerId(\\d+)?',
        component: DebtsPage,
        meta: { title: 'Долги клиентов', layout: 'sections' },
    },
    {
        path: '/settings',
        component: SettingsPage,
        meta: { title: 'Настройки', layout: 'sections' },
    },
    {
        path: '/users',
        component: UsersPage,
        meta: { title: 'Пользователи', layout: 'sections' },
    },
    {
        path: '/:path(.*)*',
        redirect: '/sale',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        const isSamePage = to.matched[0] === from.matched[0];
        const hasTwoColumns = window.matchMedia('(min-width: 1100px)').matches;

        // Рядом со списком открылся другой клиент: список остаётся на месте.
        if (isSamePage && hasTwoColumns) {
            return false;
        }

        return savedPosition ?? { top: 0 };
    },
});

router.beforeEach(async (to) => {
    if (!sessionStore.isLoaded) {
        try {
            await sessionStore.load();
        } catch (error) {
            toastStore.error(error.message);
        }
    }

    const isLoginPage = to.path === '/login';

    if (!sessionStore.user && !isLoginPage) {
        return '/login';
    }

    if (sessionStore.user && isLoginPage) {
        return '/sale';
    }

    const isSection = to.meta.layout === 'sections';
    const isAllowed = sessionStore.sections.some((section) => to.path.startsWith(section.path));

    if (isSection && !isAllowed) {
        return '/sale';
    }

    return true;
});

onUnauthorized(() => {
    sessionStore.user = null;
    router.replace('/login');
});

router.afterEach((to) => {
    document.title = to.meta.title;
});

export default router;
