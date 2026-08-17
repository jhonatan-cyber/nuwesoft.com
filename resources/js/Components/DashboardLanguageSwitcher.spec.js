import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import DashboardLanguageSwitcher from './DashboardLanguageSwitcher.vue';
import es from '../i18n/es.json';
import en from '../i18n/en.json';

function mountSwitcher(locale = 'es') {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    // attachTo: document.body para que los portales (tooltip/menú) estén en el mismo árbol
    const wrapper = mount(DashboardLanguageSwitcher, {
        global: { plugins: [i18n] },
        attachTo: document.body,
    });
    return { wrapper, i18n };
}

// El contenido real (tooltip y menú) se monta en un wrapper posicionado por floating-ui
function popperWrappers() {
    return [...document.body.querySelectorAll('[data-radix-popper-content-wrapper]')];
}

describe('DashboardLanguageSwitcher', () => {
    beforeEach(() => {
        localStorage.clear();
        document.body.innerHTML = '';
    });

    it('opens the tooltip when the button receives focus and closes it on blur', async () => {
        const { wrapper } = mountSwitcher('es');
        const button = wrapper.find('button');
        expect(button.exists()).toBe(true);

        // Cerrado inicialmente: no hay ningún popper montado
        expect(popperWrappers()).toHaveLength(0);

        await button.trigger('focusin');
        await wrapper.vm.$nextTick();

        const tooltipWrapper = await vi.waitFor(() => {
            const found = popperWrappers().find((w) => w.textContent.includes('Cambiar idioma'));
            expect(found).toBeDefined();
            return found;
        });
        // El contenido se montó con su estado abierto y floating-ui lo posicionó
        expect(tooltipWrapper.querySelector('[data-side]').getAttribute('data-state')).toContain('open');
        expect(tooltipWrapper.querySelector('[data-side]').getAttribute('data-side')).toBe('top');

        await button.trigger('focusout');
        await vi.waitFor(() => {
            expect(popperWrappers().some((w) => w.textContent.includes('Cambiar idioma'))).toBe(false);
        });
        wrapper.unmount();
    });

    it('opens the dropdown menu from the span-wrapped trigger and positions it correctly', async () => {
        const { wrapper } = mountSwitcher('es');
        const button = wrapper.find('button');

        await button.trigger('click');

        // El clic atraviesa el span del TooltipTrigger y llega al DropdownMenuTrigger
        const menu = await vi.waitFor(() => {
            const found = document.body.querySelector('[role="menu"]');
            expect(found).not.toBeNull();
            return found;
        });
        expect(menu.getAttribute('data-state')).toBe('open');
        expect(menu.getAttribute('data-side')).toBe('bottom');

        // El ancla del trigger no se perdió con el envoltorio span: floating-ui
        // ejecutó el posicionamiento real en el wrapper (regresión del bug del ancla,
        // donde el popper se quedaba atascado sin translate).
        const menuWrapper = await vi.waitFor(() => {
            const found = popperWrappers().find((w) => w.textContent.includes('Español'));
            expect(found).toBeDefined();
            expect(found.getAttribute('style')).toMatch(/transform:\s*translate\(/);
            return found;
        });
        expect(menuWrapper.textContent).toContain('English');

        // Los items del menú se renderizan y funcionan
        const items = [...document.body.querySelectorAll('[role="menuitem"]')];
        expect(items.map((item) => item.textContent.trim())).toEqual(['Español', 'English']);
        wrapper.unmount();
    });

    it('changes the locale from the menu and keeps the tooltip translated', async () => {
        const { wrapper, i18n } = mountSwitcher('es');
        const button = wrapper.find('button');

        await button.trigger('click');
        await vi.waitFor(() => {
            expect(document.body.querySelector('[role="menu"]')).not.toBeNull();
        });
        const englishItem = [...document.body.querySelectorAll('[role="menuitem"]')]
            .find((item) => item.textContent.trim() === 'English');
        expect(englishItem).toBeDefined();

        await englishItem.dispatchEvent(new MouseEvent('click', { bubbles: true }));

        expect(i18n.global.locale.value).toBe('en');
        expect(localStorage.getItem('locale')).toBe('en');

        // El tooltip se traduce al nuevo idioma (clave language_switch reactiva)
        await button.trigger('focusin');
        await vi.waitFor(() => {
            expect(popperWrappers().some((w) => w.textContent.includes('Change language'))).toBe(true);
        });
        wrapper.unmount();
    });
});
