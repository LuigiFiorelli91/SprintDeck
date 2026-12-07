import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { lazy, Suspense } from 'react';
import { useTranslation } from 'react-i18next';
import { BrowserRouter, Link, Route, Routes } from 'react-router-dom';
import { AppProvider } from './app/AppContext';
import { PublicLayout } from './app/Layout';
import { AdminLoginPage } from './features/admin/AdminLoginPage';
import { ChangelogModal } from './features/changelog/ChangelogModal';
import { ContactPage } from './features/contact/ContactPage';
import { PlanningPokerGuideModal } from './features/guide/PlanningPokerGuideModal';
import { CreateSessionPage } from './features/home/CreateSessionPage';
import { HomePage } from './features/home/HomePage';
import { RoomPage } from './features/room/RoomPage';

const AdminDashboardPage = lazy(() => import('./features/admin/AdminDashboardPage'));

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
    },
  },
});

function NotFoundPage() {
  const { t } = useTranslation();
  return (
    <div className="max-w-md mx-auto my-16 p-8 text-center rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-4">
      <h1 className="text-xl font-bold">{t('common.notFoundTitle')}</h1>
      <p className="text-sm text-[var(--color-text-secondary)]">{t('common.notFoundDesc')}</p>
      <Link
        to="/"
        className="inline-block px-5 py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-semibold text-sm no-underline"
      >
        {t('common.backHome')}
      </Link>
    </div>
  );
}

const routerBasename = import.meta.env.BASE_URL.replace(/\/+$/, '') || undefined;

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <AppProvider>
        <BrowserRouter basename={routerBasename}>
          <PublicLayout>
            <Routes>
              <Route path="/" element={<HomePage />} />
              <Route path="/create" element={<CreateSessionPage />} />
              <Route path="/room/:sessionToken" element={<RoomPage />} />
              <Route path="/contact" element={<ContactPage />} />
              <Route path="/admin/login" element={<AdminLoginPage />} />
              <Route
                path="/admin"
                element={
                  <Suspense fallback={<div className="p-10 text-center text-sm">Loading...</div>}>
                    <AdminDashboardPage />
                  </Suspense>
                }
              />
              <Route path="*" element={<NotFoundPage />} />
            </Routes>
          </PublicLayout>
          <PlanningPokerGuideModal />
          <ChangelogModal />
        </BrowserRouter>
      </AppProvider>
    </QueryClientProvider>
  );
}

export default App;
