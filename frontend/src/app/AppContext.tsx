import { createContext, useCallback, useContext, useState, type ReactNode } from 'react';
import { getSavedTheme, setSavedTheme } from '../lib/storage';

interface ToastItem {
  id: number;
  kind: 'success' | 'error' | 'info';
  message: string;
}

interface AppContextValue {
  theme: 'light' | 'dark';
  toggleTheme: () => void;
  guideOpen: boolean;
  setGuideOpen: (open: boolean) => void;
  changelogOpen: boolean;
  setChangelogOpen: (open: boolean) => void;
  notify: (message: string, kind?: 'success' | 'error' | 'info') => void;
}

const AppContext = createContext<AppContextValue | null>(null);

export function AppProvider({ children }: { children: ReactNode }) {
  const [theme, setTheme] = useState<'light' | 'dark'>(() => getSavedTheme());
  const [guideOpen, setGuideOpen] = useState(false);
  const [changelogOpen, setChangelogOpen] = useState(false);
  const [toasts, setToasts] = useState<ToastItem[]>([]);

  const toggleTheme = useCallback(() => {
    setTheme((prev) => {
      const next = prev === 'light' ? 'dark' : 'light';
      setSavedTheme(next);
      return next;
    });
  }, []);

  const notify = useCallback((message: string, kind: 'success' | 'error' | 'info' = 'info') => {
    const id = Date.now() + Math.floor(Math.random() * 1000);
    setToasts((prev) => [...prev, { id, kind, message }]);
    if (kind !== 'error') {
      window.setTimeout(() => {
        setToasts((prev) => prev.filter((t) => t.id !== id));
      }, 4000);
    }
  }, []);

  return (
    <AppContext.Provider
      value={{
        theme,
        toggleTheme,
        guideOpen,
        setGuideOpen,
        changelogOpen,
        setChangelogOpen,
        notify,
      }}
    >
      {children}
      <div className="fixed top-4 right-4 z-[60] flex flex-col gap-2 max-w-sm" aria-live="polite">
        {toasts.map((toast) => (
          <div
            key={toast.id}
            className={`px-4 py-3 rounded-[var(--radius-md)] shadow-lg border text-sm font-medium flex items-center justify-between gap-3 anim-toast-in ${
              toast.kind === 'error'
                ? 'bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] border-[var(--color-status-danger)]'
                : toast.kind === 'success'
                  ? 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)] border-[var(--color-status-success)]'
                  : 'bg-[var(--color-bg-surface)] text-[var(--color-text-primary)] border-[var(--color-border-strong)]'
            }`}
          >
            <span>{toast.message}</span>
            <button
              type="button"
              onClick={() => setToasts((prev) => prev.filter((t) => t.id !== toast.id))}
              className="text-xs underline cursor-pointer"
            >
              ×
            </button>
          </div>
        ))}
      </div>
    </AppContext.Provider>
  );
}

export function useAppContext(): AppContextValue {
  const ctx = useContext(AppContext);
  if (!ctx) {
    throw new Error('useAppContext must be used inside AppProvider');
  }
  return ctx;
}
