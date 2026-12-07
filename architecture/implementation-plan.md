# IMPLEMENTATION PLAN — Registro Decisioni (ADR) e Piano di Sviluppo

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** tutti i file di specifica precedenti

---

## 1. Registro delle Decisioni Architetturali (ADR)

| ID | Decisione | Alternative considerate | Motivazione / Trade-off | Impatto (file correlati) | Stato |
|---|---|---|---|---|---|
| `ADR-001` | Backend PHP 8.3+ monolite modulare con Slim 4 + PDO nativo | Laravel, Symfony, Node.js | Leggero, zero dipendenze pesanti, ideale per VPS condiviso Nginx + PHP-FPM con pieno controllo su SQL, sicurezza e memoria | `architecture-backend.md`, `coding-standards.md` | `Approvato` |
| `ADR-002` | MariaDB 10.11+ come unico datastore (inclusi `admin_sessions` e `rate_limits`), PK intere `BIGINT UNSIGNED` e `created_at`/`updated_at` automatici UTC | PostgreSQL, MariaDB + Redis | Vincolo utente MariaDB; evitare Redis riduce superficie operativa sul VPS condiviso mantenendo latenze `< 10ms` ai volumi target | `database-schema.md`, `infrastructure.md` | `Approvato` |
| `ADR-003` | Runner migrazioni SQL custom in PHP (`backend/bin/migrate.php`) con coppie `up.sql`/`down.sql` scritte a mano e `GET_LOCK` MariaDB | Phinx, Doctrine Migrations, golang-migrate | Zero binari esterni da installare sul VPS, SQL 100% leggibile e modificabile a mano, verifica automatica `up -> down -> up` | `database-schema.md`, `architecture-backend.md`, `coding-standards.md` | `Approvato` |
| `ADR-004` | Frontend React 19 + TypeScript strict + Vite 6 + Tailwind CSS v4 + TanStack Query + React Hook Form/Zod + i18next | Next.js SSR, Vue | Vincolo utente React + TypeScript; SPA statica servita direttamente da Nginx con zero runtime Node in produzione sul VPS | `architecture-frontend.md`, `design-spec.md` | `Approvato` |
| `ADR-005` | Sincronizzazione stanza via polling HTTP completo (`GET .../state`, default `3s` configurabile) con presenza offline a `15s` | WebSocket (Ratchet/Swoole), SSE | Scelta esplicita utente per v1; massima compatibilità con PHP-FPM standard su VPS senza daemon persistenti; WebSocket/SSE pianificati in `FR-015` | `functional-spec.md`, `api-spec.md`, `architecture-frontend.md` | `Approvato` |
| `ADR-006` | Auth duale: passwordless GUID `session_token` + `user_token` (`localStorage` 30gg) per stanze; login dedicato Argon2id + cookie `HttpOnly; SameSite=Strict` + CSRF per Admin | JWT in localStorage per admin, account utenti | Elimina ogni attrito per i team rispettando Preset Sicurezza B sul pannello amministrativo | `security.md`, `api-spec.md`, `architecture-backend.md` | `Approvato` |
| `ADR-007` | Configurazione BE in `backend/config/config.json` (gitignored, fuori webroot) con template `config.template.json` non distruttivo all'installazione | `.env` 12-Factor, config in DB | Scelta esplicita utente (`request.md` Sezione 9.2); consente upgrade ripetuti sul VPS senza sovrascrivere credenziali né password admin autogenerata | `infrastructure.md`, `security.md`, `architecture-backend.md` | `Approvato` |
| `ADR-008` | Packaging `dist/` auto-installante tramite script root (`build.sh` / `build.ps1`, default `production`, `--env test`) + archivio `.tar.gz` + `dist/install.sh` non invasivo | Docker Compose, rsync manuale | Scelta esplicita utente (`request.md` Sezione 9.1); garantisce convivenza sicura multi-app sul VPS senza mai toccare `/etc/nginx` o `/etc/systemd` | `infrastructure.md`, `coding-standards.md` | `Approvato` |
| `ADR-009` | Versionamento SemVer SSOT in file `VERSION` + changelog strutturato `changelog.json` esposto via `/api/v1/changelog` e modale footer | Solo `CHANGELOG.md`, solo Git tags | Scelta esplicita utente (`request.md` Sezione 10.1); tracciabilità continua e visibilità immediata "Novità" in UI | `coding-standards.md`, `api-spec.md`, `architecture-frontend.md` | `Approvato` |
| `ADR-010` | Illustrazioni carte statiche `.webp` (dorso + sfondi fronte) con valore della carta renderizzato via CSS | Immagini `.webp` separate per ogni singolo numero/taglia | Massima leggibilità ad alto contrasto in Light/Dark mode, bundle ultraleggero e compatibilità immediata con tutti i 5 mazzi e limiti personalizzati | `design-spec.md`, `architecture-frontend.md` | `Approvato` |
| `ADR-011` | Hub Real-Time self-hosted **Centrifugo** condiviso multi-app su `127.0.0.1:8000` (namespace `sprintdeck`) con pattern **Push-to-Invalidate**, `heartbeat` leggero e fallback automatico al polling HTTP | SSE diretto in PHP-FPM, Mercure, Pusher/Ably cloud | Evita saturazione worker PHP-FPM su VPS condiviso, zero servizi esterni, isolamento multi-app tramite namespace e JWT scoped per canale, zero leak voti/PII, installazione condizionale idempotente in `install.sh` | `functional-spec.md`, `api-spec.md`, `security.md`, `architecture-backend.md`, `architecture-frontend.md`, `infrastructure.md` | `Approvato` |

