import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

// Jede Seite liegt als Vue-Datei in resources/js/pages.
createInertiaApp({
    resolve: (name) => import.meta.glob('./pages/**/*.vue', { eager: true })[`./pages/${name}.vue`],
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
});
