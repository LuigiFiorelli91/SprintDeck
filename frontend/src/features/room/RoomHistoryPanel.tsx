import { CheckCircle2, ChevronDown, Clock, History, Maximize2, Vote } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Modal } from '../../components/Modal';
import type { RoundSummary, SessionMode } from '../../types/api';

interface RoomHistoryPanelProps {
  rounds: RoundSummary[];
  mode: SessionMode;
  modalOpen: boolean;
  onOpenModal: () => void;
  onCloseModal: () => void;
}

function formatCard(card: string): string {
  return card === 'coffee' ? '☕' : card;
}

function formatShortTime(iso: string | null): string {
  if (!iso) return '';
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function getRoundHeadlineMetric(round: RoundSummary): string | null {
  if (round.acceptedVote !== null) {
    return formatCard(round.acceptedVote);
  }
  if (round.statistics?.nearestDeckValue) {
    return formatCard(round.statistics.nearestDeckValue);
  }
  if (round.statistics?.average !== null && round.statistics?.average !== undefined) {
    return String(round.statistics.average);
  }
  if (round.statistics && round.statistics.mode.length > 0) {
    return round.statistics.mode.map(formatCard).join('/');
  }
  return null;
}

export function RoomHistoryPanel({
  rounds,
  mode,
  modalOpen,
  onOpenModal,
  onCloseModal,
}: RoomHistoryPanelProps) {
  const { t } = useTranslation();
  const [expanded, setExpanded] = useState(false);
  const [expandedRoundId, setExpandedRoundId] = useState<number | null>(null);

  if (rounds.length === 0) {
    return null;
  }

  return (
    <>
      {/* Compact collapsible sidebar card (collapsed by default to keep focus on the active game) */}
      <div className="rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] overflow-hidden">
        <button
          type="button"
          onClick={() => setExpanded((v) => !v)}
          aria-expanded={expanded}
          className="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-left text-xs font-semibold hover:bg-[var(--color-bg-subtle)] transition-colors cursor-pointer"
        >
          <span className="inline-flex items-center gap-1.5 min-w-0">
            <History
              className="w-3.5 h-3.5 shrink-0 text-[var(--color-brand-primary)]"
              aria-hidden="true"
            />
            <span className="truncate">{t('room.history.title')}</span>
            <span className="px-1.5 py-0.2 rounded-full bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)] font-mono text-[11px]">
              {rounds.length}
            </span>
          </span>
          <ChevronDown
            className={`w-3.5 h-3.5 shrink-0 text-[var(--color-text-secondary)] transition-transform duration-150 ${
              expanded ? 'rotate-180' : ''
            }`}
            aria-hidden="true"
          />
        </button>

        {expanded && (
          <div className="border-t border-[var(--color-border-default)]">
            <ul className="max-h-64 overflow-y-auto divide-y divide-[var(--color-border-default)] list-none p-0 m-0">
              {rounds.map((r) => {
                const isRowOpen = expandedRoundId === r.id;
                const metric = getRoundHeadlineMetric(r);
                const shortTime = formatShortTime(r.completedAt);
                return (
                  <li key={r.id} className="text-xs">
                    <button
                      type="button"
                      onClick={() => setExpandedRoundId(isRowOpen ? null : r.id)}
                      aria-expanded={isRowOpen}
                      className="w-full flex items-center justify-between gap-2 px-3.5 py-2 hover:bg-[var(--color-bg-subtle)] transition-colors cursor-pointer text-left"
                    >
                      <span className="min-w-0 truncate">
                        <span className="font-mono text-[var(--color-text-secondary)] mr-1">
                          #{r.position}
                        </span>
                        <span className="font-medium">
                          {mode === 'complete' ? r.title : shortTime || r.title}
                        </span>
                      </span>
                      <span className="inline-flex items-center gap-1.5 shrink-0">
                        {metric !== null && (
                          <span
                            className={`px-1.5 py-0.5 rounded font-mono font-bold text-[11px] ${
                              r.acceptedVote !== null
                                ? 'bg-[var(--color-status-success-bg)] text-[var(--color-status-success)]'
                                : 'bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]'
                            }`}
                          >
                            {metric}
                          </span>
                        )}
                        <span className="font-mono text-[11px] text-[var(--color-text-secondary)]">
                          {r.votesCount}
                        </span>
                      </span>
                    </button>

                    {isRowOpen && (
                      <div className="px-3.5 pb-2.5 pt-1 bg-[var(--color-bg-subtle)]/60 space-y-1.5">
                        {r.statistics && (
                          <div className="flex flex-wrap gap-x-2.5 gap-y-0.5 text-[11px] text-[var(--color-text-secondary)]">
                            {r.statistics.average !== null && (
                              <span>
                                {t('room.stats.average')}:{' '}
                                <strong className="font-mono text-[var(--color-text-primary)]">
                                  {r.statistics.average}
                                </strong>
                              </span>
                            )}
                            {r.statistics.mode.length > 0 && (
                              <span>
                                {t('room.stats.mode')}:{' '}
                                <strong className="font-mono text-[var(--color-text-primary)]">
                                  {r.statistics.mode.map(formatCard).join(', ')}
                                </strong>
                              </span>
                            )}
                          </div>
                        )}
                        {r.votes.length > 0 && (
                          <div className="flex flex-wrap gap-1">
                            {r.votes.map((v) => (
                              <span
                                key={`${r.id}-${v.participantId}`}
                                className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] text-[11px]"
                              >
                                <span className="text-[var(--color-text-secondary)] max-w-[90px] truncate">
                                  {v.displayName}
                                </span>
                                <strong className="font-mono text-[var(--color-brand-primary)]">
                                  {formatCard(v.cardValue)}
                                </strong>
                              </span>
                            ))}
                          </div>
                        )}
                      </div>
                    )}
                  </li>
                );
              })}
            </ul>

            <div className="px-3 py-2 border-t border-[var(--color-border-default)] bg-[var(--color-bg-subtle)]/50">
              <button
                type="button"
                onClick={onOpenModal}
                className="w-full inline-flex items-center justify-center gap-1.5 py-1 text-[11px] font-medium text-[var(--color-brand-primary)] hover:underline cursor-pointer"
              >
                <Maximize2 className="w-3 h-3" aria-hidden="true" />
                {t('room.history.openModal')}
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Full History Modal (opened from toolbar button or sidebar "Open full history") */}
      <Modal
        open={modalOpen}
        onClose={onCloseModal}
        title={`${t('room.history.title')} (${rounds.length})`}
        size="lg"
      >
        <div className="space-y-3">
          {rounds.map((r) => {
            const shortTime = formatShortTime(r.completedAt);
            return (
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
                      {shortTime && (
                        <span className="inline-flex items-center gap-1 text-[11px] font-mono text-[var(--color-text-secondary)]">
                          <Clock className="w-3 h-3" aria-hidden="true" />
                          {shortTime}
                        </span>
                      )}
                    </div>
                    {r.description && (
                      <p className="text-xs text-[var(--color-text-secondary)] mt-1 whitespace-pre-wrap">
                        {r.description}
                      </p>
                    )}
                  </div>

                  <div className="flex flex-wrap items-center gap-2 text-xs">
                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] font-mono">
                      <Vote className="w-3 h-3" aria-hidden="true" />
                      {r.votesCount}
                    </span>
                    {r.acceptedVote !== null && (
                      <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[var(--color-status-success-bg)] text-[var(--color-status-success)] font-mono font-bold">
                        <CheckCircle2 className="w-3.5 h-3.5" aria-hidden="true" />
                        {formatCard(r.acceptedVote)}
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
                        <strong className="font-mono text-[var(--color-brand-primary)]">
                          {formatCard(r.statistics.nearestDeckValue)}
                        </strong>
                      </span>
                    )}
                    {r.statistics.mode.length > 0 && (
                      <span>
                        {t('room.stats.mode')}:{' '}
                        <strong className="font-mono text-[var(--color-text-primary)]">
                          {r.statistics.mode.map(formatCard).join(', ')}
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
                        <span className="text-[var(--color-text-secondary)]">{v.displayName}</span>
                        <strong className="font-mono text-[var(--color-brand-primary)]">
                          {formatCard(v.cardValue)}
                        </strong>
                      </span>
                    ))}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      </Modal>
    </>
  );
}
