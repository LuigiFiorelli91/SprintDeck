import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { useAppContext } from '../../app/AppContext';
import { Modal } from '../../components/Modal';
import { apiGet } from '../../lib/apiClient';
import type { ChangelogEntry } from '../../types/api';

export function ChangelogModal() {
  const { t } = useTranslation();
  const { changelogOpen, setChangelogOpen } = useAppContext();

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['changelog'],
    queryFn: () => apiGet<ChangelogEntry[]>('/changelog'),
    enabled: changelogOpen,
    staleTime: 60_000,
  });

  return (
    <Modal
      open={changelogOpen}
      onClose={() => setChangelogOpen(false)}
      title={t('changelog.title')}
      size="md"
    >
      {isLoading && (
        <p className="text-sm text-[var(--color-text-secondary)]">{t('common.loading')}</p>
      )}
      {isError && (
        <div className="space-y-3 text-sm">
          <p className="text-[var(--color-status-danger)]">{t('common.errorGeneric')}</p>
          <button
            type="button"
            onClick={() => void refetch()}
            className="px-3 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] cursor-pointer"
          >
            {t('common.retry')}
          </button>
        </div>
      )}
      {!isLoading && !isError && (!data || data.length === 0) && (
        <p className="text-sm text-[var(--color-text-secondary)]">{t('changelog.empty')}</p>
      )}
      {!isLoading && !isError && data && data.length > 0 && (
        <div className="space-y-5">
          {data.map((entry) => (
            <article
              key={entry.version}
              className="pb-4 border-b last:border-b-0 border-[var(--color-border-default)]"
            >
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]">
                  v{entry.version}
                </span>
                <time className="text-xs text-[var(--color-text-secondary)]">{entry.date}</time>
              </div>
              <h3 className="font-semibold text-base mb-2">{entry.title}</h3>
              <ul className="list-disc pl-5 space-y-1 text-sm text-[var(--color-text-secondary)]">
                {entry.changes.map((c, idx) => (
                  <li key={idx}>{c}</li>
                ))}
              </ul>
            </article>
          ))}
        </div>
      )}
    </Modal>
  );
}
