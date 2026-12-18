import { describe, expect, it } from 'vitest'
import { nextTick, ref } from 'vue'
import { applyDocumentLang, syncDocumentLanguage } from '@/utils/documentLang'

describe('document language', () => {
    it('applies the locale to the html element', () => {
        applyDocumentLang('en')

        expect(document.documentElement.lang).toBe('en')
    })

    it('keeps html lang in sync when the locale changes', async () => {
        const locale = ref('es')
        syncDocumentLanguage(locale)

        expect(document.documentElement.lang).toBe('es')

        locale.value = 'en'
        await nextTick()

        expect(document.documentElement.lang).toBe('en')
    })
})
