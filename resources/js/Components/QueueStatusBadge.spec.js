import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import QueueStatusBadge from './QueueStatusBadge.vue';
import es from '../i18n/es.json';
import en from '../i18n/en.json';

let pageProps = {};
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: pageProps }),
}));

function mountBadge(locale = 'es') {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    return mount(QueueStatusBadge, {
        attachTo: document.body,
        global: { plugins: [i18n] },
    });
}

describe('QueueStatusBadge', () => {
    it('shows the idle state without badges when the queue is empty', () => {
        pageProps = { queueStats: { pending: 0, failed: 0 } };
        const wrapper = mountBadge('es');

        expect(wrapper.find('[role="status"]').attributes('aria-label')).toBe('Cola al día');
        expect(wrapper.findAll('[role="status"] .rounded-full')).toHaveLength(0);
    });

    it('shows the pending count badge with a translated label', () => {
        pageProps = { queueStats: { pending: 2, failed: 0 } };
        const wrapper = mountBadge('es');

        const badges = wrapper.findAll('[role="status"] .rounded-full');
        expect(badges).toHaveLength(1);
        expect(badges[0].text()).toBe('2');
        expect(wrapper.find('[role="status"]').attributes('aria-label')).toBe('2 trabajos pendientes');
    });

    it('shows pending and failed badges together', () => {
        pageProps = { queueStats: { pending: 2, failed: 1 } };
        const wrapper = mountBadge('es');

        const badges = wrapper.findAll('[role="status"] .rounded-full');
        expect(badges).toHaveLength(2);
        expect(badges.map((b) => b.text())).toEqual(['2', '1']);
        expect(wrapper.find('[role="status"]').attributes('aria-label')).toBe('2 pendientes · 1 fallidos');
    });

    it('translates the label when the locale changes', async () => {
        const i18n = createI18n({
            legacy: false,
            locale: 'es',
            fallbackLocale: 'en',
            messages: { es, en },
        });
        pageProps = { queueStats: { pending: 3, failed: 0 } };
        const wrapper = mount(QueueStatusBadge, { global: { plugins: [i18n] } });

        expect(wrapper.find('[role="status"]').attributes('aria-label')).toBe('3 trabajos pendientes');

        i18n.global.locale.value = 'en';
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[role="status"]').attributes('aria-label')).toBe('3 pending jobs');
    });

    it('opens the tooltip with the status label on hover', async () => {
        pageProps = { queueStats: { pending: 2, failed: 1 } };
        const wrapper = mountBadge('es');

        await wrapper.find('[role="status"]').trigger('pointermove', { pointerType: 'mouse' });

        await vi.waitFor(() => {
            const tooltip = document.querySelector('[data-radix-popper-content-wrapper]');
            expect(tooltip).not.toBeNull();
            expect(tooltip.textContent).toContain('2 pendientes · 1 fallidos');
        });
    });
});
