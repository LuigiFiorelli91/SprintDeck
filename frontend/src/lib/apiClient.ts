import i18n from '../i18n';
import type { PaginatedMeta } from '../types/api';
import { getOrCreateUserToken } from './storage';

const defaultApiBase = `${import.meta.env.BASE_URL.replace(/\/+$/, '')}/api/v1`;
const API_BASE = (import.meta.env.VITE_API_BASE_URL as string | undefined) ?? defaultApiBase;

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly code: string,
    message: string,
    public readonly details: Array<{ field: string; reason: string }> = [],
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

let inMemoryCsrfToken = '';

export function setAdminCsrfToken(token: string): void {
  inMemoryCsrfToken = token;
}

export function getAdminCsrfToken(): string {
  return inMemoryCsrfToken;
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  includeRoomToken?: boolean;
  sessionToken?: string;
  includeCsrf?: boolean;
}

async function rawRequest<T>(
  path: string,
  options: RequestOptions = {},
): Promise<{ data: T; meta: PaginatedMeta }> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Accept-Language': i18n.language || 'en',
  };

  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }
  if (options.includeRoomToken) {
    headers['X-User-Token'] = getOrCreateUserToken();
  }
  if (options.sessionToken) {
    headers['X-Session-Token'] = options.sessionToken;
  }
  if (options.includeCsrf && inMemoryCsrfToken) {
    headers['X-CSRF-Token'] = inMemoryCsrfToken;
  }

  const res = await fetch(`${API_BASE}${path}`, {
    method: options.method ?? 'GET',
    headers,
    credentials: 'same-origin',
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
  });

  const text = await res.text();
  let parsed: Record<string, unknown> = {};
  if (text) {
    try {
      parsed = JSON.parse(text) as Record<string, unknown>;
    } catch {
      parsed = {};
    }
  }

  if (!res.ok) {
    const err = (parsed.error ?? {}) as {
      code?: string;
      message?: string;
      details?: Array<{ field: string; reason: string }>;
    };
    throw new ApiError(
      res.status,
      err.code ?? 'HTTP_ERROR',
      err.message ?? `Request failed (${res.status})`,
      err.details ?? [],
    );
  }

  return {
    data: parsed.data as T,
    meta: (parsed.meta ?? {}) as PaginatedMeta,
  };
}

export async function apiGet<T>(
  path: string,
  opts: Omit<RequestOptions, 'method' | 'body'> = {},
): Promise<T> {
  const res = await rawRequest<T>(path, { ...opts, method: 'GET' });
  return res.data;
}

export async function apiGetPaginated<T>(
  path: string,
  opts: Omit<RequestOptions, 'method' | 'body'> = {},
): Promise<{ data: T; meta: PaginatedMeta }> {
  return rawRequest<T>(path, { ...opts, method: 'GET' });
}

export async function apiMutate<T>(
  path: string,
  method: 'POST' | 'PUT' | 'PATCH' | 'DELETE',
  body?: unknown,
  opts: Omit<RequestOptions, 'method' | 'body'> = {},
): Promise<T> {
  const res = await rawRequest<T>(path, { ...opts, method, body });
  return res.data;
}

export async function downloadRoomExport(
  sessionToken: string,
  format: 'csv' | 'json',
): Promise<void> {
  const res = await fetch(`${API_BASE}/sessions/${sessionToken}/export?format=${format}`, {
    method: 'GET',
    headers: {
      'X-User-Token': getOrCreateUserToken(),
      'X-Session-Token': sessionToken,
    },
    credentials: 'same-origin',
  });

  if (!res.ok) {
    throw new ApiError(res.status, 'EXPORT_FAILED', 'Unable to export session results.');
  }

  const blob = await res.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `sprintdeck-${sessionToken.slice(0, 8)}.${format}`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}
