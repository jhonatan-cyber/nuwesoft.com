import { createI18n } from 'vue-i18n';
import { applyDocumentLang } from '@/utils/documentLang';
import en from './en.json';
import es from './es.json';

const supportedLocales = ['es', 'en'];
const storedLocale = typeof localStorage !== 'undefined' ? localStorage.getItem('locale') : null;
const initialLocale = supportedLocales.includes(storedLocale) ? storedLocale : 'es';

// Mantener la cookie sincronizada con el locale: el middleware SetLocale la lee
// en el servidor para traducir flash messages, asuntos de email y vistas Blade.
document.cookie = `locale=${initialLocale}; path=/; max-age=31536000; SameSite=Lax`;
applyDocumentLang(initialLocale);

const i18n = createI18n({
  legacy: false,
  locale: initialLocale,
  fallbackLocale: 'en',
  messages: {
    en,
    es,
  }
});

/**
 * Persiste el idioma en localStorage (UI) y en la cookie (server-side).
 * @param {'es'|'en'} lang
 */
export function persistLocale(lang) {
  applyDocumentLang(lang);
  localStorage.setItem('locale', lang);
  document.cookie = `locale=${lang}; path=/; max-age=31536000; SameSite=Lax`;
}

export default i18n;