---

## 2. Assunzioni e Registro dei Rischi

### 2.1 Assunzioni esplicite

| ID | Assunzione | Se fosse falsa, cosa cambia | Confermata dall'utente? |
|---|---|---|---|
| `ASM-001` | Sul VPS è disponibile `PHP 8.3+` con `pdo_mysql`, `mbstring`, `openssl` e `MariaDB 10.11+` | Se PHP fosse `8.1`/`8.2` si adatta il vincolo `composer.json` e si evitano sintassi 8.3-only; se MariaDB `< 10.11` si sostituisce `ADD COLUMN IF NOT EXISTS` con check condizionale | `Sì — 2026-12-06` |
| `ASM-002` | La modalità di invio email attiva su `LuigiFiorelli` usa SMTP autenticato o `mail()` locale via PHPMailer | `PhpMailerAdapter` supporta entrambi i driver (`smtp` e `mail`) configurabili in `backend/config/config.json` senza modificare codice | `Sì — 2026-12-06` |
| `ASM-003` | In caso di equidistanza della media tra due carte del mazzo, `nearestDeckValue` seleziona la carta superiore (stima prudenziale, `BR-005`) | Basterebbe cambiare il criterio di tie-breaking in `RoundStatisticsCalculator` | `Sì — 2026-12-06` |

### 2.2 Rischi tecnici e operativi e mitigazioni

| ID | Rischio | Probabilità / Impatto | Strategia di mitigazione |
|---|---|---|---|
| `RSK-001` | Race condition su due ultimi voti simultanei che innescano auto-reveal | Media / Medio | Transazione MariaDB InnoDB con `SELECT ... FROM rounds WHERE id = :id FOR UPDATE` (`BR-007`) |
| `RSK-002` | Stored XSS o CSV Formula Injection tramite titoli/nomi/messaggi inseriti dagli utenti | Media / Alto | `InputSanitizer` universale server-side (`BR-011`), auto-escaping React (no `dangerouslySetInnerHTML`), `CsvSanitizer` (`BR-012`), test di sicurezza automatici |
| `RSK-003` | Indisponibilità temporanea server SMTP durante invio form Contatti | Bassa / Medio | Salvataggio garantito in `contact_messages` prima dell'invio SMTP, timeout `10s`, registrazione `email_sent = 0` ed `email_error` |
| `RSK-004` | Esposizione accidentale di `backend/config/config.json` via Nginx | Bassa / Critico | `config.json` fuori dalla webroot pubblica (`backend/public/`), permessi `0640`, template Nginx con `deny all` su file sensibili |

