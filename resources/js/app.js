import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import i18n from './i18n';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Limpieza global de scroll en cada navegación
router.on('navigate', () => {
    document.body.style.overflow = '';
});

// Preload public pages on hover for faster navigation
document.addEventListener('DOMContentLoaded', () => {
    const preloadRoutes = ['/servicios', '/portafolio', '/contacto'];
    const preloadOnHover = (e) => {
        const link = e.target.closest('a[href]');
        if (link) {
            const href = link.getAttribute('href');
            if (preloadRoutes.includes(href) && !link.dataset.preloaded) {
                router.get(href, {}, { preserveState: true, preserveScroll: true, only: [] });
                link.dataset.preloaded = 'true';
            }
        }
    };
    document.addEventListener('mouseover', preloadOnHover, { passive: true });
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(i18n)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
