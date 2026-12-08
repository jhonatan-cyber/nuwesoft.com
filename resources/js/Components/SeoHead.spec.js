import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import SeoHead from './SeoHead.vue';
import es from '../i18n/es.json';
import en from '../i18n/en.json';

vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'Head', template: '<div><slot /></div>' },
}));

function mountSeo(locale = 'es', overrides = {}) {
    const i18n = createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'en',
        messages: { es, en },
    });
    return mount(SeoHead, {
        props: {
            title: 'Mi Título',
            description: 'Mi descripción de prueba',
            image: '/apple-touch-icon.png',
            ...overrides,
        },
        global: { plugins: [i18n] },
    });
}

describe('SeoHead', () => {
    it('renders meta description and og/twitter tags', () => {
        const wrapper = mountSeo('es');
        const html = wrapper.html();

        expect(wrapper.find('meta[name="description"]').attributes('content')).toBe('Mi descripción de prueba');
        expect(wrapper.find('meta[property="og:title"]').attributes('content')).toBe('Mi Título');
        expect(wrapper.find('meta[property="og:description"]').attributes('content')).toBe('Mi descripción de prueba');
        expect(wrapper.find('meta[property="og:locale"]').attributes('content')).toBe('es_ES');
        expect(wrapper.find('meta[property="og:site_name"]').attributes('content')).toBe('NUWESOFT');
        expect(wrapper.find('meta[name="twitter:card"]').attributes('content')).toBe('summary_large_image');
        expect(wrapper.find('meta[name="twitter:title"]').attributes('content')).toBe('Mi Título');
        expect(html).toContain('<title>Mi Título</title>');
    });

    it('switches og:locale to en_US when the locale changes (reactivity)', async () => {
        const i18n = createI18n({
            legacy: false,
            locale: 'es',
            fallbackLocale: 'en',
            messages: { es, en },
        });
        const wrapper = mount(SeoHead, {
            props: { title: 'Title', description: 'Desc' },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('meta[property="og:locale"]').attributes('content')).toBe('es_ES');

        i18n.global.locale.value = 'en';
        await wrapper.vm.$nextTick();

        expect(wrapper.find('meta[property="og:locale"]').attributes('content')).toBe('en_US');
    });

    it('builds an absolute og:image url from a relative path', () => {
        const wrapper = mountSeo('es');

        expect(wrapper.find('meta[property="og:image"]').attributes('content')).toMatch(/^https?:\/\//);
        expect(wrapper.find('meta[name="twitter:image"]').attributes('content')).toBe(
            wrapper.find('meta[property="og:image"]').attributes('content'),
        );
    });
});
