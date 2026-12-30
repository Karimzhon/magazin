<template>
    <Teleport v-if="keyboard.isOpen" :to="keyboard.container">
        <section
            ref="panel"
            class="keyboard"
            aria-label="Экранная клавиатура"
            @pointerdown.prevent
            @mousedown.prevent
            @contextmenu.prevent
        >
            <header class="keyboard-header">
                <p class="keyboard-label">{{ keyboard.label }}</p>
                <button
                    type="button"
                    class="keyboard-close"
                    aria-label="Закрыть клавиатуру"
                    tabindex="-1"
                    @click="keyboard.close()"
                >
                    <X :size="24" />
                </button>
            </header>

            <div v-if="isDigitPad" class="digit-pad">
                <div class="digit-keys">
                    <template v-for="row in digitRows" :key="row">
                        <KeyboardKey
                            v-for="digit in row"
                            :key="digit"
                            :label="digit"
                            @press="keyboard.insert(digit)"
                        />
                    </template>
                    <KeyboardKey v-if="keyboard.kind === 'phone'" label="+" @press="keyboard.insert('+')" />
                    <KeyboardKey v-else label="000" @press="keyboard.insert('000')" />
                    <KeyboardKey label="0" @press="keyboard.insert('0')" />
                    <KeyboardKey
                        v-if="keyboard.kind === 'phone'"
                        is-soft
                        label="АБВ"
                        @press="isLettersRequested = true"
                    />
                    <KeyboardKey v-else label="00" @press="keyboard.insert('00')" />
                </div>
                <div class="digit-actions">
                    <KeyboardKey is-soft is-repeated name="Стереть" @press="keyboard.erase()">
                        <Delete :size="26" />
                    </KeyboardKey>
                    <KeyboardKey is-main :label="actionLabel" @press="keyboard.runAction()" />
                </div>
            </div>

            <div v-else class="letters">
                <div v-for="(row, index) in letterRows" :key="index" class="letters-row">
                    <KeyboardKey
                        v-if="index === letterRows.length - 1 && !isSymbols"
                        class="is-wide"
                        is-soft
                        :is-active="shift !== 'off'"
                        name="Заглавные буквы"
                        @press="switchShift"
                    >
                        <ArrowBigUpDash v-if="shift === 'locked'" :size="26" />
                        <ArrowBigUp v-else :size="26" />
                    </KeyboardKey>
                    <KeyboardKey
                        v-for="letter in row"
                        :key="letter"
                        :label="letter"
                        @press="pressLetter(letter)"
                    />
                    <KeyboardKey
                        v-if="index === letterRows.length - 1"
                        class="is-wide"
                        is-soft
                        is-repeated
                        name="Стереть"
                        @press="keyboard.erase()"
                    >
                        <Delete :size="26" />
                    </KeyboardKey>
                </div>
                <div class="letters-row">
                    <KeyboardKey
                        class="is-wide"
                        is-soft
                        :label="isSymbols ? 'АБВ' : '#+='"
                        @press="isSymbols = !isSymbols"
                    />
                    <KeyboardKey
                        v-if="keyboard.kind === 'phone'"
                        class="is-wide"
                        is-soft
                        label="123"
                        @press="isLettersRequested = false"
                    />
                    <KeyboardKey class="is-wide" is-soft name="Язык" @press="switchLanguage">
                        <Globe :size="20" />
                        {{ languageLabel }}
                    </KeyboardKey>
                    <KeyboardKey label="-" @press="keyboard.insert('-')" />
                    <KeyboardKey class="is-space" name="Пробел" @press="keyboard.insert(' ')" />
                    <KeyboardKey label="," @press="keyboard.insert(',')" />
                    <KeyboardKey label="." @press="keyboard.insert('.')" />
                    <KeyboardKey class="is-action" is-main :label="actionLabel" @press="keyboard.runAction()" />
                </div>
            </div>
        </section>
    </Teleport>
</template>

<script>
import {
    ArrowBigUp,
    ArrowBigUpDash,
    Delete,
    Globe,
    X,
} from '@lucide/vue';
import { isTextInput, keyboardStore } from '@/stores/keyboard';
import {
    DIGIT_ROWS,
    getNextLanguage,
    LETTER_LAYOUTS,
    SYMBOL_ROWS,
} from '@/utils/keyboardLayouts';
import KeyboardKey from './KeyboardKey.vue';

const ACTION_LABELS = {
    search: 'Найти',
    next: 'Далее',
    done: 'Готово',
};

