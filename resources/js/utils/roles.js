export const ROLE_LABELS = {
    superadmin: 'Суперадмин',
    admin: 'Администратор',
    seller: 'Продавец',
};

/**
 * Роли, которые суперадмин может выдать.
 */
export const ASSIGNABLE_ROLES = [
    {
        value: 'seller',
        label: ROLE_LABELS.seller,
        description: 'Только режим продаж. Закупочных цен не видит',
    },
    {
        value: 'admin',
        label: ROLE_LABELS.admin,
        description: 'Все разделы, кроме пользователей',
    },
];
