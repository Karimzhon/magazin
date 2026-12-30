export const PAYMENT_LABELS = {
    cash: 'Наличные',
    transfer: 'Перевод',
    mixed: 'Смешанная',
    debt: 'В долг',
    none: 'Без записи в ДДС',
};

export const MOVEMENT_LABELS = {
    sale: 'Продажа',
    receipt: 'Поступление',
    receipt_removed: 'Убрано из поступления',
    receipt_restored: 'Возвращено в поступление',
    write_off: 'Списание',
    write_off_removed: 'Возвращено из списания',
    write_off_restored: 'Снова списано',
    initial: 'Начальный остаток',
    correction: 'Исправление остатка',
};

export const WRITE_OFF_REASONS = {
    defect: 'Брак',
    loss: 'Потеря или недостача',
    own_use: 'Для нужд магазина',
    other: 'Другое',
};

export const CONDITION_LABELS = {
    new: 'Новый',
    used: 'Б/у',
};

export const CASH_OR_TRANSFER = [
    { value: 'cash', label: 'Наличные' },
    { value: 'transfer', label: 'Перевод' },
];

/**
 * Как оплатили продажу: наличными, переводом и сколько осталось в долг.
 */
export function getPaymentLines(sale) {
    const lines = [
        { label: 'Наличными', amount: sale.cash_amount },
        { label: 'Переводом', amount: sale.transfer_amount },
        { label: 'В долг', amount: sale.debt_amount },
    ];

    return lines.filter((line) => line.amount > 0);
}