### 2.3 Scelte e Deroghe Confermate Consapevolmente dall'Utente

| ID | Scelta utente | Avviso / Conseguenze comunicate dall'AI | Alternative proposte | Confermata dall'utente |
|---|---|---|---|---|
| `OVR-001` | 2FA/MFA non attiva per l'utente Amministratore in v1 (`SEC-DER-001`) | Maggiore esposizione in caso di furto password su account privilegiato | TOTP 2FA obbligatoria per Admin; mitigata con password ≥ 24 char autogenerata Argon2id + rate limit `5/15min` + cookie `HttpOnly; SameSite=Strict` + audit log | `Sì — 2026-12-06` |

---

## 3. Strategia di Repository e Scaffolding Iniziale

- **Organizzazione repository:** Monorepo unico con root pulita.
- **Struttura radice del repository:**
```text
PlanningPoker/
├── architecture/            # Specifiche SSOT, mockup, state, changes (AI Harness)
├── harness/                 # Playbook, protocolli, validatore (AI Harness)
├── backend/                 # API PHP 8.3 + Slim 4 + PDO + PHPMailer + tests
├── frontend/                # SPA React 19 + TypeScript + Vite + Tailwind + tests
├── migrations/              # Coppie SQL idempotenti 000001_*.up.sql / .down.sql
├── scripts/                 # install.sh (copiato in dist/ dalla build)
├── infra/
│   └── system-setup/        # Template manuali Nginx, cron cleanup, backup DB (mai eseguiti automaticamente)
├── .github/
│   ├── copilot-instructions.md
│   └── workflows/ci.yml
├── build.sh                 # Script build Linux/CI (default production, --env test)
├── build.ps1                # Script build Windows PowerShell (default production, -Env test)
├── VERSION                  # SSOT versione SemVer (0.1.0)
├── changelog.json           # Changelog strutturato esposto in UI/API
├── .editorconfig
├── .gitignore
└── README.md
```
- **File fondativi da creare per primi (Bootstrap M0):** `.gitignore`, `.editorconfig`, `VERSION`, `changelog.json`, `README.md`, `backend/composer.json`, `backend/config/config.template.json`, `frontend/package.json`, `.github/workflows/ci.yml`.

---

## 4. Roadmap di Implementazione a Milestone

### Milestone 0 — Fondamenta, Configurazione, Scaffolding e CI
- **Obiettivo:** Repository monorepo inizializzato, configurazione JSON `backend/config/config.template.json` con validazione fail-fast, endpoint `/api/v1/health/live`, `/api/v1/health/ready`, `/api/v1/changelog`, `/api/v1/config/public`, linting/typecheck/test runner verdi per BE e FE, `VERSION` (`0.1.0`), `changelog.json` e pipeline CI base.
- **Requisiti coperti:** Setup infrastrutturale (`infrastructure.md`, `coding-standards.md`), base `FR-011` (versione e changelog API).
- **Task:**
  - [x] Creare `.gitignore`, `.editorconfig`, `VERSION` (`0.1.0`), `changelog.json` (voce iniziale `0.1.0`) e `README.md`
  - [x] Inizializzare `backend/` (Composer, Slim 4, Monolog, PHPStan level 8, php-cs-fixer, PHPUnit 11) + `backend/config/config.template.json` + `AppConfig` fail-fast
  - [x] Implementare `GET /api/v1/health/live`, `GET /api/v1/health/ready`, `GET /api/v1/config/public`, `GET /api/v1/changelog` + middleware `RequestId`, `SecurityHeaders`, `Cors`, `JsonBodyLimit`, `ErrorHandler`
  - [x] Inizializzare `frontend/` (Vite 6, React 19, TypeScript strict, Tailwind CSS v4, ESLint, Prettier, Vitest, i18next scheletro)
  - [x] Configurare `.github/workflows/ci.yml`
