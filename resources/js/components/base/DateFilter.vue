<template>
    <div class="date-filter">
        <SegmentedControl v-model="mode" label="Период" :options="modes" />

        <div v-if="mode === 'day' || mode === 'month'" class="date-stepper">
            <button type="button" class="icon-button" aria-label="Раньше" @click="step(-1)">
                <ChevronLeft :size="22" />
            </button>
            <input
                v-if="mode === 'day'"
                v-model="day"
                class="input"
                type="date"
                aria-label="День"
                :max="today"
            >
            <span v-else class="date-month">{{ monthTitle }}</span>
            <button
                type="button"
                class="icon-button"
                aria-label="Позже"
                :disabled="isLastStep"
                @click="step(1)"
            >
                <ChevronRight :size="22" />
            </button>
        </div>

        <div v-if="mode === 'period'" class="date-period">
            <input v-model="from" class="input" type="date" aria-label="С какого дня">
            <span>—</span>
            <input v-model="to" class="input" type="date" aria-label="По какой день">
        </div>
    </div>
</template>

<script>
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { toIsoDate } from '@/utils/format';
import SegmentedControl from './SegmentedControl.vue';

const monthFormat = new Intl.DateTimeFormat('ru-RU', { month: 'long', year: 'numeric' });

/**
 * Фильтр по датам. Сообщает выбранный период событием change: { from, to }.
 */
export default {
    name: 'DateFilter',

    components: {
        ChevronLeft,
        ChevronRight,
        SegmentedControl,
    },

    emits: ['change'],

    data() {
        const now = new Date();
        const today = toIsoDate(now);

        return {
            mode: 'all',
            modes: [
                { value: 'all', label: 'Всё время' },
                { value: 'day', label: 'День' },
                { value: 'month', label: 'Месяц' },
                { value: 'period', label: 'Период' },
            ],
            today,
            day: today,
            month: new Date(now.getFullYear(), now.getMonth(), 1),
            from: today,
            to: today,
        };
    },

    computed: {
        monthTitle() {
            const title = monthFormat.format(this.month).replace(' г.', '');

            return title.charAt(0).toUpperCase() + title.slice(1);
        },

        monthEnd() {
            return new Date(this.month.getFullYear(), this.month.getMonth() + 1, 0);
        },

        isLastStep() {
            if (this.mode === 'day') {
                return this.day >= this.today;
            }

            return toIsoDate(this.monthEnd) >= this.today;
        },

        range() {
            if (this.mode === 'day') {
                return { from: this.day, to: this.day };
            }

            if (this.mode === 'month') {
                return { from: toIsoDate(this.month), to: toIsoDate(this.monthEnd) };
            }

            if (this.mode === 'period') {
                return { from: this.from, to: this.to };
            }

            return { from: '', to: '' };
        },
    },

    watch: {
        range(range) {
            this.$emit('change', range);
        },
    },

    methods: {
        step(direction) {
            if (this.mode === 'month') {
                this.month = new Date(this.month.getFullYear(), this.month.getMonth() + direction, 1);

                return;
            }

            const date = new Date(`${this.day || this.today}T12:00:00`);

            date.setDate(date.getDate() + direction);
            this.day = toIsoDate(date);
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.date-filter {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;

    @include phone {
        width: 100%;

        > * {
            width: 100%;
        }
    }
}

.date-stepper,
.date-period {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}

.date-month {
    min-width: 150px;
    font-weight: 600;
    text-align: center;
}

.input {
    min-width: 0;
}

.icon-button:disabled {
    opacity: 0.35;
}
</style>
