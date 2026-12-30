/**
 * Раскладки экранной клавиатуры. Каждая строка — ряд клавиш.
 */
export const LETTER_LAYOUTS = {
    ru: {
        label: 'РУ',
        rows: [
            '1234567890',
            'йцукенгшщзхъ',
            'фывапролджэё',
            'ячсмитьбю',
        ],
    },
    kk: {
        label: 'ҚЗ',
        rows: [
            'әіңғүұқөһ',
            'йцукенгшщзхъ',
            'фывапролджэё',
            'ячсмитьбю',
        ],
    },
    en: {
        label: 'EN',
        rows: [
            '1234567890',
            'qwertyuiop',
            'asdfghjkl',
            'zxcvbnm',
        ],
    },
};

export const SYMBOL_ROWS = [
    '1234567890',
    '@#№₸%&*()_',
    '+=/\\:;!?"\'',
    '«»<>$^~|',
];

export const DIGIT_ROWS = [
    '123',
    '456',
    '789',
];

const LANGUAGES = Object.keys(LETTER_LAYOUTS);

export function getNextLanguage(language) {
    const index = LANGUAGES.indexOf(language);

    return LANGUAGES[(index + 1) % LANGUAGES.length];
}
