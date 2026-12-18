import './bootstrap';

import { createApp } from 'vue/dist/vue.esm-bundler.js';

window.app = createApp({
    data() {
        return {};
    },
});

window.addEventListener('load', function () {
    app.mount('#app');
});
