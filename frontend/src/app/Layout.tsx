import { BookOpen, Globe, Moon, Sun } from 'lucide-react';
import { type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { setSavedLanguage } from '../lib/storage';
import { useAppContext } from './AppContext';

const LANGS = [
  { code: 'it', label: 'IT' },
  { code: 'en', label: 'EN' },
  { code: 'es', label: 'ES' },
  { code: 'fr', label: 'FR' },
] as const;

export function PublicLayout({ children }: { children: ReactNode }) {
  const { t, i18n } = useTranslation();
  const { theme, toggleTheme, setGuideOpen, setChangelogOpen } = useAppContext();

  const onLangChange = (lang: string) => {
    void i18n.changeLanguage(lang);
    setSavedLanguage(lang);
    document.documentElement.lang = lang;
  };

  return (
    <div className="min-h-screen flex flex-col">
      <header className="sticky top-0 z-20 h-16 bg-[var(--color-bg-surface)] border-b border-[var(--color-border-default)] px-4 sm:px-8 flex items-center justify-between gap-3">
        <Link
          to="/"
          className="flex items-center gap-2.5 no-underline text-[var(--color-text-primary)]"
        >
          <span className="inline-grid place-items-center w-8 h-8 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-bold text-sm">
            SD
          </span>
          <span className="font-bold text-lg tracking-tight">{t('brand.name')}</span>
          <span className="hidden sm:inline text-xs font-medium text-[var(--color-text-secondary)] border-l border-[var(--color-border-default)] pl-2.5">
            {t('brand.subtitle')}
          </span>
        </Link>

        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setGuideOpen(true)}
            className="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
          >
            <BookOpen className="w-4 h-4" aria-hidden="true" />
            <span className="hidden sm:inline">{t('nav.guide')}</span>
          </button>

          <label className="inline-flex items-center gap-1 px-2.5 py-2 text-sm rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)]">
            <Globe className="w-4 h-4 text-[var(--color-text-secondary)]" aria-hidden="true" />
            <span className="sr-only">Language</span>
            <select
              value={i18n.language.slice(0, 2)}
              onChange={(e) => onLangChange(e.target.value)}
              className="bg-transparent text-sm font-medium outline-none cursor-pointer"
            >
              {LANGS.map((l) => (
                <option key={l.code} value={l.code} className="text-slate-900">
                  {l.label}
                </option>
              ))}
            </select>
          </label>

          <button
            type="button"
            onClick={toggleTheme}
            aria-label={theme === 'light' ? t('nav.themeDark') : t('nav.themeLight')}
            className="p-2 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
          >
            {theme === 'light' ? (
              <Moon className="w-4 h-4" aria-hidden="true" />
            ) : (
              <Sun className="w-4 h-4" aria-hidden="true" />
            )}
          </button>
        </div>
      </header>

      <main className="flex-1">{children}</main>

      <footer className="border-t border-[var(--color-border-default)] bg-[var(--color-bg-surface)] px-4 sm:px-8 py-5 text-sm text-[var(--color-text-secondary)] flex flex-wrap items-center justify-between gap-4">
        <div>
          <strong className="text-[var(--color-text-primary)]">
            {t('brand.name')} — {t('brand.subtitle')}
          </strong>{' '}
          · {t('footer.createdBy')} Luigi Fiorelli —{' '}
          <a
            href="https://luigifiorelli.it"
            target="_blank"
            rel="noopener noreferrer"
            className="font-medium text-[var(--color-brand-primary)] hover:underline"
          >
            luigifiorelli.it
          </a>
        </div>
        <nav className="flex flex-wrap items-center gap-4">
          <button
            type="button"
            onClick={() => setGuideOpen(true)}
            className="hover:text-[var(--color-text-primary)] cursor-pointer"
          >
            {t('nav.guide')}
          </button>
          <Link to="/contact" className="hover:text-[var(--color-text-primary)]">
            {t('nav.contact')}
          </Link>
          <button
            type="button"
            onClick={() => setChangelogOpen(true)}
            className="font-mono text-xs px-2.5 py-1 rounded-full bg-[var(--color-bg-subtle)] text-[var(--color-text-primary)] border border-[var(--color-border-default)] hover:border-[var(--color-brand-primary)] cursor-pointer"
          >
            v{__APP_VERSION__} · {t('nav.changelog')}
          </button>
          <Link to="/admin" className="hover:text-[var(--color-text-primary)]">
            {t('nav.admin')}
          </Link>
        </nav>
      </footer>
    </div>
  );
}
