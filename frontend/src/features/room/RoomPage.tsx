import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  AlertCircle,
  Check,
  CheckCircle2,
  Copy,
  Download,
  Eye,
  History,
  Plus,
  RotateCcw,
  UserX,
} from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Link, useParams } from 'react-router-dom';
import { useAppContext } from '../../app/AppContext';
import { Modal } from '../../components/Modal';
import { ApiError, apiGet, apiMutate, downloadRoomExport } from '../../lib/apiClient';
import { loadSavedDisplayName, saveDisplayName } from '../../lib/storage';
import type { Participant, RoomState } from '../../types/api';
import { PokerCard } from './PokerCard';
import { RoomHistoryPanel } from './RoomHistoryPanel';
import { useRoomRealtime } from './useRoomRealtime';

const AVATAR_PALETTE = [
  'bg-indigo-600 text-white',
  'bg-teal-600 text-white',
  'bg-sky-600 text-white',
  'bg-amber-600 text-white',
  'bg-emerald-600 text-white',
  'bg-rose-600 text-white',
] as const;

function getParticipantInitials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return '?';
  if (parts.length === 1) return parts[0]!.slice(0, 2).toUpperCase();
  return `${parts[0]![0] ?? ''}${parts[parts.length - 1]![0] ?? ''}`.toUpperCase();
}

function getAvatarTone(id: number): string {
  return AVATAR_PALETTE[Math.abs(id) % AVATAR_PALETTE.length] ?? AVATAR_PALETTE[0];
}

