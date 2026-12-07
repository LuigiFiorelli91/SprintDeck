# ARCHITECTURE FRONTEND — Specifica Architetturale Lato Client

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `functional-spec.md`, `design-spec.md`, `api-spec.md`, `security.md`

---

## 1. Stack Tecnologico e Dipendenze Chiave

### 1.1 Framework e Toolchain
- **Piattaforma target:** `Web SPA` responsive (Desktop + Mobile browser).
- **Framework / Libreria UI:** `React 19.x`
- **Linguaggio e versione:** `TypeScript 5.6+` (`strict: true`, `noUncheckedIndexedAccess: true`)
- **Build tool / Bundler:** `Vite 6.x`
- **Motivazione delle scelte (ADR):** Vedi `ADR-004` e `ADR-005` in `implementation-plan.md`.

### 1.2 Librerie chiave approvate

| Categoria | Libreria / Pacchetto | Versione / Range | Ruolo preciso |
|---|---|---|---|
| Routing / Navigazione | `react-router-dom` | `^7.1` | Routing SPA client-side, guard rotte Admin |
| Styling | `tailwindcss` + `@tailwindcss/vite` | `^4.0` | Utility CSS mappata sui token di `design-spec.md` |
| Icone | `lucide-react` | `^0.468` | Set icone accessibili |
| Server State & Polling | `@tanstack/react-query` | `^5.62` | Polling stanza (`refetchInterval`), cache, mutazioni, retry |
| Real-Time Push | `centrifuge` | `^5.2` | Client WebSocket/SSE leggero verso Centrifugo (Push-to-Invalidate + fallback automatico al polling) |
| Form & Validazione | `react-hook-form` + `zod` + `@hookform/resolvers` | `^7.54` / `^3.24` / `^3.9` | Validazione tipizzata form creazione, nome, contatti, login |
| Internazionalizzazione | `i18next` + `react-i18next` | `^24.0` / `^15.2` | Multilingua `IT`, `EN`, `ES`, `FR` |
| Grafici Dashboard | `recharts` | `^2.15` | Grafico trend 30 gg in Dashboard Admin (lazy loaded) |
| Font self-hosted | `@fontsource-variable/inter` + `@fontsource/jetbrains-mono` | `^5.1` | Font locali WOFF2 senza dipendenze CDN |
| Testing | `vitest` + `@testing-library/react` + `@playwright/test` | `^2.1` / `^16.1` / `^1.49` | Unit, Component e E2E browser tests |

---

## 2. Modello di Rendering, Compatibilità e Requisiti di Piattaforma

- **Modello di rendering:** `SPA` statica servita da Nginx (`try_files $uri $uri/ /index.html`), con meta tag SEO/OpenGraph ottimizzati in `index.html` e aggiornamento dinamico di `document.title` e `<meta name="description">` per lingua e rotta.
- **Browser / OS supportati:** Ultimi 2 major di Chrome, Firefox, Safari, Edge; iOS Safari 16+, Chrome Android 12+.
- **Supporto Responsive / Breakpoint:** Mobile-first (`sm 640px`, `md 768px`, `lg 1024px`, `xl 1280px` — allineati a `design-spec.md`).
- **Supporto Offline / PWA / Sync:** Non applicabile in v1 (nessun Service Worker; banner discreto se la connessione cade durante il polling).
- **Funzionalità native / Permessi OS:** Non applicabile — Web App standard (usa solo `navigator.clipboard.writeText` con fallback per il bottone "Copia link").

---

## 3. Struttura del Progetto