- **Criteri di verifica (Gate M0):**
  - Lint, format check, typecheck, unit test e build verdi su BE e FE.
  - Verifica Runtime Reale: BE avviato e `GET /api/v1/health/live` + `/api/v1/changelog` rispondono `200 OK` con versione `0.1.0`; FE dev server risponde senza errori console.
  - `python harness/scripts/validate_harness.py --mode all --require-approved` termina con exit code `0`.

### Milestone 1 — Database Schema, Migrazioni `up`/`down`, Seed e Sicurezza Base (Auth Admin & Sanitizer)
- **Obiettivo:** Schema MariaDB completo con PK intere e `created_at`/`updated_at` automatici, runner `migrate.php` con test `up -> down -> up`, seed idempotente, `InputSanitizer` universale, `RateLimiter`, autenticazione Admin (`FR-013`) e middleware RBAC.
- **Requisiti coperti:** `FR-013`, `BR-011` (`database-schema.md`, `security.md`).
- **Task:**
  - [x] Implementare `backend/bin/migrate.php` (`up`, `down`, `status`, `verify`) con `GET_LOCK` e tabella `schema_migrations`
  - [x] Scrivere `migrations/000001_init_schema.up.sql` e `.down.sql` con tutte le 8 tabelle applicative (`PK BIGINT UNSIGNED`, `created_at`/`updated_at` automatici MariaDB)
  - [x] Implementare `backend/bin/seed.php` idempotente e `backend/bin/hash-password.php`
  - [x] Implementare `InputSanitizer`, `CsvSanitizer`, `RateLimiter` (su `rate_limits`) e `AuditRepository`
  - [x] Implementare `POST /api/v1/admin/login`, `POST /api/v1/admin/logout`, `GET /api/v1/admin/me` (Argon2id, cookie `HttpOnly; SameSite=Strict`, CSRF, rate limit `5/15min`)
  - [x] Scrivere unit test `InputSanitizer`/`CsvSanitizer` + integration/security test auth Admin (`401`, rate limit, CSRF, verifica aggiornamento automatico `updated_at`)
- **Criteri di verifica (Gate M1):**
  - `php backend/bin/migrate.php verify` (`up -> down -> up` + riesecuzione idempotente) verde su MariaDB pulito; `seed.php` eseguito 2 volte senza duplicati.
  - Suite PHPUnit auth + sicurezza verde al 100%.

### Milestone 2 — Core Backend Planning Poker (Sessioni, Polling, Votazione, Statistiche, Modalità Completa & Export)
- **Obiettivo:** Implementazione completa di tutti gli endpoint di stanza, logica pura mazzi/statistiche/consigli, presenza online/offline, ban, modalità Completa multi-turno ed export CSV/JSON.
- **Requisiti coperti:** `FR-002`, `FR-003`, `FR-004`, `FR-005`, `FR-006`, `FR-007`, `FR-008`, `FR-009`, `BR-001`..`BR-012`.
- **Task:**
  - [x] Implementare moduli puri `Deck` (5 mazzi configurabili, `BR-004`) e `Stats` (`RoundStatisticsCalculator` + `AdviceEngine`, `BR-005`, `BR-006`) con unit test completi
  - [x] Implementare `Session` (`POST /sessions`, `POST /join`, `GET /state` con `last_seen_at` e offline `15s`, `POST /ban`, `GET /export` CSV/JSON anti-formula)
  - [x] Implementare `Round` (`PUT /vote` con `SELECT ... FOR UPDATE` e auto-reveal, `POST /reveal`, `POST /reset`, `POST /rounds`, `POST /activate`, `POST /accept`)
  - [x] Scrivere integration test completi + test negativi sicurezza (`403` partecipante su azioni moderatore, `403` bannato, cross-session IDOR, XSS/SQLi/CSV injection, scadenza 60gg `410`)
