const NON_BREAKING_SPACE = '\u00a0';

const numberFormat = new Intl.NumberFormat('ru-RU');

const dateFormat = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const longDateFormat = new Intl.DateTimeFormat('ru-RU', {
    weekday: 'short',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const timeFormat = new Intl.DateTimeFormat('ru-RU', {
    hour: '2-digit',
    minute: '2-digit',
});

export function formatNumber(value) {
    return numberFormat.format(value ?? 0).replace('-', '−');
}

export function formatMoney(value) {
    return `${formatNumber(value)}${NON_BREAKING_SPACE}₸`;
}

export function formatQuantity(value) {
    return `${formatNumber(value)}${NON_BREAKING_SPACE}шт.`;
}

export function formatDateTime(value) {
    const date = new Date(value);

    const day = dateFormat.format(date).replace(' г.', '');

    return `${day}, ${timeFormat.format(date)}`;
}

export function formatPhone(phone) {
    const parts = /^7(\d{3})(\d{3})(\d{2})(\d{2})$/.exec(phone);

    if (!parts) {
        return `+${phone}`;
    }

    return `+7 ${parts.slice(1).join(' ')}`;
}

/**
 * Дата в виде 2026-12-29 по местному времени, как её ждёт сервер.
 */
export function toIsoDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

/**
 * Выбирает форму слова: 1 товар, 2 товара, 5 товаров.
 */
export function pluralize(count, one, few, many) {
    const lastTwoDigits = count % 100;
    const lastDigit = count % 10;

    if (lastTwoDigits >= 11 && lastTwoDigits <= 14) {
        return many;
    }

    if (lastDigit === 1) {
        return one;
    }

    if (lastDigit >= 2 && lastDigit <= 4) {
        return few;
    }

    return many;
}

/**
 * Дата в верхней панели: «ср, 30 декабря 2026».
 */
export function formatLongDate(date) {
    return longDateFormat.format(date).replace(' г.', '');
}

/**
 * Чем товар отличается от похожих: «128 ГБ, б/у».
 */
export function describeProduct(product) {
    const details = [product.memory];

    if (product.condition === 'used') {
        details.push('б/у');
    }

    return details.filter(Boolean).join(', ');
}

/**
 * Краткий список товаров для таблиц: «Чехол × 2, Кабель и ещё 3».
 */
export function describeItems(items) {
    const visibleItems = items.slice(0, 2).map((item) => {
        return item.quantity > 1 ? `${item.product_name} × ${item.quantity}` : item.product_name;
    });

    const text = visibleItems.join(', ');
    const hiddenCount = items.length - visibleItems.length;

    return hiddenCount > 0 ? `${text} и ещё ${hiddenCount}` : text;
}
