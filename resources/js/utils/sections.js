import {
    ArrowLeftRight,
    BookOpen,
    History,
    PackageMinus,
    PackagePlus,
    Settings,
    Tags,
    UserCog,
    Users,
    Wallet,
    Warehouse,
} from '@lucide/vue';

const GROUPS = {
    directory: {
        title: 'Справочник',
        icon: BookOpen,
    },
    operations: {
        title: 'Операции',
        icon: ArrowLeftRight,
    },
};

// group: пункт меню, внутри которого лежит раздел.
const SHOP_SECTIONS = [
    {
        path: '/products',
        title: 'Номенклатура',
        icon: Tags,
        group: 'directory',
    },
    {
        path: '/stock',
        title: 'Склад',
        icon: Warehouse,
        group: 'directory',
    },
    {
        path: '/history',
        title: 'История продаж',
        icon: History,
        group: 'directory',
    },
    {
        path: '/debts',
        title: 'Долги клиентов',
        icon: Users,
        group: 'directory',
    },
    {
        path: '/receipts',
        title: 'Поступление',
        icon: PackagePlus,
        group: 'operations',
    },
    {
        path: '/write-offs',
        title: 'Списание',
        icon: PackageMinus,
        group: 'operations',
    },
    {
        path: '/cash',
        title: 'ДДС',
        icon: Wallet,
        group: 'operations',
    },
    {
        path: '/settings',
        title: 'Настройки',
        icon: Settings,
    },
];

const USERS_SECTION = {
    path: '/users',
    title: 'Пользователи',
    icon: UserCog,
};

/**
 * Разделы, которые открыты этой роли. Продавцу доступен только режим продаж.
 */
export function getSections(role) {
    if (role === 'superadmin') {
        return [...SHOP_SECTIONS, USERS_SECTION];
    }

    return role === 'admin' ? SHOP_SECTIONS : [];
}

/**
 * Собирает разделы в пункты меню: у группы внутри есть свой список sections.
 */
export function groupSections(sections) {
    const menu = [];

    sections.forEach((section) => {
        if (!section.group) {
            menu.push(section);

            return;
        }

        const group = menu.find((item) => item.key === section.group);

        if (group) {
            group.sections.push(section);
        } else {
            menu.push({
                ...GROUPS[section.group],
                key: section.group,
                sections: [section],
            });
        }
    });

    return menu;
}
