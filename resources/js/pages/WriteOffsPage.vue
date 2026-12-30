<template>
    <div class="page">
        <header class="page-header">
            <h1>Списание</h1>
            <div class="page-header-actions">
                <RouterLink to="/write-offs/new" class="button">
                    <Plus :size="20" />
                    {{ draft.items.length > 0 ? 'Продолжить списание' : 'Новое списание' }}
                </RouterLink>
            </div>
        </header>

        <section class="card">
            <div class="card-toolbar">
                <DateFilter @change="load" />
            </div>

            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Списание</th>
                        <th>Дата</th>
                        <th>Товары</th>
                        <th>Причина</th>
                        <th class="is-number">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="writeOff in list.items"
                        :key="writeOff.id"
                        class="is-clickable"
                        tabindex="0"
                        @click="$router.push(`/write-offs/${writeOff.id}`)"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title">
                            №{{ writeOff.id }}
                        </td>
                        <td class="is-secondary is-nowrap">{{ formatDateTime(writeOff.created_at) }}</td>
                        <td>{{ describeWriteOff(writeOff) }}</td>
                        <td class="is-secondary is-hidden-on-phone">{{ describeReason(writeOff) }}</td>
                        <td class="is-number is-main">{{ formatMoney(writeOff.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" empty-text="Списаний нет" />
        </section>
    </div>
</template>

<script>
import { Plus } from '@lucide/vue';
import { writeOffsApi } from '@/api';
import DateFilter from '@/components/base/DateFilter.vue';
import ListState from '@/components/base/ListState.vue';
import { writeOffDraftStore } from '@/stores/writeOffDraft';
import { createList } from '@/utils/createList';
import { describeItems, formatDateTime, formatMoney } from '@/utils/format';
import { WRITE_OFF_REASONS } from '@/utils/labels';

export default {
    name: 'WriteOffsPage',

    components: {
        DateFilter,
        ListState,
        Plus,
    },

    data() {
        return {
            list: createList(writeOffsApi.list),
            draft: writeOffDraftStore,
        };
    },

    mounted() {
        this.load();
    },

    methods: {
        formatDateTime,
        formatMoney,

        load(range) {
            this.list.load(range);
        },

        describeReason(writeOff) {
            return [WRITE_OFF_REASONS[writeOff.reason], writeOff.comment].filter(Boolean).join(': ');
        },

        /**
         * Убранные позиции в кратком списке не показываем.
         */
        describeWriteOff(writeOff) {
            const items = writeOff.items.filter((item) => !item.is_removed);

            return items.length > 0 ? describeItems(items) : 'Все товары убраны';
        },
    },
};
</script>