```text
frontend/
├── public/
│   ├── favicon.svg
│   └── assets/
│       ├── logo.svg
│       ├── logo-mark.svg
│       └── cards/               # Illustrazioni statiche .webp (dorso e sfondi fronte)
├── src/
│   ├── app/
│   │   ├── App.tsx              # Provider globali (QueryClient, Theme, i18n, Toast, Guide, Changelog)
│   │   ├── Router.tsx           # Definizione rotte e AdminGuard
│   │   └── layouts/             # PublicLayout, RoomLayout, AdminLayout, AuthLayout
│   ├── features/
│   │   ├── home/                # Landing SEO + SessionCreateWizard + localStorage prefs (120gg)
│   │   ├── room/                # RoomPage, PokerTable, CardHand, ParticipantSidebar, RoundStatsBanner, RoundsNavigator, JoinNameModal
│   │   ├── guide/               # PlanningPokerGuideModal
│   │   ├── changelog/           # ChangelogModal
│   │   ├── contact/             # ContactPage + form validato
│   │   └── admin/               # AdminLoginPage, AdminDashboardPage, AdminSessionsTab, AdminContactsTab, AdminAuditTab (lazy loaded)
│   ├── components/              # Design system core (Button, Input, Modal, Card, Badge, Toast, Skeleton, EmptyState)
│   ├── lib/
│   │   ├── apiClient.ts         # Wrapper fetch tipizzato (X-User-Token, X-Session-Token, X-CSRF-Token, errori tipizzati)
│   │   ├── storage.ts           # Helper localStorage con TTL (user_token 30gg, session_prefs 120gg, theme, lang)
│   │   └── formatters.ts        # Intl date/number formatter
│   ├── styles/
│   │   ├── tokens.css           # Token semantici Light/Dark da design-spec.md
│   │   └── global.css           # Tailwind v4 + stili base + prefers-reduced-motion
│   ├── i18n/
│   │   ├── index.ts
│   │   └── locales/             # it.json, en.json, es.json, fr.json
│   └── main.tsx
├── tests/
│   └── e2e/                     # Test Playwright (Desktop 1280px + Mobile 375px)
├── index.html
├── vite.config.ts
├── tsconfig.json
└── package.json
```

---

## 4. Mappa delle Schermate, Routing e Stati UI

### 4.1 Mappa delle rotte / schermate

