import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import DashboardThemeSwitcher from './DashboardThemeSwitcher.vue';
import es from '../i18n/es.json';
import en from '../i18n/en.json';

function mountSwitcher(locale = 'es') {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    return mount(DashboardThemeSwitcher, {
        global: { plugins: [i18n] },
    });
}

function ariaLabels(wrapper) {
    return wrapper.findAll('button[aria-label]').map((button) => button.attributes('aria-label'));
}

describe('DashboardThemeSwitcher', () => {
    beforeEach(() => {
        localStorage.clear();
        // Stub matchMedia: happy-dom's implementation is not needed for this component's logic.
        window.matchMedia = vi.fn().mockReturnValue({
            matches: false,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        });
    });

    it('renders three theme buttons with Spanish aria-labels by default', () => {
        const wrapper = mountSwitcher('es');

        expect(ariaLabels(wrapper)).toEqual(['Modo Claro', 'Modo Oscuro', 'Sistema']);
        expect(wrapper.findAll('button[aria-label]')).toHaveLength(3);
    });

    it('translates aria-labels to English when the locale changes (reactivity)', async () => {
        const i18n = createI18n({
            legacy: false,
            locale: 'es',
            fallbackLocale: 'en',
            messages: { es, en },
        });
        const wrapper = mount(DashboardThemeSwitcher, {
            global: { plugins: [i18n] },
        });
        expect(ariaLabels(wrapper)).toEqual(['Modo Claro', 'Modo Oscuro', 'Sistema']);

        i18n.global.locale.value = 'en';
        await wrapper.vm.$nextTick();

        expect(ariaLabels(wrapper)).toEqual(['Light Mode', 'Dark Mode', 'System']);
    });

    it('marks the active theme with aria-pressed and persists it on click', async () => {
        const wrapper = mountSwitcher('es');

        const pressed = () => wrapper
            .findAll('button[aria-label]')
            .map((button) => button.attributes('aria-pressed'));

        // Default theme is "system"
        expect(pressed()).toEqual(['false', 'false', 'true']);

        const lightButton = wrapper.find('button[aria-label="Modo Claro"]');
        await lightButton.trigger('click');

        expect(pressed()).toEqual(['true', 'false', 'false']);
        expect(localStorage.getItem('theme')).toBe('light');
    });
});
