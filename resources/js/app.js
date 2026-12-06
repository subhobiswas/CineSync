import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import '../css/app.css';
import 'vue-sonner/style.css';

import { ZiggyVue } from 'ziggy-js';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import echo from './echo';

window.Echo = echo;

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', {
            eager: true
        });

        return pages[`./Pages/${name}.vue`];
    },

    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(App, props),
        })
            .use(plugin)
            .use(ZiggyVue, props.initialPage.props.ziggy)
            .mount(el);
    },
});