export function RoomPage() {
  const { sessionToken = '' } = useParams();
  const { t } = useTranslation();
  const { notify } = useAppContext();
  const queryClient = useQueryClient();

  const [joinName, setJoinName] = useState(() => loadSavedDisplayName());
  const [selectedAcceptVote, setSelectedAcceptVote] = useState('');
  const [banTarget, setBanTarget] = useState<Participant | null>(null);
  const [addRoundOpen, setAddRoundOpen] = useState(false);
  const [newRoundTitle, setNewRoundTitle] = useState('');
  const [newRoundDesc, setNewRoundDesc] = useState('');
  const [resetNonce, setResetNonce] = useState(0);
  const [realtimeActive, setRealtimeActive] = useState(false);
  const [historyModalOpen, setHistoryModalOpen] = useState(false);

  const stateQuery = useQuery({
    queryKey: ['roomState', sessionToken],
    queryFn: () =>
      apiGet<RoomState>(`/sessions/${sessionToken}/state`, {
        includeRoomToken: true,
        sessionToken,
      }),
    enabled: Boolean(sessionToken),
    refetchInterval: (query) => {
      if (
        query.state.error instanceof ApiError &&
        [403, 404, 410].includes(query.state.error.status)
      ) {
        return false;
      }
      if (realtimeActive) {
        return 60_000;
      }
      const sec = query.state.data?.session.pollingIntervalSeconds ?? 3;
      return sec * 1000;
    },
    refetchIntervalInBackground: false,
    retry: (failureCount, err) => {
      if (err instanceof ApiError && [403, 404, 410].includes(err.status)) return false;
      return failureCount < 2;
    },
  });

  const room = stateQuery.data;
  const activeRound = room?.activeRound ?? null;
  const isModerator = room?.me.role === 'moderator';

  const isTerminalRoomError =
    stateQuery.error instanceof ApiError && [403, 404, 410].includes(stateQuery.error.status);

  const { isRealtimeConnected } = useRoomRealtime({
    sessionToken,
    enabled: Boolean(sessionToken && room && !isTerminalRoomError),
    offlineTimeoutSeconds: room?.session.offlineTimeoutSeconds ?? 15,
  });

  useEffect(() => {
    setRealtimeActive(isRealtimeConnected);
  }, [isRealtimeConnected]);

  useEffect(() => {
    if (room?.session.title) {
      document.title = `${room.session.title} · ${t('brand.name')} — ${t('brand.subtitle')}`;
    }
  }, [room?.session.title, t]);

  useEffect(() => {
    if (activeRound?.status === 'revealed') {
      const suggested =
        activeRound.statistics?.nearestDeckValue ??
        activeRound.statistics?.mode[0] ??
        room?.session.deck.cards[0] ??
        '';
      setSelectedAcceptVote(suggested);
    }
  }, [activeRound?.id, activeRound?.status, activeRound?.statistics, room?.session.deck.cards]);

  const syncState = (next: RoomState) => {
    queryClient.setQueryData(['roomState', sessionToken], next);
  };

  const joinMutation = useMutation({
    mutationFn: (displayName: string) =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/join`,
        'POST',
        { displayName },
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: (next) => {
      saveDisplayName(joinName.trim());
      syncState(next);
    },
    onError: (err) =>
      notify(err instanceof Error ? err.message : t('common.errorGeneric'), 'error'),
  });

  const voteMutation = useMutation({
    mutationFn: (cardValue: string) =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds/${activeRound?.id}/vote`,
        'PUT',
        { cardValue },
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: syncState,
    onError: (err) =>
      notify(err instanceof Error ? err.message : t('common.errorGeneric'), 'error'),
  });

  const revealMutation = useMutation({
    mutationFn: () =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds/${activeRound?.id}/reveal`,
        'POST',
        undefined,
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: syncState,
  });

  const resetMutation = useMutation({
    mutationFn: () =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds/${activeRound?.id}/reset`,
        'POST',
        undefined,
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: (next) => {
      setResetNonce((n) => n + 1);
      syncState(next);
    },
  });

  const acceptMutation = useMutation({
    mutationFn: (acceptedVote: string) =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds/${activeRound?.id}/accept`,
        'POST',
        { acceptedVote },
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: syncState,
  });

  const activateRoundMutation = useMutation({
    mutationFn: (roundId: number) =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds/${roundId}/activate`,
        'POST',
        undefined,
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: syncState,
  });

  const addRoundMutation = useMutation({
    mutationFn: () =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/rounds`,
        'POST',
        { title: newRoundTitle.trim(), description: newRoundDesc.trim() },
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: (next) => {
      syncState(next);
      setNewRoundTitle('');
      setNewRoundDesc('');
      setAddRoundOpen(false);
    },
  });

  const banMutation = useMutation({
    mutationFn: (participantId: number) =>
      apiMutate<RoomState>(
        `/sessions/${sessionToken}/participants/${participantId}/ban`,
        'POST',
        undefined,
        { includeRoomToken: true, sessionToken },
      ),
    onSuccess: (next) => {
      syncState(next);
      setBanTarget(null);
    },
  });

  const handleCopyLink = async () => {
    try {
      await navigator.clipboard.writeText(window.location.href);
      notify(t('common.copied'), 'success');
    } catch {
      notify(window.location.href, 'info');
    }
  };

  const handleExport = async (format: 'csv' | 'json') => {
    try {
      await downloadRoomExport(sessionToken, format);
    } catch {
      notify(t('common.errorGeneric'), 'error');
    }
  };

  if (stateQuery.isLoading) {
    return (
      <div className="max-w-5xl mx-auto p-8 text-center text-sm text-[var(--color-text-secondary)]">
        {t('common.loading')}
      </div>
    );
  }

  if (stateQuery.error instanceof ApiError) {
    if (stateQuery.error.status === 410) {
      return (
        <div className="max-w-md mx-auto my-16 p-8 text-center rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-4">
          <h1 className="text-xl font-bold">{t('room.expiredTitle')}</h1>
          <p className="text-sm text-[var(--color-text-secondary)]">{t('room.expiredDesc')}</p>
          <Link
            to="/create"
            className="inline-block px-5 py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-semibold text-sm no-underline"
          >
            {t('home.createCta')}
          </Link>
        </div>
      );
    }
    if (stateQuery.error.status === 403 && stateQuery.error.code === 'PARTICIPANT_BANNED') {
      return (
        <div className="max-w-md mx-auto my-16 p-8 text-center rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-status-danger)] space-y-4">
          <h1 className="text-xl font-bold text-[var(--color-status-danger)]">
            {t('room.bannedTitle')}
          </h1>
          <p className="text-sm text-[var(--color-text-secondary)]">{t('room.bannedDesc')}</p>
          <Link
            to="/"
            className="inline-block px-5 py-2.5 rounded-[var(--radius-md)] border border-[var(--color-border-default)] text-sm no-underline"
          >
            {t('common.backHome')}
          </Link>
        </div>
      );
    }
    if (stateQuery.error.status === 404) {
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
  }

  if (!room) {
    return null;
  }

  const currentRoundIdx = room.rounds.findIndex((r) => r.id === activeRound?.id);
  const prevRound = currentRoundIdx > 0 ? room.rounds[currentRoundIdx - 1] : null;
  const nextRound =
    currentRoundIdx >= 0 && currentRoundIdx < room.rounds.length - 1
      ? room.rounds[currentRoundIdx + 1]
      : null;

  const isRevealed = activeRound?.status === 'revealed' || activeRound?.status === 'accepted';
  const votedParticipants = room.participants.filter((p) => p.hasVoted);
  const historyRounds = room.rounds
    .filter(
      (r) =>
        r.id !== activeRound?.id &&
        r.status !== 'voting' &&
        (r.votesCount > 0 || r.acceptedVote !== null),
    )
    .slice()
    .reverse();

  const handleJoinSubmit = (e: FormEvent) => {
    e.preventDefault();
    if (!joinName.trim()) return;
    joinMutation.mutate(joinName.trim());
  };

  return (
    <div className="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 anim-page-enter">
      {stateQuery.isError && (
        <div className="mb-4 p-3 rounded-[var(--radius-md)] bg-[var(--color-status-warning-bg)] text-[var(--color-status-warning)] text-sm flex items-center gap-2">
          <AlertCircle className="w-4 h-4 shrink-0" aria-hidden="true" />
          {t('room.reconnecting')}
        </div>
      )}

      {/* Room Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-[var(--color-border-default)]">
        <div>
          <h1 className="text-xl font-bold tracking-tight flex items-center gap-2">
            {room.session.title}
            <span className="text-xs font-medium px-2.5 py-0.5 rounded-full bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]">
              {room.session.mode === 'complete'
                ? t('create.modeComplete')
                : t('create.modeSimplified')}
            </span>
          </h1>
          {room.session.description && (
            <p className="text-sm text-[var(--color-text-secondary)] mt-0.5">
              {room.session.description}
            </p>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => void handleCopyLink()}
            className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
          >
            <Copy className="w-3.5 h-3.5" aria-hidden="true" />
            {t('room.copyLink')}
          </button>

          {historyRounds.length > 0 && room.me.joined && (
            <button
              type="button"
              onClick={() => setHistoryModalOpen(true)}
              className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
            >
              <History
                className="w-3.5 h-3.5 text-[var(--color-brand-primary)]"
                aria-hidden="true"
              />
              {t('room.history.button', { count: historyRounds.length })}
            </button>
          )}

          {room.session.mode === 'complete' && room.me.joined && (
            <>
              <button
                type="button"
                onClick={() => void handleExport('csv')}
                className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" aria-hidden="true" />
                {t('room.exportCsv')}
              </button>
              <button
                type="button"
                onClick={() => void handleExport('json')}
                className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" aria-hidden="true" />
                {t('room.exportJson')}
              </button>
            </>
          )}
        </div>
      </div>

      {/* Main 2-column layout: Stage + Right Participants Sidebar */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-9 space-y-5">
          {/* Complete Mode Rounds Navigator */}
          {room.session.mode === 'complete' && room.rounds.length > 0 && (
            <section className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] flex flex-wrap items-center justify-between gap-3">
              <div className="flex flex-wrap gap-2">
                {room.rounds.map((r) => {
                  const isActive = r.id === activeRound?.id;
                  const isAcc = r.status === 'accepted';
                  return (
                    <button
                      key={r.id}
                      type="button"
                      disabled={!isModerator}
                      onClick={() => isModerator && activateRoundMutation.mutate(r.id)}
                      className={`px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-150 anim-pop-in ${
                        isActive
                          ? 'bg-[var(--color-brand-subtle)] border-[var(--color-brand-primary)] text-[var(--color-brand-primary)] font-semibold shadow-sm'
                          : isAcc
                            ? 'bg-[var(--color-status-success-bg)] border-[var(--color-status-success)] text-[var(--color-status-success)]'
                            : 'bg-[var(--color-bg-subtle)] border-[var(--color-border-default)] text-[var(--color-text-secondary)]'
                      } ${isModerator ? 'cursor-pointer active:scale-95' : 'cursor-default'}`}
                    >
                      #{r.position} {r.title}
                      {r.acceptedVote ? ` · ${r.acceptedVote}` : ''}
                    </button>
                  );
                })}
              </div>

              {isModerator && (
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    disabled={!prevRound}
                    onClick={() => prevRound && activateRoundMutation.mutate(prevRound.id)}
                    className="px-2.5 py-1.5 text-xs rounded-[var(--radius-md)] border border-[var(--color-border-default)] disabled:opacity-40 cursor-pointer"
                  >
                    {t('room.prevRound')}
                  </button>
                  <button
                    type="button"
                    disabled={!nextRound}
                    onClick={() => nextRound && activateRoundMutation.mutate(nextRound.id)}
                    className="px-2.5 py-1.5 text-xs rounded-[var(--radius-md)] border border-[var(--color-border-default)] disabled:opacity-40 cursor-pointer"
                  >
                    {t('room.nextRound')}
                  </button>
                  <button
                    type="button"
                    onClick={() => setAddRoundOpen(true)}
                    className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white cursor-pointer"
                  >
                    <Plus className="w-3.5 h-3.5" aria-hidden="true" />
                    {t('room.addRound')}
                  </button>
                </div>
              )}
            </section>
          )}

          {/* Poker Table Area */}
          <section
            key={`${activeRound?.id ?? 'none'}-${resetNonce}`}
            aria-live="polite"
            className="p-6 rounded-[var(--radius-xl)] bg-[var(--color-bg-subtle)] border border-dashed border-[var(--color-border-strong)] min-h-[260px] flex flex-col items-center justify-center gap-5 anim-round-enter"
          >
            {activeRound && (
              <div className="text-center max-w-xl">
                <h2 className="text-lg font-bold">
                  {room.session.mode === 'complete' ? `#${activeRound.position} ` : ''}
                  {activeRound.title}
                </h2>
                {activeRound.description && (
                  <p className="text-sm text-[var(--color-text-secondary)] mt-1">
                    {activeRound.description}
                  </p>
                )}
              </div>
            )}

            {votedParticipants.length === 0 ? (
              <p className="text-sm text-[var(--color-text-secondary)] anim-fade-slide-up">
                {t('room.waitingVotes')}
              </p>
            ) : (
              <div className="flex flex-wrap justify-center gap-4">
                {votedParticipants.map((p, idx) => (
                  <div
                    key={`${activeRound?.id ?? 0}-${p.id}`}
                    className="flex flex-col items-center gap-1.5 anim-card-deal-in"
                  >
                    <PokerCard
                      value={isRevealed ? p.vote : null}
                      deckType={room.session.deck.type}
                      faceDown={!isRevealed}
                      flippable
                      flipDelayMs={Math.min(idx * 30, 180)}
                      size="md"
                    />
                    <span className="text-xs font-medium text-[var(--color-text-primary)]">
                      {p.displayName}
                    </span>
                  </div>
                ))}
              </div>
            )}

            {!isRevealed && votedParticipants.length > 0 && (
              <p className="text-xs text-[var(--color-text-secondary)]">{t('room.cardsCovered')}</p>
            )}

            {/* Moderator Controls */}
            {isModerator && activeRound && (
              <div className="flex flex-wrap items-center justify-center gap-2.5 pt-2">
                {activeRound.status === 'voting' && (
                  <button
                    type="button"
                    onClick={() => revealMutation.mutate()}
                    disabled={revealMutation.isPending}
                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] hover:bg-[var(--color-brand-primary-hover)] text-white text-sm font-semibold cursor-pointer transition-all duration-150 active:scale-[0.98]"
                  >
                    <Eye className="w-4 h-4" aria-hidden="true" />
                    {t('room.revealCards')}
                  </button>
                )}

                <button
                  type="button"
                  onClick={() => resetMutation.mutate()}
                  disabled={resetMutation.isPending}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-[var(--radius-md)] border border-[var(--color-border-strong)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] text-sm font-medium cursor-pointer transition-all duration-150 active:scale-[0.98]"
                >
                  <RotateCcw className="w-4 h-4" aria-hidden="true" />
                  {activeRound.status === 'accepted' ? t('room.reopenRound') : t('room.resetRound')}
                </button>

                {room.session.mode === 'complete' && activeRound.status === 'revealed' && (
                  <div className="inline-flex items-center gap-2 anim-fade-slide-up">
                    <select
                      aria-label={t('room.acceptVote')}
                      value={selectedAcceptVote}
                      onChange={(e) => setSelectedAcceptVote(e.target.value)}
                      className="h-9 px-2.5 rounded-[var(--radius-md)] border border-[var(--color-border-strong)] bg-[var(--color-bg-surface)] font-mono text-sm font-bold"
                    >
                      {room.session.deck.cards.map((c) => (
                        <option key={c} value={c}>
                          {c === 'coffee' ? '☕' : c}
                        </option>
                      ))}
                    </select>
                    <button
                      type="button"
                      onClick={() => acceptMutation.mutate(selectedAcceptVote)}
                      disabled={acceptMutation.isPending || !selectedAcceptVote}
                      className="inline-flex items-center gap-1.5 px-4 py-2 rounded-[var(--radius-md)] bg-[var(--color-status-success)] text-white text-sm font-semibold cursor-pointer transition-all duration-150 active:scale-[0.98]"
                    >
                      <CheckCircle2 className="w-4 h-4" aria-hidden="true" />
                      {t('room.acceptVote')}
                    </button>
                  </div>
                )}
              </div>
            )}
          </section>

          {/* Statistics & Discreet Advice */}
          {isRevealed && activeRound?.statistics && (
            <section
              key={`stats-${activeRound.id}-${activeRound.status}`}
              style={{ animationDelay: '90ms' }}
              className={`p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-4 anim-fade-slide-up ${
                activeRound.statistics.adviceCode === 'UNANIMOUS_CONSENSUS' ||
                activeRound.status === 'accepted'
                  ? 'anim-consensus-glow border-[var(--color-status-success)]/50'
                  : ''
              }`}
            >
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                {activeRound.statistics.average !== null && (
                  <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] text-center">
                    <div className="text-xs text-[var(--color-text-secondary)]">
                      {t('room.stats.average')}
                    </div>
                    <div className="text-2xl font-mono font-bold mt-1">
                      {activeRound.statistics.average}
                    </div>
                  </div>
                )}
                {activeRound.statistics.nearestDeckValue !== null && (
                  <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] text-center">
                    <div className="text-xs text-[var(--color-text-secondary)]">
                      {t('room.stats.nearest')}
                    </div>
                    <div className="text-2xl font-mono font-bold mt-1 text-[var(--color-brand-primary)]">
                      {activeRound.statistics.nearestDeckValue}
                    </div>
                  </div>
                )}
                <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] text-center">
                  <div className="text-xs text-[var(--color-text-secondary)]">
                    {t('room.stats.mode')}
                  </div>
                  <div className="text-xl font-mono font-bold mt-1">
                    {activeRound.statistics.mode.length > 0
                      ? activeRound.statistics.mode
                          .map((m) => (m === 'coffee' ? '☕' : m))
                          .join(', ')
                      : '—'}
                  </div>
                </div>
                {activeRound.acceptedVote && (
                  <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-status-success-bg)] text-center anim-pop-in">
                    <div className="text-xs text-[var(--color-status-success)] font-medium">
                      {t('room.stats.accepted')}
                    </div>
                    <div className="text-2xl font-mono font-bold mt-1 text-[var(--color-status-success)]">
                      {activeRound.acceptedVote === 'coffee' ? '☕' : activeRound.acceptedVote}
                    </div>
                  </div>
                )}
              </div>

              {activeRound.statistics.adviceCode !== 'UNANIMOUS_CONSENSUS' &&
                activeRound.statistics.adviceCode !== 'CLOSE_CONSENSUS' && (
                  <div className="p-3.5 rounded-[var(--radius-md)] bg-[var(--color-status-warning-bg)] border border-[var(--color-status-warning)]/40 text-sm anim-fade-slide-up">
                    <strong className="text-[var(--color-status-warning)]">
                      {t('room.advice.label')}:{' '}
                    </strong>
                    <span>{t(`room.advice.${activeRound.statistics.adviceCode}`)}</span>
                  </div>
                )}
            </section>
          )}

          {/* Player's Card Hand */}
          {room.me.joined && activeRound && (
            <section className="p-5 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)]">
              <div className="text-xs font-medium text-[var(--color-text-secondary)] text-center mb-3">
                {t('room.yourHand')}
              </div>
              <div className="flex flex-wrap justify-center gap-2.5">
                {room.session.deck.cards.map((card) => (
                  <PokerCard
                    key={card}
                    value={card}
                    deckType={room.session.deck.type}
                    size="sm"
                    selected={room.me.myVote === card}
                    disabled={activeRound.status !== 'voting' || voteMutation.isPending}
                    onClick={() => voteMutation.mutate(card)}
                  />
                ))}
              </div>
            </section>
          )}
        </div>

        {/* Right Participants & Compact History Sidebar */}
        <aside className="lg:col-span-3 space-y-4">
          <div className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="font-semibold text-sm">
                {t('room.participants')} ({room.participants.length})
              </h2>
              <span className="text-xs font-mono text-[var(--color-text-secondary)]">
                {t('room.syncLabel', { seconds: room.session.pollingIntervalSeconds })}
              </span>
            </div>

            <ul className="space-y-2 list-none p-0 m-0">
              {room.participants.map((p, idx) => (
                <li
                  key={p.id}
                  style={{ animationDelay: `${Math.min(idx * 25, 125)}ms` }}
                  className={`flex items-center justify-between gap-2 px-3 py-2 rounded-[var(--radius-md)] border border-[var(--color-border-default)] text-sm transition-opacity duration-200 anim-participant-enter ${
                    p.isOnline ? '' : 'opacity-60'
                  }`}
                >
                  <div className="flex items-center gap-2 min-w-0">
                    <span className="relative inline-flex items-center justify-center shrink-0">
                      <span
                        aria-hidden="true"
                        className={`inline-grid place-items-center w-6 h-6 rounded-full text-[10px] font-bold tracking-tight ${getAvatarTone(p.id)}`}
                      >
                        {getParticipantInitials(p.displayName)}
                      </span>
                      <span
                        className={`absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full border-2 border-[var(--color-bg-surface)] ${
                          p.isOnline ? 'bg-[var(--color-status-success)]' : 'bg-slate-400'
                        }`}
                        title={p.isOnline ? t('room.online') : t('room.offline')}
                      >
                        {p.isOnline && (
                          <span
                            aria-hidden="true"
                            className="absolute inset-0 rounded-full bg-[var(--color-status-success)] anim-online-pulse"
                          />
                        )}
                      </span>
                    </span>
                    <span className="truncate font-medium">{p.displayName}</span>
                    {p.role === 'moderator' && (
                      <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]">
                        {t('room.moderatorBadge')}
                      </span>
                    )}
                  </div>

                  <div className="flex items-center gap-2 shrink-0">
                    {p.hasVoted ? (
                      <span
                        key={`voted-${activeRound?.id ?? 0}-${p.id}-${isRevealed ? 'rev' : 'cov'}`}
                        className="inline-flex items-center gap-1 text-xs font-mono font-bold text-[var(--color-status-success)] anim-pop-in"
                      >
                        <Check className="w-3.5 h-3.5" aria-hidden="true" />
                        {isRevealed && p.vote ? (p.vote === 'coffee' ? '☕' : p.vote) : ''}
                      </span>
                    ) : (
                      <span className="text-xs text-[var(--color-text-muted)]">—</span>
                    )}

                    {isModerator && p.id !== room.me.participantId && (
                      <button
                        type="button"
                        onClick={() => setBanTarget(p)}
                        aria-label={`${t('room.ban')} ${p.displayName}`}
                        className="p-1 text-[var(--color-status-danger)] hover:bg-[var(--color-status-danger-bg)] rounded cursor-pointer transition-colors"
                      >
                        <UserX className="w-3.5 h-3.5" aria-hidden="true" />
                      </button>
                    )}
                  </div>
                </li>
              ))}
            </ul>
          </div>

          {room.me.joined && (
            <RoomHistoryPanel
              rounds={historyRounds}
              mode={room.session.mode}
              modalOpen={historyModalOpen}
              onOpenModal={() => setHistoryModalOpen(true)}
              onCloseModal={() => setHistoryModalOpen(false)}
            />
          )}
        </aside>
      </div>

      {/* Join Display Name Modal */}
      <Modal
        open={!room.me.joined}
        onClose={() => {}}
        dismissible={false}
        title={t('room.joinTitle')}
        size="sm"
      >
        <form onSubmit={handleJoinSubmit} className="space-y-4">
          <p className="text-sm text-[var(--color-text-secondary)]">{t('room.joinDesc')}</p>
          <div>
            <label htmlFor="join-name" className="block text-sm font-medium mb-1">
              {t('room.yourName')} *
            </label>
            <input
              id="join-name"
              type="text"
              required
              maxLength={40}
              value={joinName}
              onChange={(e) => setJoinName(e.target.value)}
              className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>
          <button
            type="submit"
            disabled={joinMutation.isPending || !joinName.trim()}
            className="w-full py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white font-semibold text-sm disabled:opacity-50 cursor-pointer"
          >
            {joinMutation.isPending ? t('common.loading') : t('room.joinCta')}
          </button>
        </form>
      </Modal>

      {/* Ban Confirmation Modal */}
      <Modal
        open={banTarget !== null}
        onClose={() => setBanTarget(null)}
        title={t('room.banConfirmTitle')}
        size="sm"
      >
        <div className="space-y-4">
          <p className="text-sm text-[var(--color-text-secondary)]">
            {t('room.banConfirmDesc', { name: banTarget?.displayName ?? '' })}
          </p>
          <div className="flex justify-end gap-2">
            <button
              type="button"
              onClick={() => setBanTarget(null)}
              className="px-4 py-2 rounded-[var(--radius-md)] border border-[var(--color-border-default)] text-sm cursor-pointer"
            >
              {t('common.cancel')}
            </button>
            <button
              type="button"
              onClick={() => banTarget && banMutation.mutate(banTarget.id)}
              className="px-4 py-2 rounded-[var(--radius-md)] bg-[var(--color-status-danger)] text-white text-sm font-semibold cursor-pointer"
            >
              {t('room.ban')}
            </button>
          </div>
        </div>
      </Modal>

      {/* Add New Round Modal (Complete Mode) */}
      <Modal
        open={addRoundOpen}
        onClose={() => setAddRoundOpen(false)}
        title={t('room.newRoundModalTitle')}
        size="sm"
      >
        <form
          onSubmit={(e) => {
            e.preventDefault();
            if (newRoundTitle.trim()) addRoundMutation.mutate();
          }}
          className="space-y-4"
        >
          <input
            type="text"
            required
            maxLength={160}
            value={newRoundTitle}
            onChange={(e) => setNewRoundTitle(e.target.value)}
            placeholder={t('create.roundTitlePlaceholder')}
            className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
          <textarea
            rows={3}
            maxLength={2000}
            value={newRoundDesc}
            onChange={(e) => setNewRoundDesc(e.target.value)}
            placeholder={t('create.roundDescPlaceholder')}
            className="w-full p-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
          <div className="flex justify-end gap-2">
            <button
              type="button"
              onClick={() => setAddRoundOpen(false)}
              className="px-4 py-2 rounded-[var(--radius-md)] border border-[var(--color-border-default)] text-sm cursor-pointer"
            >
              {t('common.cancel')}
            </button>
            <button
              type="submit"
              disabled={addRoundMutation.isPending || !newRoundTitle.trim()}
              className="px-4 py-2 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] text-white text-sm font-semibold cursor-pointer"
            >
              {t('common.save')}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