export default {
    name: 'OnScreenKeyboard',

    components: {
        ArrowBigUp,
        ArrowBigUpDash,
        Delete,
        Globe,
        KeyboardKey,
        X,
    },

    data() {
        return {
            keyboard: keyboardStore,
            digitRows: DIGIT_ROWS,
            language: 'ru',

            // off, once — одна заглавная буква, locked — все заглавные.
            shift: 'off',
            isSymbols: false,

            // В поле «телефон или имя» с цифр можно перейти к буквам.
            isLettersRequested: false,
        };
    },

    computed: {
        isDigitPad() {
            return this.keyboard.kind === 'number'
                || (this.keyboard.kind === 'phone' && !this.isLettersRequested);
        },

        letterRows() {
            const rows = this.isSymbols ? SYMBOL_ROWS : LETTER_LAYOUTS[this.language].rows;

            return rows.map((row) => Array.from(this.shift === 'off' ? row : row.toUpperCase()));
        },

        languageLabel() {
            return LETTER_LAYOUTS[this.language].label;
        },

        actionLabel() {
            return ACTION_LABELS[this.keyboard.action];
        },
    },

    watch: {
        'keyboard.input': {
            flush: 'post',
            handler(input) {
                if (input) {
                    this.prepare(input);
                } else {
                    this.setPageOffset(0);
                }
            },
        },

        isDigitPad: {
            flush: 'post',
            handler() {
                this.updatePageOffset();
            },
        },
    },

    mounted() {
        document.addEventListener('pointerdown', this.hideSystemKeyboard, true);
        document.addEventListener('click', this.onDocumentClick, true);
        window.addEventListener('resize', this.updatePageOffset);
    },

    beforeUnmount() {
        document.removeEventListener('pointerdown', this.hideSystemKeyboard, true);
        document.removeEventListener('click', this.onDocumentClick, true);
        window.removeEventListener('resize', this.updatePageOffset);
    },

    methods: {
        /**
         * Windows не должна открыть свою клавиатуру поверх нашей.
         */
        hideSystemKeyboard(event) {
            if (this.keyboard.isEnabled && isTextInput(event.target)) {
                event.target.inputMode = 'none';
            }
        },

        /**
         * Нажали на поле — открываем, мимо поля и клавиатуры — закрываем.
         *
         * Важно, что это click, а не pointerdown: иначе страница сдвинулась бы
         * под пальцем, и нажатие не попало бы по кнопке.
         */
        onDocumentClick(event) {
            if (!this.keyboard.isEnabled) {
                return;
            }

            const { target } = event;

            if (isTextInput(target)) {
                const isAnotherInput = target !== this.keyboard.input;

                this.keyboard.open(target);

                // Новое число обычно вводят вместо старого.
                if (isAnotherInput && target.dataset.keyboard === 'number') {
                    target.select();
                }

                return;
            }

            if (target instanceof HTMLInputElement && target.type === 'date') {
                this.openCalendar(target);
            }

            const isInsideKeyboard = this.$refs.panel?.contains(target);
            const isHelper = target.closest?.('[data-keyboard-keep]');

            if (!isInsideKeyboard && !isHelper) {
                this.keyboard.close();
            }
        },

        openCalendar(input) {
            try {
                input.showPicker();
            } catch {
                // Старый браузер: календарь откроется по значку в поле.
            }
        },

        prepare(input) {
            this.shift = 'off';
            this.isSymbols = false;
            this.isLettersRequested = false;

            if (this.keyboard.kind === 'latin') {
                this.language = 'en';
            } else if (this.language === 'en') {
                this.language = 'ru';
            }

            this.updatePageOffset();

            // Под полем поиска появятся результаты, поэтому оно встаёт к самому верху.
            const block = this.keyboard.action === 'search' ? 'start' : 'center';

            requestAnimationFrame(() => input.scrollIntoView({ block }));
        },

        updatePageOffset() {
            if (this.keyboard.isOpen) {
                this.setPageOffset(this.$refs.panel.offsetHeight);
            }
        },

        /**
         * Страница и окна поднимаются на высоту клавиатуры, поле остаётся на виду.
         */
        setPageOffset(height) {
            const page = document.documentElement;

            page.classList.toggle('has-keyboard', height > 0);
            page.style.setProperty('--keyboard-height', `${height}px`);
        },

        pressLetter(letter) {
            this.keyboard.insert(letter);

            if (this.shift === 'once') {
                this.shift = 'off';
            }
        },

        switchShift() {
            const nextStates = {
                off: 'once',
                once: 'locked',
                locked: 'off',
            };

            this.shift = nextStates[this.shift];
        },

        switchLanguage() {
            this.isSymbols = false;
            this.language = getNextLanguage(this.language);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.keyboard {
    position: fixed;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 30;
    padding: 8px 16px calc(16px + env(safe-area-inset-bottom));
    border-radius: var(--radius-large) var(--radius-large) 0 0;
    background: #e6eaf1;
    box-shadow: 0 -10px 32px rgb(26 34 51 / 12%);
    user-select: none;
    touch-action: manipulation;

    @include phone {
        padding: 4px 6px calc(8px + env(safe-area-inset-bottom));
    }
}

.keyboard-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    max-width: 1080px;
    min-height: 48px;
    margin: 0 auto 4px;
}

.keyboard-label {
    overflow: hidden;
    color: var(--color-muted);
    font-weight: 500;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.keyboard-close {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 48px;
    height: 48px;
    margin-left: auto;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: none;
    color: var(--color-ink);

    &:hover,
    &:active {
        background: #d5dbe6;
    }
}

.letters {
    display: grid;
    gap: 8px;
    max-width: 1080px;
    margin: 0 auto;

    @include phone {
        gap: 6px;
    }
}

.letters-row {
    display: flex;
    justify-content: center;
    gap: 8px;

    @include phone {
        gap: 4px;
    }

    .is-wide {
        flex-grow: 1.5;
        max-width: 132px;
    }

    .is-space {
        flex-grow: 5;
        max-width: none;
    }

    .is-action {
        flex-grow: 2;
        max-width: 180px;
    }
}

.digit-pad {
    display: grid;
    grid-template-columns: 1fr 132px;
    gap: 8px;
    max-width: 520px;
    margin: 0 auto;

    @include phone {
        grid-template-columns: 1fr 96px;
    }
}

.digit-keys {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

.digit-actions {
    display: grid;
    grid-template-rows: 1fr 1fr;
    gap: 8px;
}
</style>