- **Criteri di verifica (Gate M2):**
  - Tutti gli unit, integration e security test BE verdi (`coverage >= 85%` su core).
  - Verifica Runtime Reale: flusso end-to-end API su ambiente avviato con MariaDB reale.
  - Review Gate (`harness/protocols/review-protocol.md`) su milestone critica Backend → `PASS`.

### Milestone 3 — Backend Contatti (SMTP) e Dashboard Amministrativa
- **Obiettivo:** Completare API Contatti con `PhpMailerAdapter` e tutti gli endpoint della Dashboard Amministratore + script CLI `cleanup-sessions.php`.
- **Requisiti coperti:** `FR-012`, `FR-014`, `BR-010`.
- **Task:**
  - [x] Implementare `MailerInterface`, `PhpMailerAdapter` (`smtp`/`mail` configurabile) e `InMemoryMailer`
  - [x] Implementare `POST /api/v1/contact` (sanitizzazione, anti-header-injection, honeypot, rate limit `5/15min`, salvataggio DB + invio SMTP con fallback)
  - [x] Implementare `GET /api/v1/admin/dashboard`, `GET /admin/sessions`, `POST /admin/sessions/cleanup`, `GET/PATCH/DELETE /admin/contacts`, `GET /admin/audit-logs`
  - [x] Implementare `backend/bin/cleanup-sessions.php` (`--dry-run`)
  - [x] Scrivere integration & security test per contatti (incluso fallback errore SMTP e header injection) e tutte le API Admin
- **Criteri di verifica (Gate M3):**
  - Tutti i test BE verdi; `cleanup-sessions.php --dry-run` ed esecuzione reale verificati su MariaDB.

### Milestone 4 — Frontend Design System, Asset `.webp`, Home, Stanza Live, Guida, i18n, Contatti & Admin UI
- **Obiettivo:** Implementazione completa della SPA React + TypeScript conforme a `design-spec.md`, `architecture-frontend.md` e ai mockup approvati, con carte `.webp` + overlay CSS, 4 lingue (`IT`/`EN`/`ES`/`FR`), Light/Dark mode, Guida integrata, Changelog, Contatti e Dashboard Admin.
- **Requisiti coperti:** `FR-001`, `FR-002`, `FR-003`, `FR-004`, `FR-005`, `FR-006`, `FR-007`, `FR-008`, `FR-009`, `FR-010`, `FR-011`, `FR-012`, `FR-013`, `FR-014`, `FR-016` *(aggiunto in `CR-005`)*.
- **Task:**
  - [x] Creare token CSS Light/Dark (`tokens.css`), script anti-FOUC, componenti Design System core (`Button`, `Input`, `Modal`, `Card`, `Badge`, `Toast`, `DataTable`, `Skeleton`, `EmptyState`) e dizionari i18n completi (`it`, `en`, `es`, `fr`)
  - [x] Generare/ottimizzare gli asset `.webp` delle carte (`card-back.webp`, `card-face-numeric.webp`, `card-face-special.webp`, `card-face-tshirt.webp`) e i logo SVG
  - [x] Implementare Home SEO (`/`) + Wizard creazione (`/create` con persistenza `localStorage` 120 gg e Reset default)
  - [x] Implementare Stanza Live (`/room/:sessionToken`: JoinNameModal, PokerCard `.webp`+CSS con flip 3D, polling 3s, ParticipantSidebar online/offline + ban, RoundStatsBanner + consigli, RoundsNavigator Completa + accettazione + export CSV/JSON)
  - [x] Implementare `PlanningPokerGuideModal`, `ChangelogModal` (dal footer), `ContactPage` (`/contact`), `AdminLoginPage` (`/admin/login`) e `AdminDashboardPage` (`/admin` lazy-loaded con Recharts)
  - [x] Scrivere test unit/component (`Vitest` + `Testing Library`) e test E2E (`Playwright` multi-browser Desktop `1280px` e Mobile `375px`)
