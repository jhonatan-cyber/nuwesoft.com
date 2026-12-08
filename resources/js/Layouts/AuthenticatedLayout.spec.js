import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import AuthenticatedLayout from './AuthenticatedLayout.vue';
import es from '../i18n/es.json';
import en from '../i18n/en.json';

// Los switchers y el logo no son el foco del test: se aislan con stubs.
vi.mock('@/Components/DashboardThemeSwitcher.vue', () => ({
    default: { name: 'ThemeSwitcherStub', template: '<div class="theme-switcher-stub" />' },
}));
vi.mock('@/Components/DashboardLanguageSwitcher.vue', () => ({
    default: { name: 'LanguageSwitcherStub', template: '<div class="language-switcher-stub" />' },
}));
vi.mock('@/Components/ApplicationLogo.vue', () => ({
    default: { name: 'ApplicationLogoStub', template: '<span class="logo-stub">NUWESOFT</span>' },
}));
vi.mock('@/Components/QueueStatusBadge.vue', () => ({
    default: { name: 'QueueStatusBadgeStub', template: '<div class="queue-status-stub" />' },
}));

// Inertia: sin visitas reales, Link como ancla y router.on para el cierre del drawer.
vi.mock('@inertiajs/vue3', () => ({
    Link: { name: 'LinkStub', props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { get: vi.fn(), post: vi.fn(), patch: vi.fn(), delete: vi.fn(), on: vi.fn() },
}));

function mountLayout(locale = 'es') {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    // ZiggyVue registra `route` como global property en la app; el test la replica.
    const route = vi.fn((name) => {
        if (name) return `/${name}`;
        return { current: (n) => (n === undefined ? 'dashboard' : n === 'dashboard') };
    });
    const wrapper = mount(AuthenticatedLayout, {
        global: {
            plugins: [i18n],
            config: {
                globalProperties: { route },
            },
            mocks: {
                // Props globales que el layout consume de Inertia
                $page: {
                    props: {
                        auth: { user: { name: 'Preview User', email: 'preview@nuwesoft.test' } },
                        unreadContactMessages: 2,
                    },
                },
            },
        },
        attachTo: document.body,
    });
    return { wrapper, i18n, route };
}

function popperWrappers() {
    return [...document.body.querySelectorAll('[data-radix-popper-content-wrapper]')];
}

describe('AuthenticatedLayout', () => {
    beforeEach(() => {
        localStorage.clear();
        document.body.innerHTML = '';
    });

    it('gives the hamburger an aria-label and toggles aria-expanded when the drawer opens', async () => {
        const { wrapper } = mountLayout('es');

        const hamburger = wrapper.find('button[aria-label="Abrir menú de navegación"]');
        expect(hamburger.exists()).toBe(true);
        expect(hamburger.attributes('aria-expanded')).toBe('false');

        await hamburger.trigger('click');
        await wrapper.vm.$nextTick();

        expect(hamburger.attributes('aria-expanded')).toBe('true');
        // El drawer móvil se monta con su botón de cierre
        expect(wrapper.find('button[aria-label="Cerrar menú de navegación"]').exists()).toBe(true);
        wrapper.unmount();
    });

    it('closes the drawer from its close button and restores aria-expanded', async () => {
        const { wrapper } = mountLayout('es');
        const hamburger = wrapper.find('button[aria-label="Abrir menú de navegación"]');

        await hamburger.trigger('click');
        await wrapper.vm.$nextTick();
        expect(hamburger.attributes('aria-expanded')).toBe('true');

        await wrapper.find('button[aria-label="Cerrar menú de navegación"]').trigger('click');
        await wrapper.vm.$nextTick();

        expect(hamburger.attributes('aria-expanded')).toBe('false');
        expect(wrapper.find('button[aria-label="Cerrar menú de navegación"]').exists()).toBe(false);
        wrapper.unmount();
    });

    it('labels the profile dropdown trigger and opens its menu', async () => {
        const { wrapper } = mountLayout('es');

        const profile = wrapper.find('button[aria-label="Menú de perfil"]');
        expect(profile.exists()).toBe(true);
        expect(profile.attributes('aria-haspopup')).toBe('menu');

        await profile.trigger('click');
        await wrapper.vm.$nextTick();

        const menu = document.body.querySelector('[role="menu"]');
        expect(menu).not.toBeNull();
        expect(menu.getAttribute('data-state')).toBe('open');
        expect(menu.textContent).toContain('Preview User');
        expect(menu.textContent).toContain('CERRAR SESION');
        wrapper.unmount();
    });

    it('opens the hamburger tooltip with the translated label', async () => {
        const { wrapper } = mountLayout('es');
        const hamburger = wrapper.find('button[aria-label="Abrir menú de navegación"]');

        await hamburger.trigger('pointermove', { pointerType: 'mouse' });

        await vi.waitFor(() => {
            const tip = popperWrappers().find((w) => w.textContent.includes('Abrir menú de navegación'));
            expect(tip).toBeDefined();
        });
        wrapper.unmount();
    });
});
