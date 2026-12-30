<template>
    <div v-if="modelValue" class="picked">
        <div class="picked-info">
            <p class="picked-name">{{ modelValue.name }}</p>
            <p class="text-muted">{{ formatPhone(modelValue.phone) }}</p>
            <p v-if="modelValue.remaining_debt > 0" class="text-danger">
                Уже должен {{ formatMoney(modelValue.remaining_debt) }}
            </p>
        </div>
        <button type="button" class="text-button" @click="$emit('update:modelValue', null)">
            Изменить
        </button>
    </div>

    <div v-else class="picker">
        <FormField v-slot="{ id }" label="Телефон или имя клиента">
            <input
                :id="id"
                v-model="query"
                class="input"
                type="text"
                autocomplete="off"
                placeholder="8 701 123 45 67"
                data-keyboard="phone"
                data-keyboard-action="search"
                @input="onInput"
                @keydown.enter.prevent="pickFirst"
            >
        </FormField>

        <ul v-if="customers.length > 0" class="matches">
            <li v-for="customer in customers" :key="customer.id">
                <button type="button" class="match" @click="pick(customer)">
                    <span class="picked-name">{{ customer.name }}</span>
                    <span class="text-muted">{{ formatPhone(customer.phone) }}</span>
                </button>
            </li>
        </ul>

        <div v-else-if="isNewPhone" class="new-customer">
            <FormField
                v-slot="{ id }"
                label="Клиента с таким номером нет. Как его зовут?"
                :error="errorText"
            >
                <input
                    :id="id"
                    v-model="name"
                    class="input"
                    autocomplete="off"
                    placeholder="Имя"
                    @keydown.enter.prevent="create"
                >
            </FormField>
            <button
                type="button"
                class="button button-secondary"
                :disabled="isSaving || name.trim() === ''"
                @click="create"
            >
                Сохранить клиента
            </button>
        </div>

        <p v-else-if="errorText" class="text-danger">{{ errorText }}</p>
        <p v-else-if="isSearched" class="text-muted">
            Не найден. Чтобы добавить клиента, введите номер полностью.
        </p>
    </div>
</template>

<script>
import { customersApi } from '@/api';
import FormField from '@/components/base/FormField.vue';
import { formatMoney, formatPhone } from '@/utils/format';

const TYPING_DELAY = 200;
const PHONE_LENGTH = 11;

/**
 * Ищет клиента по номеру или имени.
 * Если номера нет в базе, сразу предлагает ввести имя и сохраняет клиента.
 */
export default {
    name: 'CustomerPicker',

    components: {
        FormField,
    },

    props: {
        modelValue: {
            type: Object,
            default: null,
        },

        // Сразу поставить курсор в поле.
        isFocused: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            query: '',
            name: '',
            customers: [],
            isSearched: false,
            isSaving: false,
            errorText: '',
        };
    },

    computed: {
        isFullPhone() {
            const hasOnlyPhoneSymbols = /^[\d\s()+-]+$/.test(this.query);
            const digits = this.query.replace(/\D/g, '');

            return hasOnlyPhoneSymbols && digits.length >= PHONE_LENGTH;
        },

        isNewPhone() {
            return this.isSearched && this.isFullPhone;
        },
    },

    mounted() {
        if (this.isFocused) {
            this.$el.querySelector('input')?.focus();
        }
    },

    created() {
        this.timer = null;
        this.lastRequestId = 0;
    },

    beforeUnmount() {
        clearTimeout(this.timer);
    },

    methods: {
        formatMoney,
        formatPhone,

        onInput() {
            this.isSearched = false;
            this.customers = [];
            this.errorText = '';

            // Ответ на прошлый запрос больше не нужен.
            this.lastRequestId += 1;

            clearTimeout(this.timer);

            if (this.query.trim().length >= 2) {
                this.timer = setTimeout(this.search, TYPING_DELAY);
            }
        },

        async search() {
            const requestId = this.lastRequestId;

            try {
                const { data } = await customersApi.list({ search: this.query });

                if (requestId === this.lastRequestId) {
                    this.customers = data.slice(0, 5);
                    this.isSearched = true;
                }
            } catch (error) {
                this.errorText = error.message;
            }
        },

        pickFirst() {
            if (this.customers.length > 0) {
                this.pick(this.customers[0]);
            }
        },

        pick(customer) {
            this.$emit('update:modelValue', customer);
            this.reset();
        },

        async create() {
            if (this.isSaving || this.name.trim() === '') {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                const { data } = await customersApi.create({
                    name: this.name,
                    phone: this.query,
                });

                this.pick(data);
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },

        reset() {
            this.query = '';
            this.name = '';
            this.customers = [];
            this.isSearched = false;
        },
    },
};
</script>

<style lang="scss" scoped>
.picked {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border: 1px solid var(--color-line);
    border-radius: var(--radius);
    background: var(--color-surface);
}

.picked-name {
    font-weight: 600;
}

.picker,
.new-customer {
    display: grid;
    gap: 12px;
}

.matches {
    margin: 0;
    padding: 0;
    overflow: hidden;
    border: 1px solid var(--color-line);
    border-radius: var(--radius);
    background: var(--color-surface);
    list-style: none;

    li + li {
        border-top: 1px solid var(--color-line);
    }
}

.match {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 2px 12px;
    width: 100%;
    padding: 12px 14px;
    border: 0;
    background: none;
    text-align: left;

    &:hover {
        background: var(--color-primary-tint);
    }
}
</style>
