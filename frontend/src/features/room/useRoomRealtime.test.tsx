import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { act, render, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useRoomRealtime } from './useRoomRealtime';

const mockListeners = new Map<string, () => void>();
const mockSubListeners = new Map<string, () => void>();
const mockConnect = vi.fn();
const mockDisconnect = vi.fn();
const mockSubscribe = vi.fn();

vi.mock('centrifuge', () => ({
  Centrifuge: vi.fn().mockImplementation(() => ({
    on: (event: string, cb: () => void) => {
      mockListeners.set(event, cb);
    },
    newSubscription: () => ({
      on: (event: string, cb: () => void) => {
        mockSubListeners.set(event, cb);
      },
      subscribe: mockSubscribe,
    }),
    connect: mockConnect,
    disconnect: mockDisconnect,
  })),
}));

const apiGetMock = vi.fn();
const apiMutateMock = vi.fn();

vi.mock('../../lib/apiClient', () => ({
  apiGet: (...args: unknown[]) => apiGetMock(...args),
  apiMutate: (...args: unknown[]) => apiMutateMock(...args),
}));

function Harness({
  sessionToken,
  onStatus,
}: {
  sessionToken: string;
  onStatus: (connected: boolean) => void;
}) {
  const { isRealtimeConnected } = useRoomRealtime({
    sessionToken,
    enabled: true,
    offlineTimeoutSeconds: 15,
  });
  onStatus(isRealtimeConnected);
  return null;
}

describe('useRoomRealtime (CR-004)', () => {
  beforeEach(() => {
    mockListeners.clear();
    mockSubListeners.clear();
    mockConnect.mockReset();
    mockDisconnect.mockReset();
    mockSubscribe.mockReset();
    apiGetMock.mockReset();
    apiMutateMock.mockReset();
  });

  it('stays in polling fallback mode when realtime is disabled in public config', async () => {
    apiGetMock.mockResolvedValueOnce({
      version: '1.4.0',
      pollingIntervalSeconds: 3,
      offlineTimeoutSeconds: 15,
      sessionExpirationDays: 60,
      realtime: { enabled: false, wsUrl: null },
      supportedLanguages: ['it', 'en', 'es', 'fr'],
      deckPresets: {},
    });

    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    let latestConnected = false;

    render(
      <QueryClientProvider client={qc}>
        <Harness
          sessionToken="550e8400-e29b-41d4-a716-446655440000"
          onStatus={(c) => {
            latestConnected = c;
          }}
        />
      </QueryClientProvider>,
    );

    await waitFor(() => {
      expect(apiGetMock).toHaveBeenCalledWith('/config/public');
    });
    expect(latestConnected).toBe(false);
    expect(mockConnect).not.toHaveBeenCalled();
  });

  it('connects to Centrifugo, invalidates roomState on publication, and falls back on disconnect', async () => {
    const token = '550e8400-e29b-41d4-a716-446655440000';
    apiGetMock.mockImplementation((path: string) => {
      if (path === '/config/public') {
        return Promise.resolve({
          version: '1.4.0',
          pollingIntervalSeconds: 3,
          offlineTimeoutSeconds: 15,
          sessionExpirationDays: 60,
          realtime: { enabled: true, wsUrl: '/realtime/connection/websocket' },
          supportedLanguages: ['it', 'en', 'es', 'fr'],
          deckPresets: {},
        });
      }
      if (path === `/sessions/${token}/realtime-token`) {
        return Promise.resolve({
          enabled: true,
          wsUrl: '/realtime/connection/websocket',
          channel: 'sprintdeck:room_abc',
          connectionToken: 'conn.jwt.sig',
          subscriptionToken: 'sub.jwt.sig',
          expiresAt: '2026-12-07T16:00:00Z',
        });
      }
      return Promise.resolve({});
    });

    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    const invalidateSpy = vi.spyOn(qc, 'invalidateQueries');
    let latestConnected = false;

    const { unmount } = render(
      <QueryClientProvider client={qc}>
        <Harness
          sessionToken={token}
          onStatus={(c) => {
            latestConnected = c;
          }}
        />
      </QueryClientProvider>,
    );

    await waitFor(() => {
      expect(mockConnect).toHaveBeenCalledTimes(1);
    });
    expect(mockSubscribe).toHaveBeenCalledTimes(1);

    act(() => {
      mockListeners.get('connected')?.();
    });
    expect(latestConnected).toBe(true);

    act(() => {
      mockSubListeners.get('publication')?.();
    });
    expect(invalidateSpy).toHaveBeenCalledWith({ queryKey: ['roomState', token] });

    act(() => {
      mockListeners.get('disconnected')?.();
    });
    expect(latestConnected).toBe(false);

    unmount();
    expect(mockDisconnect).toHaveBeenCalledTimes(1);
  });
});
