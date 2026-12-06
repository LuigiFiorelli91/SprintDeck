import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
    },
  },
});

function ShellPreview() {
  const { t } = useTranslation();

  return (
    <div className="min-h-screen flex flex-col">
      <header className="h-16 border-b border-[var(--color-border-default)] bg-[var(--color-bg-surface)] px-6 flex items-center justify-between">
        <div className="flex items-center gap-3">
          <span className="inline-grid place-items-center w-8 h-8 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-bold text-sm">
            SD
          </span>
          <span className="font-bold text-lg">{t('brand.name')}</span>
          <span className="text-sm text-[var(--color-text-secondary)] border-l border-[var(--color-border-default)] pl-3">
            {t('brand.subtitle')}
          </span>
        </div>
      </header>
      <main className="flex-1 max-w-5xl w-full mx-auto px-6 py-12">
        <h1 className="text-3xl font-extrabold tracking-tight mb-4">{t('home.heroTitle')}</h1>
        <p className="text-base text-[var(--color-text-secondary)] mb-6">{t('home.heroLead')}</p>
        <button
          type="button"
          className="px-5 py-3 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-semibold hover:bg-[var(--color-brand-primary-hover)] transition-colors cursor-pointer"
        >
          {t('home.createCta')}
        </button>
      </main>
      <footer className="border-t border-[var(--color-border-default)] bg-[var(--color-bg-surface)] px-6 py-4 text-sm text-[var(--color-text-secondary)] flex items-center justify-between">
        <span>
          {t('brand.name')} — {t('brand.subtitle')}
        </span>
        <span className="font-mono text-xs px-2 py-1 rounded-full bg-[var(--color-bg-subtle)] text-[var(--color-text-primary)]">
          v{__APP_VERSION__}
        </span>
      </footer>
    </div>
  );
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ShellPreview />
    </QueryClientProvider>
  );
}

export default App;
