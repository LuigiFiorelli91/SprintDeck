import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Centrifuge } from 'centrifuge';
import { useEffect, useRef, useState } from 'react';
import { apiGet, apiMutate } from '../../lib/apiClient';
import type { HeartbeatResponse, PublicConfig, RealtimeTokenResponse } from '../../types/api';

function resolveWebSocketUrl(rawUrl: string): string {
  if (/^wss?:\/\//i.test(rawUrl)) {
    return rawUrl;
  }
  const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
  const normalizedPath = rawUrl.startsWith('/') ? rawUrl : `/${rawUrl}`;
  return `${protocol}//${window.location.host}${normalizedPath}`;
}

interface UseRoomRealtimeOptions {
  sessionToken: string;
  enabled: boolean;
  offlineTimeoutSeconds: number;
}

export function useRoomRealtime({
  sessionToken,
  enabled,
  offlineTimeoutSeconds,
}: UseRoomRealtimeOptions): { isRealtimeConnected: boolean } {
  const queryClient = useQueryClient();
  const [isRealtimeConnected, setIsRealtimeConnected] = useState(false);
  const hadConnectedOnceRef = useRef(false);

  const publicConfigQuery = useQuery({
    queryKey: ['publicConfig'],
    queryFn: () => apiGet<PublicConfig>('/config/public'),
    staleTime: 5 * 60 * 1000,
    enabled,
  });

  const realtimeEnabled = Boolean(
    enabled && sessionToken && publicConfigQuery.data?.realtime?.enabled,
  );

  useEffect(() => {
    if (!realtimeEnabled) {
      setIsRealtimeConnected(false);
      hadConnectedOnceRef.current = false;
      return;
    }

    let cancelled = false;
    let client: Centrifuge | null = null;

    const fetchTokens = () =>
      apiGet<RealtimeTokenResponse>(`/sessions/${sessionToken}/realtime-token`, {
        includeRoomToken: true,
        sessionToken,
      });

    void (async () => {
      try {
        const initial = await fetchTokens();
        if (
          cancelled ||
          !initial.enabled ||
          !initial.wsUrl ||
          !initial.channel ||
          !initial.connectionToken ||
          !initial.subscriptionToken
        ) {
          return;
        }

        const wsUrl = resolveWebSocketUrl(initial.wsUrl);
        client = new Centrifuge(wsUrl, {
          token: initial.connectionToken,
          getToken: async () => {
            const refreshed = await fetchTokens();
            return refreshed.connectionToken ?? '';
          },
        });

        client.on('connected', () => {
          if (cancelled) return;
          setIsRealtimeConnected(true);
          if (hadConnectedOnceRef.current) {
            void queryClient.invalidateQueries({ queryKey: ['roomState', sessionToken] });
          }
          hadConnectedOnceRef.current = true;
        });

        client.on('disconnected', () => {
          if (cancelled) return;
          setIsRealtimeConnected(false);
        });

        const sub = client.newSubscription(initial.channel, {
          token: initial.subscriptionToken,
          getToken: async () => {
            const refreshed = await fetchTokens();
            return refreshed.subscriptionToken ?? '';
          },
        });

        sub.on('publication', () => {
          if (cancelled) return;
          void queryClient.invalidateQueries({ queryKey: ['roomState', sessionToken] });
        });

        sub.subscribe();
        client.connect();
      } catch {
        if (!cancelled) {
          setIsRealtimeConnected(false);
        }
      }
    })();

    return () => {
      cancelled = true;
      setIsRealtimeConnected(false);
      if (client) {
        client.disconnect();
        client = null;
      }
    };
  }, [realtimeEnabled, sessionToken, queryClient]);

  useEffect(() => {
    if (!enabled || !isRealtimeConnected || !sessionToken) {
      return;
    }

    const intervalMs = Math.max(
      5000,
      Math.min(15000, Math.floor((offlineTimeoutSeconds * 1000) / 1.5)),
    );

    const timer = window.setInterval(() => {
      if (document.visibilityState === 'hidden') {
        return;
      }
      void apiMutate<HeartbeatResponse>(`/sessions/${sessionToken}/heartbeat`, 'POST', undefined, {
        includeRoomToken: true,
        sessionToken,
      }).catch(() => {
        // Transient heartbeat errors are ignored; polling fallback takes over if connection drops.
      });
    }, intervalMs);

    return () => {
      window.clearInterval(timer);
    };
  }, [enabled, isRealtimeConnected, sessionToken, offlineTimeoutSeconds]);

  return { isRealtimeConnected };
}
