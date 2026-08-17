import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import ContactMessagesIndex from './Index.vue';
import es from '../../../i18n/es.json';
import en from '../../../i18n/en.json';

// El layout envuelve la página; un stub basta para aislar lo que se valida aquí.
vi.mock('@/Layouts/AuthenticatedLayout.vue', () => ({
    default: {
        name: 'AuthenticatedLayoutStub',
        template: '<div><slot name="header" /><slot /></div>',
    },
}));

// Inertia no debe disparar visitas reales ni renderizar Head/Link en el test.
vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'HeadStub', render: () => null },
    Link: { name: 'LinkStub', template: '<a><slot /></a>' },
    router: { get: vi.fn(), patch: vi.fn(), delete: vi.fn(), post: vi.fn() },
}));

const messages = {
    data: [
        { id: 1, name: 'Laura Gómez', email: 'laura@empresa.com', message: 'Hola, necesito un MVP.', created_at: '2026-08-17T05:08:00Z', read_at: null },
        { id: 2, name: 'Miguel Torres', email: 'miguel@startup.io', message: 'Presupuesto flexible.', created_at: '2026-08-17T05:08:00Z', read_at: '2026-08-17T06:00:00Z' },
    ],
    last_page: 1,
    current_page: 1,
    per_page: 10,
    total: 2,
};

const stats = { total: 2, unread: 1, read: 1 };

function mountPage(locale = 'es') {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    const wrapper = mount(ContactMessagesIndex, {
        props: { messages, filter: 'all', stats },
        global: { plugins: [i18n] },
        attachTo: document.body,
    });
    return { wrapper, i18n };
}

function popperWrappers() {
    return [...document.body.querySelectorAll('[data-radix-popper-content-wrapper]')];
}

describe('ContactMessages Index', () => {
    beforeEach(() => {
        localStorage.clear();
        document.body.innerHTML = '';
        // Ziggy: `route()` es un global en la app; en el test basta un stub.
        window.route = vi.fn(() => '/');
    });

    it('gives every action button a Spanish aria-label', () => {
        const { wrapper } = mountPage('es');

        const labels = wrapper.findAll('button[aria-label]').map((b) => b.attributes('aria-label'));

        // 1 mensaje sin leer (marcar leído) + 1 leído (marcar no leído) + eliminar/expandir en ambos
        expect(labels.filter((l) => l === 'Marcar como leído')).toHaveLength(1);
        expect(labels.filter((l) => l === 'Marcar como no leído')).toHaveLength(1);
        expect(labels.filter((l) => l === 'Eliminar mensaje')).toHaveLength(2);
        expect(labels.filter((l) => l === 'Expandir mensaje')).toHaveLength(2);

        // El chevron declara su estado de disclosure
        const chevron = wrapper.findAll('button[aria-label]').find((b) => b.attributes('aria-label') === 'Expandir mensaje');
        expect(chevron.attributes('aria-expanded')).toBe('false');
        wrapper.unmount();
    });

    it('translates aria-labels when the locale changes', async () => {
        const { wrapper, i18n } = mountPage('es');

        i18n.global.locale.value = 'en';
        await wrapper.vm.$nextTick();

        const labels = wrapper.findAll('button[aria-label]').map((b) => b.attributes('aria-label'));
        expect(labels).toContain('Mark as read');
        expect(labels).toContain('Mark as unread');
        expect(labels).toContain('Delete message');
        expect(labels).toContain('Expand message');
        wrapper.unmount();
    });

    it('opens the tooltip with the translated label', async () => {
        const { wrapper, i18n } = mountPage('es');
        const markRead = wrapper.find('button[aria-label="Marcar como leído"]');

        await markRead.trigger('pointermove', { pointerType: 'mouse' });

        await vi.waitFor(() => {
            const tip = popperWrappers().find((w) => w.textContent.includes('Marcar como leído'));
            expect(tip).toBeDefined();
        });

        // El tooltip se re-renderiza al cambiar el idioma estando abierto
        i18n.global.locale.value = 'en';
        await wrapper.vm.$nextTick();
        await vi.waitFor(() => {
            expect(popperWrappers().some((w) => w.textContent.includes('Mark as read'))).toBe(true);
        });
        wrapper.unmount();
    });
});
