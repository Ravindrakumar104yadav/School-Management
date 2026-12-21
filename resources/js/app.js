import './bootstrap';
import $ from 'jquery';
import { initializeDataGrids } from './components/data-grid/index';

import { createApp } from 'vue/dist/vue.esm-bundler.js';

window.$ = window.jQuery = $;

window.app = createApp({
    data() {
        return {};
    },
});

window.addEventListener('load', function () {
    app.mount('#app');

    initializeDataGrids();

    import('./components/select2').then(({ initializeSelect2 }) => initializeSelect2());
});
