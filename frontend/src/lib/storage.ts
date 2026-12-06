import type { DeckType, SessionMode } from '../types/api';

const USER_TOKEN_KEY = 'sprintdeck_user_token';
const SESSION_PREFS_KEY = 'sprintdeck_session_prefs';
const DISPLAY_NAME_KEY = 'sprintdeck_display_name';
const THEME_KEY = 'sprintdeck_theme';
const LANG_KEY = 'sprintdeck_lang';

const DAY_MS = 24 * 60 * 60 * 1000;
const USER_TOKEN_TTL_MS = 30 * DAY_MS;
const SESSION_PREFS_TTL_MS = 120 * DAY_MS;

interface StoredEnvelope<T> {
  value: T;
  expiresAt: number;
}

export interface SessionCreationPrefs {
  mode: SessionMode;
  deckType: DeckType;
  allowZero: boolean;
  maxValue: string;
  allowQuestion: boolean;
  allowCoffee: boolean;
}

export const DEFAULT_SESSION_PREFS: SessionCreationPrefs = {
  mode: 'simplified',
  deckType: 'modified_fibonacci',
  allowZero: true,
  maxValue: '100',
  allowQuestion: true,
  allowCoffee: true,
};

function readWithTtl<T>(key: string): T | null {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return null;
    const parsed = JSON.parse(raw) as StoredEnvelope<T>;
    if (!parsed || typeof parsed.expiresAt !== 'number' || Date.now() > parsed.expiresAt) {
      localStorage.removeItem(key);
      return null;
    }
    return parsed.value;
  } catch {
    return null;
  }
}

function writeWithTtl<T>(key: string, value: T, ttlMs: number): void {
  try {
    const payload: StoredEnvelope<T> = {
      value,
      expiresAt: Date.now() + ttlMs,
    };
    localStorage.setItem(key, JSON.stringify(payload));
  } catch {
    // Ignore quota/private-mode storage errors
  }
}

function generateUuidV4(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    const v = c === 'x' ? r : (r & 0x3) | 0x8;
    return v.toString(16);
  });
}

/**
 * Returns the persistent user token (30-day TTL in localStorage, BR-001).
 */
export function getOrCreateUserToken(): string {
  const existing = readWithTtl<string>(USER_TOKEN_KEY);
  if (existing && /^[0-9a-f-]{36}$/i.test(existing)) {
    return existing;
  }
  const fresh = generateUuidV4();
  writeWithTtl(USER_TOKEN_KEY, fresh, USER_TOKEN_TTL_MS);
  return fresh;
}

export function saveUserToken(token: string): void {
  writeWithTtl(USER_TOKEN_KEY, token, USER_TOKEN_TTL_MS);
}

/**
 * Returns saved session creation preferences (120-day TTL in localStorage, FR-002).
 */
export function loadSessionPrefs(): SessionCreationPrefs {
  const saved = readWithTtl<SessionCreationPrefs>(SESSION_PREFS_KEY);
  return saved ? { ...DEFAULT_SESSION_PREFS, ...saved } : { ...DEFAULT_SESSION_PREFS };
}

export function saveSessionPrefs(prefs: SessionCreationPrefs): void {
  writeWithTtl(SESSION_PREFS_KEY, prefs, SESSION_PREFS_TTL_MS);
}

export function resetSessionPrefs(): SessionCreationPrefs {
  try {
    localStorage.removeItem(SESSION_PREFS_KEY);
  } catch {
    // ignore
  }
  return { ...DEFAULT_SESSION_PREFS };
}

export function loadSavedDisplayName(): string {
  return readWithTtl<string>(DISPLAY_NAME_KEY) ?? '';
}

export function saveDisplayName(name: string): void {
  writeWithTtl(DISPLAY_NAME_KEY, name, USER_TOKEN_TTL_MS);
}

export function getSavedTheme(): 'light' | 'dark' {
  try {
    const saved = localStorage.getItem(THEME_KEY);
    if (saved === 'dark' || saved === 'light') return saved;
  } catch {
    // ignore
  }
  if (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-color-scheme: dark)').matches
  ) {
    return 'dark';
  }
  return 'light';
}

export function setSavedTheme(theme: 'light' | 'dark'): void {
  try {
    localStorage.setItem(THEME_KEY, theme);
  } catch {
    // ignore
  }
  if (typeof document !== 'undefined') {
    document.documentElement.setAttribute('data-theme', theme);
  }
}

export function setSavedLanguage(lang: string): void {
  try {
    localStorage.setItem(LANG_KEY, lang);
  } catch {
    // ignore
  }
}
