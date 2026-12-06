import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import en from './locales/en.json';
import es from './locales/es.json';
import fr from './locales/fr.json';
import it from './locales/it.json';

const SUPPORTED = ['it', 'en', 'es', 'fr'] as const;
type SupportedLang = (typeof SUPPORTED)[number];

function detectInitialLanguage(): SupportedLang {
  try {
    const saved = localStorage.getItem('sprintdeck_lang');
    if (saved && (SUPPORTED as readonly string[]).includes(saved)) {
      return saved as SupportedLang;
    }
  } catch {
    // Ignore storage access errors
  }

  const navLang = (typeof navigator !== 'undefined' ? navigator.language : 'en')
    .slice(0, 2)
    .toLowerCase();
  if ((SUPPORTED as readonly string[]).includes(navLang)) {
    return navLang as SupportedLang;
  }

  return 'en';
}

void i18n.use(initReactI18next).init({
  resources: {
    it: { translation: it },
    en: { translation: en },
    es: { translation: es },
    fr: { translation: fr },
  },
  lng: detectInitialLanguage(),
  fallbackLng: 'en',
  interpolation: {
    escapeValue: false,
  },
});

export default i18n;
