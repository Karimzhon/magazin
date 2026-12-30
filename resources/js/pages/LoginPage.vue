<template>
    <div class="login">
        <form class="login-form form" @submit.prevent="submit">
            <h1>Вход в магазин</h1>
            <FormField v-slot="{ id }" label="Логин">
                <input
                    :id="id"
                    v-model="login"
                    class="input"
                    type="text"
                    name="username"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    data-keyboard="latin"
                    required
                    autofocus
                >
            </FormField>
            <FormField v-slot="{ id }" label="Пароль">
                <PasswordInput
                    :id="id"
                    v-model="password"
                    name="password"
                    autocomplete="current-password"
                    required
                />
            </FormField>

            <p v-if="errorText" class="form-error" role="alert">{{ errorText }}</p>

            <button type="submit" class="button button-wide" :disabled="isSaving">
                {{ isSaving ? 'Входим…' : 'Войти' }}
            </button>
        </form>
    </div>
</template>

<script>
import FormField from '@/components/base/FormField.vue';
import PasswordInput from '@/components/base/PasswordInput.vue';
import { sessionStore } from '@/stores/session';

export default {
    name: 'LoginPage',

    components: {
        FormField,
        PasswordInput,
    },

    data() {
        return {
            login: '',
            password: '',
            isSaving: false,
            errorText: '',
        };
    },

    methods: {
        async submit() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;
            this.errorText = '';

            try {
                await sessionStore.login(this.login, this.password);
                this.$router.replace('/sale');
            } catch (error) {
                this.errorText = error.message;
            } finally {
                this.isSaving = false;
            }
        },
    },
};
</script>

<style lang="scss" scoped>
@use '@scss/breakpoints' as *;

.login {
    display: grid;
    align-items: center;
    justify-items: center;
    min-height: calc(100dvh - var(--keyboard-height));
    padding: 16px;
    background: var(--color-page);

    @include phone {
        align-items: start;
        padding-top: 12vh;
    }
}

.login-form {
    width: 100%;
    max-width: 400px;
    padding: 32px;
    border: 1px solid var(--color-line);
    border-radius: var(--radius-large);
    background: var(--color-surface);

    @include phone {
        padding: 24px 20px;
    }
}
</style>