- **Criteri di verifica (Gate M4):**
  - Lint, format, typecheck, Vitest, Vite build e Playwright E2E verdi.
  - Verifica Runtime Reale UI su Desktop (`1280px+`) e Mobile (`375px`) in Light e Dark mode: zero errori console, zero 4xx/5xx inattesi, Checklist Design QA superata.

### Milestone 5 — Build & Deploy Packaging (`dist/`), Hardening, Documentazione e Review Finale
- **Obiettivo:** Completare script di build root (`build.sh` / `build.ps1`), installer non invasivo (`scripts/install.sh`), template manuali VPS (`infra/system-setup/`), audit sicurezza finale e Review Gate indipendente pre-rilascio.
- **Requisiti coperti:** NFR (`functional-spec.md`), `security.md`, `infrastructure.md` Sezione 8.1.
- **Task:**
  - [x] Implementare `build.sh` e `build.ps1` (default `production`, `--env test`), creazione archivio `.tar.gz`, pulizia file sciolti e copia di `dist/install.sh`
  - [x] Implementare `scripts/install.sh` non invasivo (copy-if-missing `config.json` con generazione password admin Argon2id, `migrate.php up`, zero modifiche a file di sistema condivisi)
  - [x] Creare template manuali in `infra/system-setup/` (`nginx-sprintdeck.conf.example`, `cron-cleanup.example`, `backup-db.sh.example`)
  - [x] Eseguire SCA (`composer audit`, `npm audit`), verifica security headers/CSP/CORS, test pacchetto `dist/` (entrambe le modalità `production` e `test`) e dry-run installer su directory isolata
  - [x] Aggiornare `README.md`, `VERSION` (`1.0.0`), `changelog.json` ed eseguire Review Gate indipendente (`harness/protocols/review-protocol.md`)
- **Criteri di verifica (Gate M5 — Prontezza Rilascio):**
  - `./build.sh` e `./build.sh --env test` (e `build.ps1`) producono in `dist/` esclusivamente archivio `.tar.gz` + `install.sh`.
  - Test installer in directory isolata conferma: creazione `config.json` con password Argon2id al 1° run e **nessuna sovrascrittura** al 2° run.
  - `python harness/scripts/validate_harness.py --mode all --require-approved` → exit code `0`.
  - Adversarial QA Review indipendente → verdetto `PASS`.

---

## 5. Checklist di Accettazione Finale (End-to-End)

- [x] Ogni requisito `MVP` (`FR-001`..`FR-014`) soddisfa tutti i criteri Given/When/Then ed è marcato `verified` con evidenze reali in `architecture/state/features.json`.
- [x] Tutti i comandi in `coding-standards.md` Sezione 10 e `python harness/scripts/validate_harness.py --mode all --require-approved` passano con exit code `0`.
- [x] Verifica runtime reale API + UI (Desktop `1280px` e Mobile `375px`) + pacchetto `dist/` superata.
- [x] Nessun segreto reale committato nel repository.
- [x] Test di sicurezza (`401`/`403`/IDOR/XSS/SQLi/CSV/Header Injection/Rate Limit) verdi al 100%.
- [x] Tutte le tabelle DB hanno PK intera e `created_at`/`updated_at` automatici; `migrate.php verify` (`up -> down -> up`) verde.
- [x] `VERSION` e `changelog.json` allineati e visibili in UI e `/api/v1/health/live`.
- [x] Review Report indipendente (`harness/protocols/review-protocol.md`) con verdetto `PASS`.
- [x] `progress.md`, `lessons-learned.md` e `HISTORY.md` aggiornati.

---

## 6. Questioni Aperte

Nessuna questione aperta bloccante; confermare le 3 assunzioni `ASM-001`, `ASM-002`, `ASM-003` e i 3 wireframe AI in `architecture/mockup/` prima di passare `Stato: APPROVATO` e avviare la Milestone 0.
