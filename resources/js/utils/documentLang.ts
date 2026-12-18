import { watch, type Ref } from 'vue';

/**
 * Keep `<html lang>` in sync with the active UI locale. The Blade document is
 * rendered with the server locale, so switching language on the client must
 * update it for screen readers, spell checkers and crawlers.
 */
export function applyDocumentLang(locale: string): void {
    if (typeof document !== 'undefined') {
        document.documentElement.lang = locale;
    }
}

export function syncDocumentLanguage(locale: Ref<string>): void {
    applyDocumentLang(locale.value);
    watch(locale, (next) => applyDocumentLang(next));
}
