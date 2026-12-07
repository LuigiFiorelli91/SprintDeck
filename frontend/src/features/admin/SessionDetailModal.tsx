import { useQuery } from '@tanstack/react-query';
import {
  Calendar,
  CheckCircle2,
  Clock,
  Copy,
  Layers,
  ShieldAlert,
  Users,
  Vote,
} from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useAppContext } from '../../app/AppContext';
import { Modal } from '../../components/Modal';
import { apiGet } from '../../lib/apiClient';
import type { AdminSessionDetail, RoundStatus } from '../../types/api';

interface SessionDetailModalProps {
  sessionId: number | null;
  onClose: () => void;
}

function formatDateTime(raw: string): string {
  return raw.slice(0, 19).replace('T', ' ');
}

function roundStatusBadge(status: RoundStatus): string {
  switch (status) {
    case 'accepted':
      return 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]';
    case 'revealed':
      return 'bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]';
    default:
      return 'bg-[var(--color-status-warning-bg)] text-[var(--color-status-warning)]';
  }
}

export function SessionDetailModal({ sessionId, onClose }: SessionDetailModalProps) {
  const { t } = useTranslation();
  const { notify } = useAppContext();

  const detailQuery = useQuery({
    queryKey: ['adminSessionDetail', sessionId],
    queryFn: () => apiGet<AdminSessionDetail>(`/admin/sessions/${sessionId}`),
    enabled: sessionId !== null,
  });

  const data = detailQuery.data;

  const copyRoomLink = () => {
    if (!data) return;
    const base = import.meta.env.BASE_URL.replace(/\/$/, '');
    const url = `${window.location.origin}${base}/room/${data.session.sessionToken}`;
    void navigator.clipboard.writeText(url).then(() => {
      notify(t('common.copied'), 'success');
    });
  };

  return (
    <Modal
      open={sessionId !== null}
      onClose={onClose}
      size="xl"
      title={
        data
          ? `#${data.session.id} · ${data.session.title}`
          : t('admin.sessionDetail.titleFallback')
      }
    >
      {detailQuery.isLoading && (
        <div className="py-12 text-center text-sm text-[var(--color-text-secondary)]">
          {t('common.loading')}
        </div>
      )}

      {detailQuery.isError && (
        <div className="p-4 rounded-[var(--radius-md)] bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] text-sm">
          {t('common.errorGeneric')}
        </div>
      )}

      {data && (
        <div className="space-y-6">
          {/* Top badges & room link */}
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex flex-wrap items-center gap-2 text-xs">
              <span
                className={`px-2.5 py-1 rounded-full font-semibold ${
                  data.session.isExpired
                    ? 'bg-[var(--color-status-warning-bg)] text-[var(--color-status-warning)]'
                    : 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]'
                }`}
              >
                {data.session.isExpired ? t('admin.statusExpired') : t('admin.statusActive')}
              </span>
              <span className="px-2.5 py-1 rounded-full bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] font-medium">
                {data.session.mode === 'complete'
                  ? t('create.modeComplete')
                  : t('create.modeSimplified')}
              </span>
              <span className="px-2.5 py-1 rounded-full bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] font-mono">
                {data.session.deckType}
              </span>
            </div>

            <button
              type="button"
              onClick={copyRoomLink}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] hover:bg-[var(--color-bg-subtle)] text-xs font-medium cursor-pointer"
            >
              <Copy className="w-3.5 h-3.5" aria-hidden="true" />
              {t('room.copyLink')}
            </button>
          </div>

          {/* Description & Dates */}
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div className="lg:col-span-2 p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] space-y-2">
              <div className="text-xs font-semibold uppercase tracking-wide text-[var(--color-text-secondary)]">
                {t('admin.sessionDetail.description')}
              </div>
              {data.session.description ? (
                <p className="text-sm whitespace-pre-wrap text-[var(--color-text-primary)]">
                  {data.session.description}
                </p>
              ) : (
                <p className="text-sm italic text-[var(--color-text-secondary)]">
                  {t('admin.sessionDetail.noDescription')}
                </p>
              )}
              <div className="pt-2 border-t border-[var(--color-border-default)] flex flex-wrap gap-1.5 items-center">
                <span className="text-xs text-[var(--color-text-secondary)] mr-1">
                  {t('admin.sessionDetail.deckCards')}:
                </span>
                {data.session.deckConfig.cards.map((card) => (
                  <span
                    key={card}
                    className="px-1.5 py-0.5 rounded bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] font-mono text-[11px]"
                  >
                    {card === 'coffee' ? '☕' : card}
                  </span>
                ))}
              </div>
            </div>

            <div className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] space-y-2.5 text-xs">
              <div className="flex items-center justify-between gap-2">
                <span className="inline-flex items-center gap-1.5 text-[var(--color-text-secondary)]">
                  <Calendar className="w-3.5 h-3.5" aria-hidden="true" />
                  {t('admin.sessionsTable.createdAt')}
                </span>
                <span className="font-mono">{formatDateTime(data.session.createdAt)}</span>
              </div>
              <div className="flex items-center justify-between gap-2">
                <span className="inline-flex items-center gap-1.5 text-[var(--color-text-secondary)]">
                  <Clock className="w-3.5 h-3.5" aria-hidden="true" />
                  {t('admin.sessionsTable.lastActivity')}
                </span>
                <span className="font-mono">{formatDateTime(data.session.lastActivityAt)}</span>
              </div>
              <div className="flex items-center justify-between gap-2">
                <span className="inline-flex items-center gap-1.5 text-[var(--color-text-secondary)]">
                  <Clock className="w-3.5 h-3.5" aria-hidden="true" />
                  {t('admin.sessionDetail.expiresAt')}
                </span>
                <span className="font-mono">{formatDateTime(data.session.expiresAt)}</span>
              </div>
              <div className="pt-2 border-t border-[var(--color-border-default)] grid grid-cols-3 gap-2 text-center">
                <div className="p-2 rounded bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
                  <div className="text-[11px] text-[var(--color-text-secondary)]">
                    {t('admin.sessionsTable.participants')}
                  </div>
                  <div className="text-base font-mono font-bold">
                    {data.session.participantsCount}
                  </div>
                </div>
                <div className="p-2 rounded bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
                  <div className="text-[11px] text-[var(--color-text-secondary)]">
                    {t('admin.sessionDetail.roundsShort')}
                  </div>
                  <div className="text-base font-mono font-bold">{data.session.roundsCount}</div>
                </div>
                <div className="p-2 rounded bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
                  <div className="text-[11px] text-[var(--color-text-secondary)]">
                    {t('admin.sessionDetail.votesShort')}
                  </div>
                  <div className="text-base font-mono font-bold">{data.session.votesCount}</div>
                </div>
              </div>
            </div>
          </div>

          {/* Participants table */}
          <section className="space-y-2.5">
            <h3 className="text-sm font-semibold flex items-center gap-2">
              <Users className="w-4 h-4 text-[var(--color-brand-primary)]" aria-hidden="true" />
              {t('admin.sessionDetail.participantsTitle')} ({data.participants.length})
              {data.session.onlineParticipantsCount > 0 && (
                <span className="text-xs font-medium px-2 py-0.5 rounded-full bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]">
                  {data.session.onlineParticipantsCount} {t('room.online')}
                </span>
              )}
              {data.session.bannedParticipantsCount > 0 && (
                <span className="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)]">
                  <ShieldAlert className="w-3 h-3" aria-hidden="true" />
                  {data.session.bannedParticipantsCount} {t('admin.sessionDetail.banned')}
                </span>
              )}
            </h3>

            <div className="rounded-[var(--radius-lg)] border border-[var(--color-border-default)] overflow-x-auto">
              <table className="w-full text-xs text-left border-collapse">
                <thead className="bg-[var(--color-bg-subtle)] uppercase text-[var(--color-text-secondary)]">
                  <tr>
                    <th className="p-2.5">{t('admin.sessionDetail.participantName')}</th>
                    <th className="p-2.5">{t('admin.sessionDetail.role')}</th>
                    <th className="p-2.5">{t('admin.sessionDetail.ipAddress')}</th>
                    <th className="p-2.5">{t('admin.sessionDetail.votesCount')}</th>
                    <th className="p-2.5">{t('admin.sessionsTable.status')}</th>
                    <th className="p-2.5">{t('admin.sessionDetail.joinedAt')}</th>
                    <th className="p-2.5">{t('admin.sessionDetail.lastSeen')}</th>
                  </tr>
                </thead>
                <tbody>
                  {data.participants.length === 0 ? (
                    <tr>
                      <td
                        colSpan={7}
                        className="p-4 text-center text-[var(--color-text-secondary)]"
                      >
                        {t('admin.sessionDetail.emptyParticipants')}
                      </td>
                    </tr>
                  ) : (
                    data.participants.map((p) => (
                      <tr key={p.id} className="border-t border-[var(--color-border-default)]">
                        <td className="p-2.5 font-medium">
                          {p.displayName !== '' ? (
                            p.displayName
                          ) : (
                            <span className="italic text-[var(--color-text-secondary)]">
                              {t('admin.sessionDetail.unnamedParticipant')}
                            </span>
                          )}
                        </td>
                        <td className="p-2.5">
                          <span
                            className={`px-2 py-0.5 rounded-full font-medium ${
                              p.role === 'moderator'
                                ? 'bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]'
                                : 'bg-[var(--color-bg-subtle)] text-[var(--color-text-secondary)]'
                            }`}
                          >
                            {p.role === 'moderator'
                              ? t('admin.sessionDetail.roleModerator')
                              : t('admin.sessionDetail.roleParticipant')}
                          </span>
                        </td>
                        <td className="p-2.5 font-mono">{p.ipAddress ?? '—'}</td>
                        <td className="p-2.5 font-mono font-semibold">{p.votesCount}</td>
                        <td className="p-2.5">
                          {p.isBanned ? (
                            <span className="px-2 py-0.5 rounded-full bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] font-semibold">
                              {t('admin.sessionDetail.banned')}
                            </span>
                          ) : p.isOnline ? (
                            <span className="px-2 py-0.5 rounded-full bg-[var(--color-status-success-bg)] text-[var(--color-status-success)] font-semibold">
                              {t('room.online')}
                            </span>
                          ) : (
                            <span className="px-2 py-0.5 rounded-full bg-[var(--color-bg-subtle)] text-[var(--color-text-secondary)]">
                              {t('room.offline')}
                            </span>
                          )}
                        </td>
                        <td className="p-2.5 font-mono">{formatDateTime(p.createdAt)}</td>
                        <td className="p-2.5 font-mono">{formatDateTime(p.lastSeenAt)}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </section>

          {/* Saved Voting Rounds */}
          <section className="space-y-2.5">
            <h3 className="text-sm font-semibold flex items-center gap-2">
              <Layers className="w-4 h-4 text-[var(--color-brand-primary)]" aria-hidden="true" />
              {t('admin.sessionDetail.roundsTitle')} ({data.rounds.length})
              {data.session.mode === 'complete' && (
                <span className="text-xs font-normal text-[var(--color-text-secondary)]">
                  · {data.session.acceptedRoundsCount} {t('admin.sessionDetail.acceptedCount')}
                </span>
              )}
            </h3>

            {data.rounds.length === 0 ? (
              <p className="p-4 text-center text-xs text-[var(--color-text-secondary)] rounded-[var(--radius-lg)] border border-[var(--color-border-default)]">
                {t('admin.sessionDetail.emptyRounds')}
              </p>
            ) : (
              <div className="space-y-3">
                {data.rounds.map((r) => (
                  <div
                    key={r.id}
                    className="p-4 rounded-[var(--radius-lg)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] space-y-2.5"
                  >
                    <div className="flex flex-wrap items-start justify-between gap-2">
                      <div>
                        <div className="flex flex-wrap items-center gap-2">
                          <span className="font-mono text-xs text-[var(--color-text-secondary)]">
                            #{r.position}
                          </span>
                          <span className="font-semibold text-sm">{r.title}</span>
                          {data.session.activeRoundId === r.id && (
                            <span className="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]">
                              {t('admin.sessionDetail.activeRoundBadge')}
                            </span>
                          )}
                          <span
                            className={`px-2 py-0.5 rounded-full text-[11px] font-semibold ${roundStatusBadge(r.status)}`}
                          >
                            {t(`admin.sessionDetail.roundStatus.${r.status}`)}
                          </span>
                          <span className="inline-flex items-center gap-1 font-mono text-[11px] text-[var(--color-text-secondary)]">
                            <Clock className="w-3 h-3" aria-hidden="true" />
                            {formatDateTime(r.updatedAt)}
                          </span>
                        </div>
                        {r.description && (
                          <p className="text-xs text-[var(--color-text-secondary)] mt-1 whitespace-pre-wrap">
                            {r.description}
                          </p>
                        )}
                      </div>

                      <div className="flex flex-wrap items-center gap-2 text-xs">
                        <span className="inline-flex items-center gap-1 px-2 py-1 rounded bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] font-mono">
                          <Vote className="w-3 h-3" aria-hidden="true" />
                          {r.votesCount}
                        </span>
                        {r.acceptedVote !== null && (
                          <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-[var(--color-status-success-bg)] text-[var(--color-status-success)] font-mono font-bold">
                            <CheckCircle2 className="w-3.5 h-3.5" aria-hidden="true" />
                            {t('room.stats.accepted')}:{' '}
                            {r.acceptedVote === 'coffee' ? '☕' : r.acceptedVote}
                          </span>
                        )}
                      </div>
                    </div>

                    {r.statistics && (
                      <div className="flex flex-wrap gap-3 text-xs text-[var(--color-text-secondary)]">
                        {r.statistics.average !== null && (
                          <span>
                            {t('room.stats.average')}:{' '}
                            <strong className="font-mono text-[var(--color-text-primary)]">
                              {r.statistics.average}
                            </strong>
                          </span>
                        )}
                        {r.statistics.nearestDeckValue !== null && (
                          <span>
                            {t('room.stats.nearest')}:{' '}
                            <strong className="font-mono text-[var(--color-text-primary)]">
                              {r.statistics.nearestDeckValue}
                            </strong>
                          </span>
                        )}
                        {r.statistics.mode.length > 0 && (
                          <span>
                            {t('room.stats.mode')}:{' '}
                            <strong className="font-mono text-[var(--color-text-primary)]">
                              {r.statistics.mode.map((m) => (m === 'coffee' ? '☕' : m)).join(', ')}
                            </strong>
                          </span>
                        )}
                      </div>
                    )}

                    {r.votes.length > 0 && (
                      <div className="pt-2 border-t border-[var(--color-border-default)] flex flex-wrap gap-1.5">
                        {r.votes.map((v) => (
                          <span
                            key={`${r.id}-${v.participantId}`}
                            className="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] text-xs"
                          >
                            <span className="text-[var(--color-text-secondary)]">
                              {v.displayName !== '' ? v.displayName : `#${v.participantId}`}
                            </span>
                            <strong className="font-mono text-[var(--color-brand-primary)]">
                              {v.cardValue === 'coffee' ? '☕' : v.cardValue}
                            </strong>
                          </span>
                        ))}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </section>
        </div>
      )}
    </Modal>
  );
}
