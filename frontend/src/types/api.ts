export type SessionMode = 'simplified' | 'complete';
export type DeckType =
  'modified_fibonacci' | 'fibonacci' | 'powers_of_two' | 'sequential' | 'tshirt';
export type RoundStatus = 'voting' | 'revealed' | 'accepted';

export interface DeckConfig {
  type: DeckType;
  allowZero: boolean;
  maxValue: string;
  allowQuestion: boolean;
  allowCoffee: boolean;
  cards: string[];
}

export interface RoundStatistics {
  totalVotes: number;
  numericVotesCount: number;
  average: number | null;
  nearestDeckValue: string | null;
  mode: string[];
  distribution: Record<string, number>;
  spreadSteps: number;
  adviceCode: string;
}

export interface Participant {
  id: number;
  displayName: string;
  role: 'moderator' | 'participant';
  isOnline: boolean;
  hasVoted: boolean;
  vote: string | null;
}

export interface RoundHistoryVote {
  participantId: number;
  displayName: string;
  cardValue: string;
}

export interface RoundSummary {
  id: number;
  position: number;
  title: string;
  description: string | null;
  status: RoundStatus;
  acceptedVote: string | null;
  votesCount: number;
  completedAt: string | null;
  statistics: RoundStatistics | null;
  votes: RoundHistoryVote[];
}

export interface ActiveRound {
  id: number;
  position: number;
  title: string;
  description: string | null;
  status: RoundStatus;
  acceptedVote: string | null;
  statistics: RoundStatistics | null;
}

export interface RoomState {
  session: {
    sessionToken: string;
    mode: SessionMode;
    title: string;
    description: string | null;
    deck: DeckConfig;
    activeRoundId: number | null;
    pollingIntervalSeconds: number;
    offlineTimeoutSeconds: number;
  };
  me: {
    participantId: number | null;
    displayName: string;
    role: 'moderator' | 'participant';
    joined: boolean;
    myVote: string | null;
  };
  participants: Participant[];
  activeRound: ActiveRound | null;
  rounds: RoundSummary[];
}

export interface CreateSessionResponse {
  sessionToken: string;
  userToken: string;
  role: 'moderator';
  state: RoomState;
}

export interface PublicConfig {
  version: string;
  pollingIntervalSeconds: number;
  offlineTimeoutSeconds: number;
  sessionExpirationDays: number;
  realtime?: {
    enabled: boolean;
    wsUrl: string | null;
  };
  supportedLanguages: string[];
  deckPresets: Record<DeckType, string[]>;
}

export interface RealtimeTokenResponse {
  enabled: boolean;
  wsUrl: string | null;
  channel: string | null;
  connectionToken: string | null;
  subscriptionToken: string | null;
  expiresAt: string | null;
}

export interface HeartbeatResponse {
  ok: boolean;
  serverTime: string;
}

export interface ChangelogEntry {
  version: string;
  date: string;
  title: string;
  changes: string[];
}

export interface AdminDashboardStats {
  kpis: {
    totalSessions: number;
    activeSessions: number;
    expiredSessions: number;
    totalParticipants: number;
    liveOnlineParticipants: number;
    totalRounds: number;
    acceptedRounds: number;
    totalVotes: number;
    avgParticipantsPerSession: number;
    avgVotesPerSession: number;
    sessionsLast7Days: number;
    votesLast7Days: number;
    unreadContacts: number;
  };
  modeBreakdown: {
    simplified: number;
    complete: number;
  };
  deckBreakdown: Array<{
    deckType: string;
    count: number;
  }>;
  emailHealth: {
    sent: number;
    failed: number;
  };
  recentSessions: AdminSessionItem[];
  dailyTrend: Array<{
    date: string;
    sessions: number;
    participants: number;
    votes: number;
  }>;
}

export interface AdminSessionItem {
  id: number;
  sessionToken: string;
  mode: SessionMode;
  title: string;
  hasDescription: boolean;
  deckType: DeckType;
  participantsCount: number;
  onlineParticipantsCount: number;
  bannedParticipantsCount: number;
  roundsCount: number;
  acceptedRoundsCount: number;
  votesCount: number;
  isExpired: boolean;
  lastActivityAt: string;
  createdAt: string;
  expiresAt: string;
}

export interface AdminSessionParticipant {
  id: number;
  displayName: string;
  role: 'moderator' | 'participant';
  ipAddress: string | null;
  votesCount: number;
  isOnline: boolean;
  isBanned: boolean;
  lastSeenAt: string;
  createdAt: string;
}

export interface AdminSessionRoundVote {
  participantId: number;
  displayName: string;
  cardValue: string;
  votedAt: string;
}

export interface AdminSessionRound {
  id: number;
  position: number;
  title: string;
  description: string | null;
  status: RoundStatus;
  acceptedVote: string | null;
  votesCount: number;
  statistics: RoundStatistics | null;
  votes: AdminSessionRoundVote[];
  createdAt: string;
  updatedAt: string;
}

export interface AdminSessionDetail {
  session: {
    id: number;
    sessionToken: string;
    mode: SessionMode;
    title: string;
    description: string | null;
    deckType: DeckType;
    deckConfig: DeckConfig;
    activeRoundId: number | null;
    participantsCount: number;
    onlineParticipantsCount: number;
    bannedParticipantsCount: number;
    roundsCount: number;
    acceptedRoundsCount: number;
    votesCount: number;
    isExpired: boolean;
    createdAt: string;
    lastActivityAt: string;
    expiresAt: string;
  };
  participants: AdminSessionParticipant[];
  rounds: AdminSessionRound[];
}

export interface AdminContactItem {
  id: number;
  senderName: string;
  senderEmail: string;
  subject: string;
  messageBody: string;
  status: 'unread' | 'read' | 'archived';
  emailSent: boolean;
  emailError: string | null;
  createdAt: string;
}

export interface AdminAuditItem {
  id: number;
  eventType: string;
  actorRole: string;
  actorRef: string | null;
  sessionId: number | null;
  ipAddress: string | null;
  metadata: Record<string, unknown> | null;
  createdAt: string;
}

export interface PaginatedMeta {
  requestId: string;
  page: number;
  pageSize: number;
  totalItems: number;
  totalPages: number;
  hasNext: boolean;
}
