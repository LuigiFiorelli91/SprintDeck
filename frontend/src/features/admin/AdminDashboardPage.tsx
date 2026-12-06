import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { LogOut, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import {
  CartesianGrid,
  Legend,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { useAppContext } from '../../app/AppContext';
import {
  ApiError,
  apiGet,
  apiGetPaginated,
  apiMutate,
  setAdminCsrfToken,
} from '../../lib/apiClient';
import type {
  AdminAuditItem,
  AdminContactItem,
  AdminDashboardStats,
  AdminSessionItem,
} from '../../types/api';

type TabKey = 'overview' | 'sessions' | 'contacts' | 'audit';

export default function AdminDashboardPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { notify } = useAppContext();
  const queryClient = useQueryClient();
  const [activeTab, setActiveTab] = useState<TabKey>('overview');

  const meQuery = useQuery({
    queryKey: ['adminMe'],
    queryFn: () => apiGet<{ username: string; csrfToken: string }>('/admin/me'),
    retry: false,
  });

  useEffect(() => {
    if (meQuery.data?.csrfToken) {
      setAdminCsrfToken(meQuery.data.csrfToken);
    }
  }, [meQuery.data?.csrfToken]);

  useEffect(() => {
    if (meQuery.error instanceof ApiError && meQuery.error.status === 401) {
      navigate('/admin/login', { replace: true });
    }
  }, [meQuery.error, navigate]);

  const authenticated = Boolean(meQuery.data);

  const dashQuery = useQuery({
    queryKey: ['adminDashboard'],
    queryFn: () => apiGet<AdminDashboardStats>('/admin/dashboard'),
    enabled: authenticated,
  });

  const sessionsQuery = useQuery({
    queryKey: ['adminSessions'],
    queryFn: () => apiGetPaginated<AdminSessionItem[]>('/admin/sessions?page=1&pageSize=50'),
    enabled: authenticated && activeTab === 'sessions',
  });

  const contactsQuery = useQuery({
    queryKey: ['adminContacts'],
    queryFn: () => apiGetPaginated<AdminContactItem[]>('/admin/contacts?page=1&pageSize=50'),
    enabled: authenticated && activeTab === 'contacts',
  });

  const auditQuery = useQuery({
    queryKey: ['adminAudit'],
    queryFn: () => apiGetPaginated<AdminAuditItem[]>('/admin/audit-logs?page=1&pageSize=50'),
    enabled: authenticated && activeTab === 'audit',
  });

  const cleanupMutation = useMutation({
    mutationFn: () =>
      apiMutate<{ deletedCount: number }>('/admin/sessions/cleanup', 'POST', undefined, {
        includeCsrf: true,
      }),
    onSuccess: (res) => {
      notify(t('admin.cleanupSuccess', { count: res.deletedCount }), 'success');
      void queryClient.invalidateQueries({ queryKey: ['adminDashboard'] });
      void queryClient.invalidateQueries({ queryKey: ['adminSessions'] });
    },
  });

  const contactStatusMutation = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'read' | 'archived' }) =>
      apiMutate(`/admin/contacts/${id}`, 'PATCH', { status }, { includeCsrf: true }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['adminContacts'] });
      void queryClient.invalidateQueries({ queryKey: ['adminDashboard'] });
    },
  });

  const deleteContactMutation = useMutation({
    mutationFn: (id: number) =>
      apiMutate(`/admin/contacts/${id}`, 'DELETE', undefined, { includeCsrf: true }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['adminContacts'] });
      void queryClient.invalidateQueries({ queryKey: ['adminDashboard'] });
    },
  });

  const logoutMutation = useMutation({
    mutationFn: () => apiMutate('/admin/logout', 'POST', undefined, { includeCsrf: true }),
    onSuccess: () => {
      setAdminCsrfToken('');
      queryClient.clear();
      navigate('/admin/login', { replace: true });
    },
  });

  if (meQuery.isLoading || !authenticated) {
    return (
      <div className="p-10 text-center text-sm text-[var(--color-text-secondary)]">
        {t('common.loading')}
      </div>
    );
  }

  const kpis = dashQuery.data?.kpis;

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-2xl font-bold tracking-tight">{t('admin.dashboardTitle')}</h1>
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => {
              if (window.confirm(t('admin.cleanupConfirm'))) cleanupMutation.mutate();
            }}
            disabled={cleanupMutation.isPending}
            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[var(--radius-md)] bg-[var(--color-status-danger)] text-white text-xs font-semibold cursor-pointer"
          >
            <Trash2 className="w-3.5 h-3.5" aria-hidden="true" />
            {t('admin.cleanupCta')}
          </button>
          <button
            type="button"
            onClick={() => logoutMutation.mutate()}
            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[var(--radius-md)] border border-[var(--color-border-default)] text-xs font-medium cursor-pointer"
          >
            <LogOut className="w-3.5 h-3.5" aria-hidden="true" />
            {t('admin.logout')}
          </button>
        </div>
      </div>

      {/* Tabs */}
      <div className="flex flex-wrap gap-2 border-b border-[var(--color-border-default)] pb-2">
        {(['overview', 'sessions', 'contacts', 'audit'] as const).map((tab) => (
          <button
            key={tab}
            type="button"
            onClick={() => setActiveTab(tab)}
            className={`px-3.5 py-2 rounded-[var(--radius-md)] text-sm font-medium cursor-pointer ${
              activeTab === tab
                ? 'bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)] font-semibold'
                : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-bg-subtle)]'
            }`}
          >
            {t(`admin.tabs.${tab}`)}
            {tab === 'contacts' && kpis && kpis.unreadContacts > 0
              ? ` (${kpis.unreadContacts})`
              : ''}
          </button>
        ))}
      </div>

      {activeTab === 'overview' && kpis && (
        <div className="space-y-6">
          <div className="grid grid-cols-2 lg:grid-cols-6 gap-4">
            {[
              { label: t('admin.kpis.totalSessions'), val: kpis.totalSessions },
              { label: t('admin.kpis.activeSessions'), val: kpis.activeSessions },
              { label: t('admin.kpis.expiredSessions'), val: kpis.expiredSessions },
              { label: t('admin.kpis.totalParticipants'), val: kpis.totalParticipants },
              { label: t('admin.kpis.totalVotes'), val: kpis.totalVotes },
              { label: t('admin.kpis.unreadContacts'), val: kpis.unreadContacts },
            ].map((item) => (
              <div
                key={item.label}
                className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]"
              >
                <div className="text-xs text-[var(--color-text-secondary)]">{item.label}</div>
                <div className="text-2xl font-mono font-bold mt-1">{item.val}</div>
              </div>
            ))}
          </div>

          <div className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
            <h2 className="font-semibold text-base mb-4">{t('admin.trendTitle')}</h2>
            <div className="h-72 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <LineChart data={dashQuery.data?.dailyTrend ?? []}>
                  <CartesianGrid strokeDasharray="3 3" stroke="var(--color-border-default)" />
                  <XAxis dataKey="date" tick={{ fontSize: 11 }} />
                  <YAxis tick={{ fontSize: 11 }} />
                  <Tooltip />
                  <Legend />
                  <Line type="monotone" dataKey="sessions" stroke="#4F46E5" strokeWidth={2} />
                  <Line type="monotone" dataKey="participants" stroke="#0D9488" strokeWidth={2} />
                  <Line type="monotone" dataKey="votes" stroke="#D97706" strokeWidth={2} />
                </LineChart>
              </ResponsiveContainer>
            </div>
          </div>
        </div>
      )}

      {activeTab === 'sessions' && (
        <div className="rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] overflow-x-auto">
          <table className="w-full text-sm text-left border-collapse">
            <thead className="bg-[var(--color-bg-subtle)] text-xs uppercase text-[var(--color-text-secondary)]">
              <tr>
                <th className="p-3">ID</th>
                <th className="p-3">Title</th>
                <th className="p-3">Mode</th>
                <th className="p-3">Participants</th>
                <th className="p-3">Last Activity</th>
                <th className="p-3">Status</th>
              </tr>
            </thead>
            <tbody>
              {(sessionsQuery.data?.data ?? []).length === 0 ? (
                <tr>
                  <td colSpan={6} className="p-6 text-center text-[var(--color-text-secondary)]">
                    {t('admin.emptySessions')}
                  </td>
                </tr>
              ) : (
                (sessionsQuery.data?.data ?? []).map((s) => (
                  <tr key={s.id} className="border-t border-[var(--color-border-default)]">
                    <td className="p-3 font-mono">#{s.id}</td>
                    <td className="p-3 font-medium">{s.title}</td>
                    <td className="p-3">{s.mode}</td>
                    <td className="p-3 font-mono">{s.participantsCount}</td>
                    <td className="p-3 font-mono text-xs">{s.lastActivityAt.slice(0, 19)}</td>
                    <td className="p-3">
                      <span
                        className={`px-2 py-0.5 rounded-full text-xs font-semibold ${
                          s.isExpired
                            ? 'bg-[var(--color-status-warning-bg)] text-[var(--color-status-warning)]'
                            : 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]'
                        }`}
                      >
                        {s.isExpired ? 'Expired' : 'Active'}
                      </span>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      )}

      {activeTab === 'contacts' && (
        <div className="space-y-3">
          {(contactsQuery.data?.data ?? []).length === 0 ? (
            <p className="p-6 text-center text-sm text-[var(--color-text-secondary)] rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
              {t('admin.emptyContacts')}
            </p>
          ) : (
            (contactsQuery.data?.data ?? []).map((c) => (
              <div
                key={c.id}
                className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-2"
              >
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <strong className="text-sm">{c.subject}</strong>
                    <span className="text-xs text-[var(--color-text-secondary)] ml-2">
                      {c.senderName} ({c.senderEmail})
                    </span>
                  </div>
                  <div className="flex items-center gap-2 text-xs">
                    <span className="px-2 py-0.5 rounded-full bg-[var(--color-bg-subtle)] font-medium">
                      {c.status}
                    </span>
                    {c.status === 'unread' && (
                      <button
                        type="button"
                        onClick={() => contactStatusMutation.mutate({ id: c.id, status: 'read' })}
                        className="px-2 py-1 rounded border border-[var(--color-border-default)] cursor-pointer"
                      >
                        {t('admin.markRead')}
                      </button>
                    )}
                    {c.status !== 'archived' && (
                      <button
                        type="button"
                        onClick={() =>
                          contactStatusMutation.mutate({ id: c.id, status: 'archived' })
                        }
                        className="px-2 py-1 rounded border border-[var(--color-border-default)] cursor-pointer"
                      >
                        {t('admin.archive')}
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={() => {
                        if (window.confirm(t('admin.deleteConfirm'))) {
                          deleteContactMutation.mutate(c.id);
                        }
                      }}
                      className="px-2 py-1 rounded bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] cursor-pointer"
                    >
                      {t('common.delete')}
                    </button>
                  </div>
                </div>
                <p className="text-sm text-[var(--color-text-secondary)] whitespace-pre-wrap">
                  {c.messageBody}
                </p>
              </div>
            ))
          )}
        </div>
      )}

      {activeTab === 'audit' && (
        <div className="rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] overflow-x-auto">
          <table className="w-full text-sm text-left border-collapse">
            <thead className="bg-[var(--color-bg-subtle)] text-xs uppercase text-[var(--color-text-secondary)]">
              <tr>
                <th className="p-3">Time (UTC)</th>
                <th className="p-3">Event</th>
                <th className="p-3">Role</th>
                <th className="p-3">Actor</th>
                <th className="p-3">IP</th>
              </tr>
            </thead>
            <tbody>
              {(auditQuery.data?.data ?? []).length === 0 ? (
                <tr>
                  <td colSpan={5} className="p-6 text-center text-[var(--color-text-secondary)]">
                    {t('admin.emptyAudit')}
                  </td>
                </tr>
              ) : (
                (auditQuery.data?.data ?? []).map((a) => (
                  <tr key={a.id} className="border-t border-[var(--color-border-default)]">
                    <td className="p-3 font-mono text-xs">{a.createdAt.slice(0, 19)}</td>
                    <td className="p-3 font-mono text-xs font-semibold">{a.eventType}</td>
                    <td className="p-3 text-xs">{a.actorRole}</td>
                    <td className="p-3 text-xs">{a.actorRef ?? '—'}</td>
                    <td className="p-3 font-mono text-xs">{a.ipAddress ?? '—'}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
