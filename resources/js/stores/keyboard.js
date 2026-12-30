import { nextTick, shallowReactive } from 'vue';
import { isMobileDevice } from '@/utils/device';

const STORAGE_KEY = 'isScreenKeyboardEnabled';

const TEXT_INPUT_TYPES = ['text', 'password', 'tel', 'search', 'email', 'url'];

/**
 * У телефонов и планшетов есть своя клавиатура, поэтому там эта
 * по умолчанию выключена. На моноблоке и компьютере — включена.
 */
function readSavedState() {
    try {
        const savedValue = localStorage.getItem(STORAGE_KEY);

        return savedValue === null ? !isMobileDevice() : savedValue === 'true';
    } catch {
        return !isMobileDevice();
    }
}

export function isTextInput(element) {
    return element instanceof HTMLInputElement
        && TEXT_INPUT_TYPES.includes(element.type)
        && !element.disabled
        && !element.readOnly;
}

function getLabel(input) {
    return input.labels?.[0]?.textContent.trim() || input.getAttribute('aria-label') || '';
}

/**
 * Поля той же формы, которые стоят после текущего.
 */
function findNextInput(input) {
    const inputs = Array.from(input.form?.elements ?? []).filter(isTextInput);

    return inputs[inputs.indexOf(input) + 1] ?? null;
}

/**
 * Экранная клавиатура. Печатает в то поле, на которое нажали.
 *
 * Вид клавиатуры поле выбирает атрибутом data-keyboard:
 * number — только цифры, phone — цифры и переход к буквам,
 * latin — сразу английские буквы, без атрибута — обычные буквы.
 */
export const keyboardStore = shallowReactive({
    isEnabled: readSavedState(),
    input: null,
    container: null,
    kind: 'text',
    label: '',
    action: 'done',

    get isOpen() {
        return keyboardStore.input !== null;
    },

    toggle() {
        keyboardStore.isEnabled = !keyboardStore.isEnabled;
        keyboardStore.close();

        try {
            localStorage.setItem(STORAGE_KEY, keyboardStore.isEnabled);
        } catch {
            // Память браузера закрыта: выбор действует до перезагрузки.
        }
    },

    open(input) {
        if (input === keyboardStore.input) {
            return;
        }

        keyboardStore.commit();

        const isSearch = input.dataset.keyboardAction === 'search';
        const hasNextInput = !isSearch && findNextInput(input) !== null;

        keyboardStore.input = input;
        keyboardStore.kind = input.dataset.keyboard ?? 'text';
        keyboardStore.label = getLabel(input);
        keyboardStore.action = isSearch ? 'search' : hasNextInput ? 'next' : 'done';

        // Открытое окно закрывает собой всю страницу, поэтому клавиатура встаёт внутрь него.
        keyboardStore.container = input.closest('dialog') ?? document.body;
    },

    close() {
        keyboardStore.commit();
        keyboardStore.input = null;
    },

    /**
     * Сообщает полю, что ввод закончен, как это делает браузер
     * после обычной клавиатуры.
     */
    commit() {
        keyboardStore.input?.dispatchEvent(new Event('change', { bubbles: true }));
    },

    insert(text) {
        const { input } = keyboardStore;

        keyboardStore.focus();
        keyboardStore.replace(text, input.selectionStart, input.selectionEnd);
    },

    erase() {
        const { input } = keyboardStore;

        keyboardStore.focus();

        const { selectionStart, selectionEnd } = input;
        const hasSelection = selectionStart !== selectionEnd;
        const start = hasSelection ? selectionStart : Math.max(selectionStart - 1, 0);

        keyboardStore.replace('', start, selectionEnd);
    },

    replace(text, start, end) {
        const { input } = keyboardStore;

        input.setRangeText(text, start, end, 'end');
        input.dispatchEvent(new Event('input', { bubbles: true }));
    },

    focus() {
        const { input } = keyboardStore;

        if (document.activeElement !== input) {
            input.focus();
        }
    },

    /**
     * Главная клавиша: найти, перейти к следующему полю или закончить.
     */
    async runAction() {
        const { input, action } = keyboardStore;

        if (action === 'next') {
            const nextInput = findNextInput(input);

            nextInput.focus();
            keyboardStore.open(nextInput);

            await nextTick();
            nextInput.select();

            return;
        }

        if (action === 'search') {
            input.dispatchEvent(new KeyboardEvent('keydown', {
                key: 'Enter',
                bubbles: true,
                cancelable: true,
            }));
        }

        keyboardStore.close();
    },
});
