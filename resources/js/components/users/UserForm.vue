<template>
    <BaseModal :title="isNew ? 'Новый пользователь' : 'Пользователь'" size="small" @close="$emit('close')">
        <form class="form" autocomplete="off" @submit.prevent="save">
            <FormField v-slot="{ id }" label="Логин" :error="errors.login">
                <input
                    :id="id"
                    v-model="form.login"
                    class="input"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    data-keyboard="latin"
                    :autofocus="isNew"
                >
            </FormField>
            <FormField
                v-slot="{ id }"
                :label="isNew ? 'Пароль' : 'Новый пароль'"
                :hint="passwordHint"
                :error="errors.password"
            >
                <PasswordInput :id="id" v-model="form.password" autocomplete="new-password" />
            </FormField>

            <fieldset v-if="!isSuperAdmin" class="roles">
                <legend>Роль</legend>
                <label
                    v-for="role in roles"
                    :key="role.value"
                    class="role"
                    :class="{ 'is-active': form.role === role.value }"
                >
                    <input v-model="form.role" type="radio" name="role" :value="role.value">
                    <span>
                        <span class="role-label">{{ role.label }}</span>
                        <span class="role-description">{{ role.description }}</span>
                    </span>
                </label>
            </fieldset>

            <label v-if="!isNew && !isSuperAdmin" class="access">
                <input v-model="form.is_active" type="checkbox">
                Может входить в систему
            </label>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving">
                {{ isNew ? 'Создать пользователя' : 'Сохранить' }}
            </button>
        </form>
    </BaseModal>
</template>

<script>
import { usersApi } from '@/api';
import BaseModal from '@/components/base/BaseModal.vue';
import FormField from '@/components/base/FormField.vue';
import PasswordInput from '@/components/base/PasswordInput.vue';
import { toastStore } from '@/stores/toast';
import { ASSIGNABLE_ROLES } from '@/utils/roles';

export default {
    name: 'UserForm',

    components: {
        BaseModal,
        FormField,
        PasswordInput,
    },

    props: {
        // Без пользователя форма создаёт нового.
        user: {
            type: Object,
            default: null,
        },
    },

    emits: ['close', 'saved'],

    data() {
        return {
            form: {
                login: this.user?.login ?? '',
                password: '',
                role: this.user?.role ?? 'seller',
                is_active: this.user?.is_active ?? true,
            },
            roles: ASSIGNABLE_ROLES,
            errors: {},
            errorText: '',
            isSaving: false,
        };
    },

    computed: {
        isNew() {
            return this.user === null;
        },

        isSuperAdmin() {
            return this.user?.role === 'superadmin';
        },

        passwordHint() {
            return this.isNew ? 'Не короче 8 символов' : 'Оставьте пустым, если менять не нужно';
        },
    },

    methods: {
        async save() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errors = {};
            this.errorText = '';

            try {
                if (this.isNew) {
                    await usersApi.create(this.form);
                } else {
                    await usersApi.update(this.user.id, this.form);
                }

                toastStore.success(this.isNew ? 'Пользователь создан' : 'Изменения сохранены');
                this.$emit('saved');
            } catch (error) {
                this.errors = error.fields;
                this.errorText = Object.keys(error.fields).length === 0 ? error.message : '';
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
.roles {
    display: grid;
    gap: 8px;
    margin: 0;
    padding: 0;
    border: 0;

    legend {
        margin-bottom: 6px;
        padding: 0;
        font-weight: 500;
    }
}

.role {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    border: 1px solid var(--color-control-line);
    border-radius: var(--radius);
    cursor: pointer;

    &.is-active {
        border-color: var(--color-primary);
        background: var(--color-primary-tint);
    }

    &:focus-within {
        outline: 3px solid var(--color-primary-tint);
    }
}

.role-label,
.role-description {
    display: block;
}

.role-label {
    font-weight: 550;
}

.role-description {
    color: var(--color-muted);
    font-size: 14px;
}

.access {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    cursor: pointer;
}

input[type='radio'],
input[type='checkbox'] {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    margin: 2px 0 0;
    accent-color: var(--color-primary);
}
</style>
