import { shallowReactive } from 'vue';

/**
 * Установка системы как приложения. Браузер сам сообщает, когда это возможно:
 * если система уже установлена или открыта без HTTPS, кнопки не будет.
 */
export const installStore = shallowReactive({
    prompt: null,

    async install() {
        const { prompt } = installStore;

        // Предложение одноразовое, второй раз браузер его не примет.
        installStore.prompt = null;

        await prompt.prompt();
    },
});

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installStore.prompt = event;
});

window.addEventListener('appinstalled', () => {
    installStore.prompt = null;
});