| Rotta / Screen | Layout | Accesso / Ruoli | Requisiti (`FR`) | Mockup (`mockup/`) | Funzionalità e azioni principali |
|---|---|---|---|---|---|
| `/` | `PublicLayout` | `ROLE_PUBLIC` | `FR-001`, `FR-010`, `FR-011` | `ai-home.html` | Hero *SprintDeck — Planning Poker*, CTA "Crea nuova sessione", spiegazione Planning Poker, accesso Guida/Changelog/Contatti/Admin |
| `/create` | `PublicLayout` | `ROLE_PUBLIC` | `FR-002` | `ai-home.html` (flusso creazione) | Wizard configurazione sessione (Semplificata vs Completa), 5 mazzi, opzioni, turni iniziali, persistenza preferenze 120 gg, Reset default |
| `/room/:sessionToken` | `RoomLayout` | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` | `FR-003`, `FR-004`, `FR-005`, `FR-006`, `FR-007`, `FR-008`, `FR-009` | `ai-room.html` | Scelta nome iniziale, tavolo carte `.webp`+CSS, polling 3s, lista partecipanti online/offline, statistiche+consigli, controlli Moderatore, turni Completa, export CSV/JSON |
| `/contact` | `PublicLayout` | `ROLE_PUBLIC` | `FR-012` | — | Form contatti sanitizzato con informativa privacy GDPR e feedback invio |
| `/admin/login` | `AuthLayout` | `ROLE_PUBLIC` (redirect `/admin` se loggato) | `FR-013` | — | Form login Amministratore protetto da rate limiting |
| `/admin` | `AdminLayout` | `ROLE_ADMIN` | `FR-014`, `FR-016` | `ai-admin.html` | Panoramica KPI avanzati + trend 30 gg + breakdown modalità/mazzi + recenti, tabella sessioni filtrabile + modale `SessionDetailModal` (partecipanti/IP/storico turni anche in modalità Semplificata con timestamp e badge turno attivo) + cleanup scadute, gestione/eliminazione messaggi contatti, Audit Log |
| `*` (404) | `PublicLayout` | Tutti | — | — | Pagina 404 pulita con ritorno alla Home |

### 4.2 Guard di navigazione e Deep Linking
- **Rotte protette:** `AdminGuard` verifica `GET /api/v1/admin/me`; su `401` reindirizza a `/admin/login`.
- **Stati speciali stanza:** `404` → schermata "Sessione non trovata"; `410` → "Sessione scaduta (oltre 60 giorni)"; `403 PARTICIPANT_BANNED` → "Sei stato escluso da questa sessione dal Moderatore".
- **Deep Linking:** Condivisione diretta `/room/{sessionToken}` funzionante su qualsiasi dispositivo (Nginx fallback su `index.html`).

### 4.3 Contratto degli Stati UI Obbligatori
Ogni schermata implementa: `Skeleton` al caricamento iniziale, `EmptyState` chiaro (es. nessun messaggio contatti, nessuna sessione), `ErrorState` con pulsante "Riprova", `Toast` per conferme/errori, e banner non bloccante in caso di temporanea disconnessione durante il polling.

---

## 5. Gestione dello Stato

- **Server State (dati da API):** Gestito esclusivamente da `TanStack Query`:
  - `['publicConfig']` (`staleTime: 5 min`)
  - `['roomState', sessionToken]` (`refetchInterval` dinamico dal valore `pollingIntervalSeconds` restituito dal BE, default `3000ms`, `refetchIntervalInBackground: false`)
  - `['adminDashboard']`, `['adminSessions', filters]`, `['adminContacts', filters]`, `['adminAuditLogs', filters]`
- **Client UI State:** React Context leggeri per `Theme`, `GuideModal`, `ChangelogModal`, `Toast` (nessun Redux/Zustand pesante non necessario).
- **Persistenza locale (`localStorage` con wrapper TTL `src/lib/storage.ts`):**
  - `sprintdeck_user_token`: UUIDv4 con scadenza `30 giorni` (rinnovabile o rigenerabile se scaduto).
  - `sprintdeck_session_prefs`: ultime impostazioni di creazione sessione con scadenza `120 giorni` (cancellabile con "Ripristina default").
  - `sprintdeck_theme`: `light` | `dark`.
  - `sprintdeck_lang`: `it` | `en` | `es` | `fr`.
  - **Mai salvato in `localStorage`:** nessuna credenziale o token Admin (gestito esclusivamente da cookie `HttpOnly`).

---

## 6. Integrazione Design System, Stile e UX

- **Approccio CSS:** Tailwind CSS v4 + `src/styles/tokens.css` mappato 1:1 ai token di `design-spec.md`.
- **Theming / Dark Mode:** Attributo `data-theme="dark"` su `<html>`, applicato sincronamente all'avvio in `main.tsx` (nessuno script inline in `index.html`, piena conformità CSP `script-src 'self'` su `luigifiorelli.it`).
- **Componenti riusabili core:** Componenti tipizzati in `src/components/` conformi a `design-spec.md` Sezione 4.
- **Versione app e Changelog in UI:** Badge `vX.Y.Z` nel footer (letto da `/api/v1/config/public` con fallback versione build) che apre `ChangelogModal` (`GET /api/v1/changelog`).

---

## 7. Data Fetching, Tipi Condivisi e Real-Time

- **Client HTTP (`src/lib/apiClient.ts`):** Wrapper tipizzato su `fetch` nativo con `credentials: 'same-origin'`, invio automatico di `X-User-Token` / `X-Session-Token` sulle chiamate stanza, `X-CSRF-Token` sulle mutazioni admin, `Accept-Language` corrente e parsing uniforme dell'envelope `data` / `error`.
- **Condivisione tipi:** Interfacce TypeScript rigorose in `src/features/*/types/` allineate 1:1 ai contratti JSON di `api-spec.md`.
- **Optimistic UI:** Evidenziazione immediata della carta cliccata nella mano con riconciliazione/rollback sulla risposta del server; tutte le statistiche e lo svelamento arrivano sempre come fonte di verità dal BE.
- **Real-Time:** Push-to-Invalidate via **Centrifugo** (`useRoomRealtime.ts`, `ADR-011`) quando abilitato (`GET /api/v1/config/public`), con disattivazione del polling 3s a connessione attiva, heartbeat leggero ogni 10s (`POST .../heartbeat`) e fallback automatico al polling HTTP TanStack Query (`ADR-005`) se Centrifugo è spento o disconnesso.

---

## 8. Form e Validazione

- `React Hook Form` + `Zod` su: Wizard creazione sessione (`FR-002`), Scelta nome (`FR-003`), Creazione nuovo turno (`FR-008`), Form Contatti (`FR-012`), Login Admin (`FR-013`).
- Validazione su `onBlur` e `onSubmit`, mapping automatico degli errori server `422 VALIDATION_ERROR` sui singoli campi, disabilitazione pulsante durante mutazione.

---

## 9. Autenticazione, Sessione e Sicurezza Lato Client

- **Admin:** Cookie `HttpOnly; Secure; SameSite=Strict` + `X-CSRF-Token` tenuto solo in memoria React (mai in `localStorage`). Al logout viene svuotata l'intera cache di `QueryClient`.
- **Sicurezza frontend obbligatoria:**
  - Zero segreti in variabili `VITE_*` (usata solo `VITE_API_BASE_URL` opzionale, default `/api/v1`).
  - Divieto assoluto di `dangerouslySetInnerHTML` su qualsiasi dato proveniente dall'utente o dal server (testo puro auto-escapato da React).
  - Conformità totale alla CSP di `security.md` Sezione 7.1 (zero script inline non necessari, font self-hosted).

---

## 10. Error Boundaries e Telemetria Client

- **Error Boundary globale** in `App.tsx` con schermata di fallback tradotta e pulsante "Ricarica pagina".
- **Analytics terze parti:** Nessuno (coerente con `request.md` Sezione 8 e privacy GDPR).

---

## 11. Accessibilità (a11y)

- Standard target: `WCAG 2.1 AA`.
- HTML semantico (`header`, `main`, `aside`, `footer`, `nav`), focus trap nei modali (`GuideModal`, `ChangelogModal`, `JoinNameModal`, `ConfirmDialog`), chiusura con `Esc`, navigazione tastiera sulle carte della mano (`button` nativi con `aria-pressed`), `aria-live="polite"` allo svelamento delle carte.
- Verifica automatica tramite `eslint-plugin-jsx-a11y` in CI.

---

## 12. Internazionalizzazione (i18n) e Localizzazione (l10n)

- **Lingue supportate:** Italiano (`it`), Inglese (`en`), Spagnolo (`es`), Francese (`fr`). Default automatico dalla lingua browser se supportata, fallback `en`.
- **Libreria:** `i18next` + `react-i18next` con 4 dizionari JSON completi (`it.json`, `en.json`, `es.json`, `fr.json`) inclusa l'intera Guida Planning Poker.
- **Formattazione:** Timestamp UTC convertiti in locale browser / `Europe/Rome` tramite `Intl.DateTimeFormat` e numeri tramite `Intl.NumberFormat`.

---

## 13. SEO, Metadati e Performance

- **SEO:** `<title>` e `<meta name="description">` contenenti sempre `SprintDeck` e `Planning Poker` (es. *SprintDeck — Planning Poker Online*), tag OpenGraph, `robots.txt` (`Disallow: /admin`, `Disallow: /room/`).
- **Performance:** Code splitting per rotta (`React.lazy` per l'intera sezione `/admin` e `Recharts`, così i partecipanti della stanza non scaricano mai il bundle admin), immagini `.webp` con dimensioni esplicite.
- **Budget target:** Initial JS bundle `< 180 KB` gzip, LCP `< 2.5s`, CLS `< 0.1`.

---

## 14. Strategia di Test Frontend

- **Unit test (`Vitest`):** `storage.ts` (TTL 30gg / 120gg), `formatters.ts`, validatori Zod.
- **Component test (`Testing Library`):** `SessionCreateWizard` (incluso Reset default), `PokerCard`, `RoundStatsBanner`, `ContactPage`, `PlanningPokerGuideModal`.
- **End-to-End (`Playwright`):** Flusso completo multi-browser (Moderatore crea sessione → Partecipante entra via link → votano → auto-reveal + statistiche → Moderatore resetta/accetta/esporta → Contatti → Login e Dashboard Admin) su Desktop (`1280×800`) e Mobile (`375×812`).

---

## 15. Build, Packaging e Distribuzione

- **Artefatto di build:** Bundle statico Vite in `frontend/dist/`, copiato dallo script di build root dentro il pacchetto `dist/` auto-installante (vedi `infrastructure.md` Sezione 8.1).
- **Variabili client-safe:** Solo `VITE_API_BASE_URL` (default `/api/v1`, documentata in `infrastructure.md` Sezione 4.2).

---

## 16. Questioni Aperte

Nessuna questione aperta bloccante.
