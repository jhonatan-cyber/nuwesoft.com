import { describe, expect, it } from 'vitest'
import { computed, ref } from 'vue'
import { buildDashboardNavigation } from '@/composables/useDashboardNavigation'
import es from '@/i18n/es.json'
import en from '@/i18n/en.json'

const messages = { es, en }

function translatorFor(locale: { value: 'es' | 'en' }) {
    return (key: string) =>
        key
            .split('.')
            .reduce<unknown>((value, part) => (value as Record<string, unknown>)?.[part], messages[locale.value])
}

describe('dashboard navigation', () => {
    it('re-evaluates the menu labels when the locale changes', () => {
        const locale = ref<'es' | 'en'>('es')
        const t = translatorFor(locale)
        const navigation = computed(() => buildDashboardNavigation(t as never, 3))

        expect(navigation.value.map((item) => item.name)).toContain('MENSAJES')
        expect(navigation.value.map((item) => item.name)).toContain('SUSCRIPTORES')

        locale.value = 'en'

        expect(navigation.value.map((item) => item.name)).toContain('MESSAGES')
        expect(navigation.value.map((item) => item.name)).toContain('SUBSCRIBERS')
        expect(navigation.value.map((item) => item.name)).not.toContain('MENSAJES')
    })

    it('carries the unread badge and stable hrefs', () => {
        const navigation = buildDashboardNavigation(((key: string) => key) as never, 7)

        expect(navigation.find((item) => item.href === 'messages.index')?.badge).toBe(7)
        expect(new Set(navigation.map((item) => item.href)).size).toBe(navigation.length)
    })

    it('resolves every menu key in both locales', () => {
        const keys = buildDashboardNavigation(((key: string) => key) as never, 0).map((item) => item.name)

        for (const locale of ['es', 'en'] as const) {
            const t = translatorFor({ value: locale })
            for (const key of keys) {
                const value = t(key)
                expect(value, `${key} missing in ${locale}`).toBeTypeOf('string')
                expect(value).not.toBe(key)
            }
        }
    })

    it('renders the resources heading in both locales', () => {
        expect(translatorFor({ value: 'es' })('nav.resources')).toBe('RECURSOS')
        expect(translatorFor({ value: 'en' })('nav.resources')).toBe('RESOURCES')
    })
})
