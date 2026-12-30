<template>
    <div class="page">
        <header class="page-header">
            <h1>Пользователи</h1>
            <div class="page-header-actions">
                <button type="button" class="button" @click="openNew">
                    <Plus :size="20" />
                    Новый пользователь
                </button>
            </div>
        </header>

        <section class="card users">
            <table v-if="list.items.length > 0" class="data-table">
                <thead>
                    <tr>
                        <th>Логин</th>
                        <th>Роль</th>
                        <th>Доступ</th>
                        <th class="is-action"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in list.items"
                        :key="user.id"
                        class="is-clickable"
                        tabindex="0"
                        @click="openUser(user)"
                        @keydown.enter.prevent="$event.currentTarget.click()"
                    >
                        <td class="is-title">{{ user.login }}</td>
                        <td>{{ labels[user.role] }}</td>
                        <td class="is-main">
                            <span v-if="user.is_active" class="text-muted">Открыт</span>
                            <span v-else class="text-danger">Закрыт</span>
                        </td>
                        <td class="is-action">
                            <ChevronRight :size="20" aria-hidden="true" />
                        </td>
                    </tr>
                </tbody>
            </table>

            <ListState :list="list" empty-text="Пользователей нет" />
        </section>

        <UserForm
            v-if="isFormOpen"
            :user="selectedUser"
            @close="isFormOpen = false"
            @saved="onSaved"
        />
    </div>
</template>

<script>
import { ChevronRight, Plus } from '@lucide/vue';
import { usersApi } from '@/api';
import ListState from '@/components/base/ListState.vue';
import UserForm from '@/components/users/UserForm.vue';
import { createList } from '@/utils/createList';
import { ROLE_LABELS } from '@/utils/roles';

export default {
    name: 'UsersPage',

    components: {
        ChevronRight,
        ListState,
        Plus,
        UserForm,
    },

    data() {
        return {
            list: createList(usersApi.list),
            labels: ROLE_LABELS,
            selectedUser: null,
            isFormOpen: false,
        };
    },

    mounted() {
        this.list.load();
    },

    methods: {
        openNew() {
            this.selectedUser = null;
            this.isFormOpen = true;
        },

        openUser(user) {
            this.selectedUser = user;
            this.isFormOpen = true;
        },

        onSaved() {
            this.isFormOpen = false;
            this.list.load();
        },
    },
};
</script>

<style lang="scss" scoped>
.users {
    overflow: hidden;

    // У списка нет фильтров, поэтому первая линия таблицы лишняя.
    :deep(th),
    :deep(tr:first-child) {
        border-top: 0;
    }
}
</style>
