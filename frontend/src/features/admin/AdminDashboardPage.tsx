import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Activity,
  ChevronLeft,
  ChevronRight,
  Eye,
  FileText,
  LogOut,
  MailCheck,
  MailWarning,
  Search,
  Trash2,
} from 'lucide-react';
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
import { SessionDetailModal } from './SessionDetailModal';

type TabKey = 'overview' | 'sessions' | 'contacts' | 'audit';

function formatShortDateTime(raw: string): string {
  return raw.slice(0, 19).replace('T', ' ');
}

export default function AdminDashboardPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { notify } = useAppContext();
  const queryClient = useQueryClient();
  const [activeTab, setActiveTab] = useState<TabKey>('overview');
  const [selectedSessionId, setSelectedSessionId] = useState<number | null>(null);

  // Sessions filters & pagination
  const [sessionsPage, setSessionsPage] = useState(1);
  const [sessionSearch, setSessionSearch] = useState('');
  const [sessionModeFilter, setSessionModeFilter] = useState<string>('');
  const [sessionStatusFilter, setSessionStatusFilter] = useState<string>('');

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

  const sessionsQueryParams = new URLSearchParams({
    page: String(sessionsPage),
    pageSize: '20',
  });
  if (sessionModeFilter) sessionsQueryParams.set('mode', sessionModeFilter);
  if (sessionStatusFilter) sessionsQueryParams.set('status', sessionStatusFilter);
  if (sessionSearch.trim()) sessionsQueryParams.set('q', sessionSearch.trim());

  const sessionsQuery = useQuery({
    queryKey: [
      'adminSessions',
      sessionsPage,
      sessionModeFilter,
      sessionStatusFilter,
      sessionSearch.trim(),
    ],
    queryFn: () =>
      apiGetPaginated<AdminSessionItem[]>(`/admin/sessions?${sessionsQueryParams.toString()}`),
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

  const dash = dashQuery.data;
  const kpis = dash?.kpis;
  const sessionsMeta = sessionsQuery.data?.meta;

  const totalModeSessions =
    (dash?.modeBreakdown.simplified ?? 0) + (dash?.modeBreakdown.complete ?? 0);
  const simplifiedPct =
    totalModeSessions > 0
      ? Math.round(((dash?.modeBreakdown.simplified ?? 0) / totalModeSessions) * 100)
      : 0;
  const completePct = totalModeSessions > 0 ? 100 - simplifiedPct : 0;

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

      {activeTab === 'overview' && dash && kpis && (
        <div className="space-y-6">
          {/* Primary KPIs */}
          <div className="grid grid-cols-2 lg:grid-cols-6 gap-4">
            {[
              {
                label: t('admin.kpis.totalSessions'),
                val: kpis.totalSessions,
                sub: `${kpis.activeSessions} ${t('admin.statusActive').toLowerCase()} · ${kpis.expiredSessions} ${t('admin.statusExpired').toLowerCase()}`,
              },
              {
                label: t('admin.kpis.liveOnline'),
                val: kpis.liveOnlineParticipants,
                sub: t('admin.kpis.liveOnlineSub'),
                highlight: kpis.liveOnlineParticipants > 0,
              },
              {
                label: t('admin.kpis.totalParticipants'),
                val: kpis.totalParticipants,
                sub: t('admin.kpis.avgPerSession', { value: kpis.avgParticipantsPerSession }),
              },
              {
                label: t('admin.kpis.totalVotes'),
                val: kpis.totalVotes,
                sub: t('admin.kpis.avgPerSession', { value: kpis.avgVotesPerSession }),
              },
              {
                label: t('admin.kpis.totalRounds'),
                val: kpis.totalRounds,
                sub: t('admin.kpis.acceptedRoundsSub', { count: kpis.acceptedRounds }),
              },
              {
                label: t('admin.kpis.unreadContacts'),
                val: kpis.unreadContacts,
                sub: t('admin.kpis.emailHealthSub', {
                  sent: dash.emailHealth.sent,
                  failed: dash.emailHealth.failed,
                }),
              },
            ].map((item) => (
              <div
                key={item.label}
                className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] flex flex-col justify-between"
              >
                <div className="text-xs text-[var(--color-text-secondary)]">{item.label}</div>
                <div
                  className={`text-2xl font-mono font-bold mt-1 ${
                    item.highlight ? 'text-[var(--color-status-success)]' : ''
                  }`}
                >
                  {item.val}
                </div>
                <div className="text-[11px] text-[var(--color-text-secondary)] mt-1.5">
                  {item.sub}
                </div>
              </div>
            ))}
          </div>

          {/* 7-day activity & SMTP health strip */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] flex items-center justify-between">
              <div>
                <div className="text-xs text-[var(--color-text-secondary)]">
                  {t('admin.kpis.sessionsLast7Days')}
                </div>
                <div className="text-xl font-mono font-bold mt-0.5">{kpis.sessionsLast7Days}</div>
              </div>
              <Activity className="w-5 h-5 text-[var(--color-brand-primary)]" aria-hidden="true" />
            </div>

            <div className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] flex items-center justify-between">
              <div>
                <div className="text-xs text-[var(--color-text-secondary)]">
                  {t('admin.kpis.votesLast7Days')}
                </div>
                <div className="text-xl font-mono font-bold mt-0.5">{kpis.votesLast7Days}</div>
              </div>
              <Activity className="w-5 h-5 text-[var(--color-status-warning)]" aria-hidden="true" />
            </div>

            <div className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] flex items-center justify-between">
              <div>
                <div className="text-xs text-[var(--color-text-secondary)]">
                  {t('admin.kpis.smtpHealth')}
                </div>
                <div className="text-sm font-mono font-semibold mt-1">
                  <span className="text-[var(--color-status-success)]">
                    {dash.emailHealth.sent} OK
                  </span>
                  {' · '}
                  <span
                    className={
                      dash.emailHealth.failed > 0
                        ? 'text-[var(--color-status-danger)]'
                        : 'text-[var(--color-text-secondary)]'
                    }
                  >
                    {dash.emailHealth.failed} KO
                  </span>
                </div>
              </div>
              {dash.emailHealth.failed > 0 ? (
                <MailWarning
                  className="w-5 h-5 text-[var(--color-status-danger)]"
                  aria-hidden="true"
                />
              ) : (
                <MailCheck
                  className="w-5 h-5 text-[var(--color-status-success)]"
                  aria-hidden="true"
                />
              )}
            </div>
          </div>

          {/* 30-day trend chart */}
          <div className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
            <h2 className="font-semibold text-base mb-4">{t('admin.trendTitle')}</h2>
            <div className="h-72 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <LineChart data={dash.dailyTrend}>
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

          {/* Mode & Deck Breakdowns */}
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-4">
              <h2 className="font-semibold text-base">{t('admin.modeBreakdownTitle')}</h2>
              <div className="space-y-3 text-xs">
                <div>
                  <div className="flex justify-between mb-1">
                    <span>{t('create.modeSimplified')}</span>
                    <span className="font-mono font-semibold">
                      {dash.modeBreakdown.simplified} ({simplifiedPct}%)
                    </span>
                  </div>
                  <div className="h-2.5 rounded-full bg-[var(--color-bg-subtle)] overflow-hidden">
                    <div
                      className="h-full bg-[var(--color-brand-primary)] rounded-full"
                      style={{ width: `${simplifiedPct}%` }}
                    />
                  </div>
                </div>
                <div>
                  <div className="flex justify-between mb-1">
                    <span>{t('create.modeComplete')}</span>
                    <span className="font-mono font-semibold">
                      {dash.modeBreakdown.complete} ({completePct}%)
                    </span>
                  </div>
                  <div className="h-2.5 rounded-full bg-[var(--color-bg-subtle)] overflow-hidden">
                    <div
                      className="h-full bg-[#0D9488] rounded-full"
                      style={{ width: `${completePct}%` }}
                    />
                  </div>
                </div>
              </div>
            </div>

            <div className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-3">
              <h2 className="font-semibold text-base">{t('admin.deckBreakdownTitle')}</h2>
              {dash.deckBreakdown.length === 0 ? (
                <p className="text-xs text-[var(--color-text-secondary)]">
                  {t('admin.emptySessions')}
                </p>
              ) : (
                <div className="space-y-2.5 text-xs">
                  {dash.deckBreakdown.map((d) => {
                    const pct =
                      kpis.totalSessions > 0 ? Math.round((d.count / kpis.totalSessions) * 100) : 0;
                    return (
                      <div key={d.deckType}>
                        <div className="flex justify-between mb-1">
                          <span className="font-mono">{d.deckType}</span>
                          <span className="font-mono font-semibold">
                            {d.count} ({pct}%)
                          </span>
                        </div>
                        <div className="h-2 rounded-full bg-[var(--color-bg-subtle)] overflow-hidden">
                          <div
                            className="h-full bg-[#D97706] rounded-full"
                            style={{ width: `${pct}%` }}
                          />
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          </div>

          {/* Recent Active Sessions quick list */}
          {dash.recentSessions.length > 0 && (
            <div className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-3">
              <div className="flex items-center justify-between gap-2">
                <h2 className="font-semibold text-base">{t('admin.recentSessionsTitle')}</h2>
                <button
                  type="button"
                  onClick={() => setActiveTab('sessions')}
                  className="text-xs font-medium text-[var(--color-brand-primary)] hover:underline cursor-pointer"
                >
                  {t('admin.viewAllSessions')}
                </button>
              </div>
              <div className="divide-y divide-[var(--color-border-default)]">
                {dash.recentSessions.map((s) => (
                  <div
                    key={s.id}
                    className="py-2.5 flex flex-wrap items-center justify-between gap-3 text-sm"
                  >
                    <div className="min-w-0">
                      <div className="flex items-center gap-2">
                        <span className="font-mono text-xs text-[var(--color-text-secondary)]">
                          #{s.id}
                        </span>
                        <span className="font-medium truncate">{s.title}</span>
                        <span className="text-[11px] px-2 py-0.5 rounded-full bg-[var(--color-bg-subtle)] text-[var(--color-text-secondary)]">
                          {s.mode}
                        </span>
                      </div>
                      <div className="text-xs text-[var(--color-text-secondary)] mt-0.5">
                        {s.participantsCount} {t('admin.sessionsTable.participants').toLowerCase()}{' '}
                        · {s.roundsCount} {t('admin.sessionDetail.roundsShort').toLowerCase()} ·{' '}
                        {s.votesCount} {t('admin.sessionDetail.votesShort').toLowerCase()} ·{' '}
                        <span className="font-mono">{formatShortDateTime(s.lastActivityAt)}</span>
                      </div>
                    </div>
                    <button
                      type="button"
                      onClick={() => setSelectedSessionId(s.id)}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] hover:bg-[var(--color-bg-subtle)] text-xs font-medium cursor-pointer"
                    >
                      <Eye className="w-3.5 h-3.5" aria-hidden="true" />
                      {t('admin.detailsCta')}
                    </button>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      )}

      {activeTab === 'sessions' && (
        <div className="space-y-4">
          {/* Filters bar */}
          <div className="flex flex-wrap items-center gap-3 p-3.5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
            <label className="relative flex-1 min-w-[200px]">
              <Search
                className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[var(--color-text-secondary)]"
                aria-hidden="true"
              />
              <input
                type="search"
                value={sessionSearch}
                onChange={(e) => {
                  setSessionSearch(e.target.value);
                  setSessionsPage(1);
                }}
                placeholder={t('admin.filters.searchPlaceholder')}
                className="w-full h-9 pl-9 pr-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
              />
            </label>

            <select
              aria-label={t('admin.sessionsTable.mode')}
              value={sessionModeFilter}
              onChange={(e) => {
                setSessionModeFilter(e.target.value);
                setSessionsPage(1);
              }}
              className="h-9 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm cursor-pointer"
            >
              <option value="">{t('admin.filters.allModes')}</option>
              <option value="simplified">{t('create.modeSimplified')}</option>
              <option value="complete">{t('create.modeComplete')}</option>
            </select>

            <select
              aria-label={t('admin.sessionsTable.status')}
              value={sessionStatusFilter}
              onChange={(e) => {
                setSessionStatusFilter(e.target.value);
                setSessionsPage(1);
              }}
              className="h-9 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm cursor-pointer"
            >
              <option value="">{t('admin.filters.allStatuses')}</option>
              <option value="active">{t('admin.statusActive')}</option>
              <option value="expired">{t('admin.statusExpired')}</option>
            </select>

            {sessionsMeta && (
              <span className="text-xs font-mono text-[var(--color-text-secondary)] ml-auto">
                {t('admin.filters.totalCount', { count: sessionsMeta.totalItems })}
              </span>
            )}
          </div>

          <div className="rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] overflow-x-auto">
            <table className="w-full text-sm text-left border-collapse">
              <thead className="bg-[var(--color-bg-subtle)] text-xs uppercase text-[var(--color-text-secondary)]">
                <tr>
                  <th className="p-3">ID</th>
                  <th className="p-3">{t('admin.sessionsTable.title')}</th>
                  <th className="p-3">{t('admin.sessionsTable.mode')}</th>
                  <th className="p-3">{t('admin.sessionsTable.participants')}</th>
                  <th className="p-3">{t('admin.sessionsTable.roundsVotes')}</th>
                  <th className="p-3">{t('admin.sessionsTable.createdAt')}</th>
                  <th className="p-3">{t('admin.sessionsTable.lastActivity')}</th>
                  <th className="p-3">{t('admin.sessionsTable.status')}</th>
                  <th className="p-3 text-right">{t('admin.sessionsTable.actions')}</th>
                </tr>
              </thead>
              <tbody>
                {(sessionsQuery.data?.data ?? []).length === 0 ? (
                  <tr>
                    <td colSpan={9} className="p-6 text-center text-[var(--color-text-secondary)]">
                      {t('admin.emptySessions')}
                    </td>
                  </tr>
                ) : (
                  (sessionsQuery.data?.data ?? []).map((s) => (
                    <tr key={s.id} className="border-t border-[var(--color-border-default)]">
                      <td className="p-3 font-mono text-xs">#{s.id}</td>
                      <td className="p-3">
                        <div className="font-medium flex items-center gap-1.5">
                          <span>{s.title}</span>
                          {s.hasDescription && (
                            <FileText
                              className="w-3.5 h-3.5 text-[var(--color-text-secondary)] shrink-0"
                              aria-label={t('admin.sessionDetail.description')}
                            />
                          )}
                        </div>
                      </td>
                      <td className="p-3">
                        <div className="text-xs font-medium">{s.mode}</div>
                        <div className="text-[11px] font-mono text-[var(--color-text-secondary)]">
                          {s.deckType}
                        </div>
                      </td>
                      <td className="p-3">
                        <div className="font-mono font-semibold">{s.participantsCount}</div>
                        {s.onlineParticipantsCount > 0 && (
                          <div className="text-[11px] text-[var(--color-status-success)] font-medium">
                            {s.onlineParticipantsCount} {t('room.online').toLowerCase()}
                          </div>
                        )}
                      </td>
                      <td className="p-3 font-mono text-xs">
                        <div>
                          {s.roundsCount} {t('admin.sessionDetail.roundsShort').toLowerCase()}
                          {s.acceptedRoundsCount > 0 ? ` (${s.acceptedRoundsCount} ✓)` : ''}
                        </div>
                        <div className="text-[var(--color-text-secondary)]">
                          {s.votesCount} {t('admin.sessionDetail.votesShort').toLowerCase()}
                        </div>
                      </td>
                      <td className="p-3 font-mono text-xs">{formatShortDateTime(s.createdAt)}</td>
                      <td className="p-3 font-mono text-xs">
                        {formatShortDateTime(s.lastActivityAt)}
                      </td>
                      <td className="p-3">
                        <span
                          className={`px-2 py-0.5 rounded-full text-xs font-semibold ${
                            s.isExpired
                              ? 'bg-[var(--color-status-warning-bg)] text-[var(--color-status-warning)]'
                              : 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]'
                          }`}
                        >
                          {s.isExpired ? t('admin.statusExpired') : t('admin.statusActive')}
                        </span>
                      </td>
                      <td className="p-3 text-right">
                        <button
                          type="button"
                          onClick={() => setSelectedSessionId(s.id)}
                          className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] hover:bg-[var(--color-bg-subtle)] text-xs font-medium cursor-pointer"
                        >
                          <Eye className="w-3.5 h-3.5" aria-hidden="true" />
                          {t('admin.detailsCta')}
                        </button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {sessionsMeta && sessionsMeta.totalPages > 1 && (
            <div className="flex items-center justify-between text-xs text-[var(--color-text-secondary)]">
              <span>
                {t('admin.pagination.pageOf', {
                  page: sessionsMeta.page,
                  total: sessionsMeta.totalPages,
                })}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  disabled={sessionsPage <= 1}
                  onClick={() => setSessionsPage((p) => Math.max(1, p - 1))}
                  className="inline-flex items-center gap-1 px-3 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] disabled:opacity-40 cursor-pointer"
                >
                  <ChevronLeft className="w-3.5 h-3.5" aria-hidden="true" />
                  {t('admin.pagination.prev')}
                </button>
                <button
                  type="button"
                  disabled={!sessionsMeta.hasNext}
                  onClick={() => setSessionsPage((p) => p + 1)}
                  className="inline-flex items-center gap-1 px-3 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] disabled:opacity-40 cursor-pointer"
                >
                  {t('admin.pagination.next')}
                  <ChevronRight className="w-3.5 h-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>
          )}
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
                <th className="p-3">{t('admin.auditTable.time')}</th>
                <th className="p-3">{t('admin.auditTable.event')}</th>
                <th className="p-3">{t('admin.auditTable.role')}</th>
                <th className="p-3">{t('admin.auditTable.actor')}</th>
                <th className="p-3">{t('admin.auditTable.ip')}</th>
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
                    <td className="p-3 font-mono text-xs">{formatShortDateTime(a.createdAt)}</td>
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

      <SessionDetailModal
        sessionId={selectedSessionId}
        onClose={() => setSelectedSessionId(null)}
      />
    </div>
  );
}
