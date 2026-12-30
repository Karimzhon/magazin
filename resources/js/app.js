import '@fontsource-variable/golos-text';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { registerServiceWorker } from './utils/registerServiceWorker';

createApp(App)
    .use(router)
    .mount('#app');

registerServiceWorker();
