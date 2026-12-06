# CODING STANDARDS — Standard di Sviluppo, Guardrail e Contratto Comandi

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `architecture-backend.md`, `architecture-frontend.md`, `infrastructure.md`

---

## 1. Lingua, Stile e Formattazione

- **Lingua del codice (identificatori, file, commenti, commit, log tecnici):** `Inglese` (coerente con `request.md` Sezione 10).
- **Lingua testi rivolti all'utente (UI, messaggi errore localizzati, guida):** Multilingua `IT`, `EN`, `ES`, `FR` tramite `i18next` (nessuna stringa utente hardcoded nei componenti React).
- **Guida di stile di riferimento:**
  - Backend (PHP 8.3+): `PSR-12` + `declare(strict_types=1);` + `PHPStan` livello 8.
  - Frontend (TypeScript 5.x + React 19): `TypeScript strict` + `ESLint 9` flat config (`@typescript-eslint`, `react-hooks`, `jsx-a11y`).
- **Formattazione automatica:** `php-cs-fixer` (BE) e `Prettier` (FE).
- **Impostazioni `.editorconfig`:** UTF-8, LF line endings (inclusi `*.sh`), indentazione `4` spazi per PHP e `2` spazi per TS/TSX/JSON/CSS/YAML, newline finale obbligatoria.

---

## 2. Convenzioni di Denominazione

| Elemento | Convenzione | Esempio |
|---|---|---|
| Variabili, funzioni, metodi (PHP & TS) | `camelCase` | `calculateStatistics`, `pollingIntervalSeconds` |
| Classi, tipi, interfacce, componenti React | `PascalCase` | `SessionService`, `PokerCard`, `RoundStatsBanner` |
| Costanti globali / Config env | `UPPER_SNAKE_CASE` | `MAX_ROUNDS_PER_SESSION`, `VITE_API_BASE_URL` |
| File sorgente PHP | `PascalCase.php` (PSR-4) | `SessionController.php`, `DeckBuilder.php` |
| File sorgente TS/React | `PascalCase.tsx` (componenti) / `camelCase.ts` (lib/hook) | `PokerCard.tsx`, `apiClient.ts` |
| Directory / Moduli | `PascalCase` in `backend/src/` (PSR-4), `kebab-case` in `frontend/src/` | `Modules/Session`, `features/room` |
| Tabelle e colonne DB | `snake_case` (vedi `database-schema.md`) | `contact_messages`, `last_seen_at` |
| Campi payload API JSON | `camelCase` (vedi `api-spec.md`) | `sessionToken`, `nearestDeckValue` |

---

## 3. Principi di Struttura e Qualità del Codice

- **Organizzazione:** Vertical slices / moduli per dominio sia nel backend (`backend/src/Modules/*`) sia nel frontend (`frontend/src/features/*`).
- **Modularità e dimensioni:**
  - Funzioni/metodi mirati (`< 45` righe, max 3 livelli di annidamento, early return).
  - File coesi (refactoring se superano `~350` righe).
  - Logica di business pura (`Deck`, `Stats`, `Advice`, `InputSanitizer`, `CsvSanitizer`) sempre separata da PDO e HTTP.
- **Gestione dipendenze esterne:**
  - `composer.lock` e `package-lock.json` sempre committati.
  - Vietato aggiungere librerie esterne non approvate nelle specifiche senza conferma preventiva (`harness/start.md` Sezione 9.4).

---

## 4. Commenti e Documentazione

- **Regola d'oro:** Il codice spiega il *cosa*; i commenti spiegano il *perché* (es. regole `BR-005` arrotondamento prudenziale, protezione `BR-012` CSV Formula Injection).
- **PHPDoc / JSDoc:** Obbligatori su interfacce pubbliche (`MailerInterface`), tipi generici PHPStan e metodi che implementano regole di business `BR-XXX`.
- **Aggiornamento `README.md`:** Ogni nuovo comando, parametro in `config.template.json` o prerequisito operativo va documentato subito.

---

## 5. Gestione degli Errori

- **Mai silenziare errori:** Vietati `catch` vuoti.
- **Errori tipizzati:** Usare esclusivamente la gerarchia `AppException` definita in `architecture-backend.md` Sezione 5.
- **Fail-fast sui confini:** Validare `config.json` allo startup e ogni input HTTP/CLI al confine d'ingresso.
- **Messaggi sicuri:** Mai esporre stacktrace, query SQL o percorsi filesystem al client.

---

## 6. Linting, Analisi Statica e Type Checking

- **Linter & Formatter:**
  - BE: `friendsofphp/php-cs-fixer` (check) + `phpstan/phpstan` livello `8`.
  - FE: `eslint` 9 flat config + `prettier --check`.
- **Type Checker:** `phpstan` level 8 (BE) e `tsc --noEmit` con `strict: true`, `noUncheckedIndexedAccess: true` (FE).
- **Zero-warning policy in CI:** Lint, format check e typecheck bloccanti in CI.
- **Architectural Fitness Functions:**
  - Validatore automatico harness: `python harness/scripts/validate_harness.py --mode all --require-approved`.
  - Verifica automatica migrazioni: `php backend/bin/migrate.php verify` (`up -> down -> up` + controllo PK intere e `created_at`/`updated_at`).

---

## 7. Standard di Testing

- **Framework:** `PHPUnit 11` (BE) + `Vitest` & `Testing Library` (FE Unit/Component) + `Playwright` (E2E).
- **Convenzione file:** `*Test.php` in `backend/tests/Unit/` e `backend/tests/Integration/`; `*.test.ts(x)` in `frontend/src/`; `*.spec.ts` in `frontend/tests/e2e/`.
- **Pattern:** **Arrange – Act – Assert** con nomi descrittivi.
- **Determinismo:** Clock iniettabile (`ClockInterface`) nel backend per testare deterministicamente il timeout offline (`15s`) e la scadenza sessioni (`60gg`) senza `sleep()`.
- **Soglie minime:**
  - Logica core (`Deck`, `Stats`, `Advice`, `Sanitizer`): `>= 85%`.
  - Endpoint API e test negativi di sicurezza (`401`/`403`/IDOR/XSS/SQLi/CSV): `100%` degli endpoint protetti.
  - Flussi utente MVP E2E: copertura completa di creazione, join, votazione, svelamento, modalità Completa, export, contatti e Dashboard Admin.

---

## 8. Controllo Versione (Git), Versionamento App e Changelog

### 8.1 Git e Code Review
- **Strategia di branching:** Trunk-based (`main` sempre verde + branch brevi `feat/*`, `fix/*`, `chore/*`).
- **Convenzioni commit:** Conventional Commits (`feat(room): ...`, `fix(security): ...`, `chore(build): ...`).
- **`.gitignore` obbligatorio:** `backend/config/config.json`, `backend/vendor/`, `backend/logs/*.log`, `frontend/node_modules/`, `frontend/dist/`, `dist/`, `.phpunit.cache/`.

### 8.2 Versionamento dell'Applicazione (Obbligatorio ad ogni modifica — `ADR-009`)
- **Schema di versionamento:** Semantic Versioning `MAJOR.MINOR.PATCH` (`0.1.0` iniziale → `0.1.1` fix / `0.2.0` feature / `1.0.0` rilascio MVP produzione).
- **File sorgente unico della versione (SSOT):** File `VERSION` nella root del repository (letto a runtime dal BE e in build dal FE e da `build.sh`/`build.ps1`).
- **Esposizione della versione:** Footer UI (cliccabile per Changelog), `GET /api/v1/config/public`, `GET /api/v1/health/live`, `GET /api/v1/health/ready` e nome archivio `dist/sprintdeck-<env>-v<version>.tar.gz`.

### 8.3 Strategia di Supporto al Changelog
- **Modalità scelta dall'utente:** **File dedicato strutturato + visualizzazione integrata nell'app** (`request.md` Sezione 10.1).
- **Percorso e formato file:** `changelog.json` nella root del repository (array JSON ordinato dal più recente al più vecchio).
- **Esposizione nell'app:** `GET /api/v1/changelog` + modale **"Novità / Changelog"** aperta dal badge versione nel footer.
- **Campi obbligatori di ogni voce:** `version`, `date` (`YYYY-MM-DD`), `title`, `changes` (array di stringhe).

---

## 9. Guardrail Vincolanti per l'AI Sviluppatrice

1. **Nessun segreto o configurazione hardcoded:** leggere sempre da `backend/config/config.json` (BE) o `VITE_API_BASE_URL` (FE).
2. **Nessuna scorciatoia sui tipi o sul linter:** vietati `any`, `@ts-ignore`, `@phpstan-ignore-line`, `eslint-disable` ingiustificati.
3. **Nessun codice placeholder / stub dimenticato:** vietati `TODO` o dati mockati in produzione.
4. **Coerenza contrattuale rigorosa:** ogni modifica a DB/API/config resta sincronizzata con `migrations/`, `config.template.json`, tipi TS e test.
5. **Sicurezza by default:** ogni input passa per `InputSanitizer`, ogni query usa PDO prepared statements, ogni endpoint applica i middleware RBAC.
6. **Integrità schema DB e migrazioni:** solo PK intere `BIGINT UNSIGNED`, `created_at`/`updated_at` automatici MariaDB, migrazioni `up`/`down` idempotenti e append-only verificate con `up -> down -> up`.
7. **Versionamento e Changelog continui:** aggiornare `VERSION` e `changelog.json` ad ogni milestone/modifica.
8. **Verifica reale prima di dichiarare completato:** eseguire tutti i comandi della Sezione 10 + verifica runtime reale.
9. **Divieto assoluto di Test Gaming:** vietati `.skip`, `markTestSkipped`, assertion rimosse o soglie abbassate.
10. **Circuit Breaker Anti-Loop (3 tentativi)** e rispetto dei confini di autonomia (`harness/start.md` Sezione 9.4).
11. **Handoff e Memoria Multi-Sessione:** aggiornare `progress.md`, `features.json`, `lessons-learned.md` e `HISTORY.md`.

---

## 10. Contratto dei Comandi Standard (Command Contract)

| Scopo | Comando canonico | Note |
|---|---|---|
| Installazione dipendenze BE | `composer --working-dir=backend install` | Deterministico da `composer.lock` |
| Installazione dipendenze FE | `npm --prefix frontend ci` | Deterministico da `package-lock.json` |
| Avvio ambiente locale BE | `php -S 127.0.0.1:8080 -t backend/public` | API su `:8080` |
| Avvio ambiente locale FE | `npm --prefix frontend run dev` | Vite su `:5173` con proxy `/api` |
| Build di produzione FE | `npm --prefix frontend run build` | Bundle statico `frontend/dist/` |
| Build & Packaging deploy (`dist/`) | `./build.sh` (o `.\build.ps1`) / `--env test` | Default `production`; genera archivio `.tar.gz` + `install.sh` in `dist/` |
| Lint BE | `composer --working-dir=backend run lint` | `php-cs-fixer fix --dry-run --diff` |
| Lint FE | `npm --prefix frontend run lint` | `eslint .` (zero warning) |
| Format check FE | `npm --prefix frontend run format:check` | `prettier --check .` |
| Typecheck BE | `composer --working-dir=backend run typecheck` | `phpstan analyse --level=8` |
| Typecheck FE | `npm --prefix frontend run typecheck` | `tsc --noEmit` |
| Test Unit BE | `composer --working-dir=backend run test:unit` | PHPUnit `--testsuite Unit` |
| Test Integration & Security BE | `composer --working-dir=backend run test:integration` | PHPUnit `--testsuite Integration` su MariaDB test |
| Test Unit & Component FE | `npm --prefix frontend run test:unit` | Vitest + Testing Library |
| Test E2E | `npm --prefix frontend run test:e2e` | Playwright Desktop + Mobile |
| Applica migrazioni DB (`up`) | `php backend/bin/migrate.php up` | Idempotente con lock MariaDB |
| Rollback migrazione DB (`down`) | `php backend/bin/migrate.php down` | Rollback ultima migrazione |
| Verifica ciclo migrazioni | `php backend/bin/migrate.php verify` | `up -> down -> up` + verifica idempotenza |
| Seed DB (solo dev) | `php backend/bin/seed.php` | Idempotente |
| Security / Audit dipendenze | `composer --working-dir=backend audit` & `npm --prefix frontend audit --audit-level=high` | SCA in CI |
| Validazione meccanica Harness | `python harness/scripts/validate_harness.py --mode all` | Exit code `0` obbligatorio |

---

## 11. Definizione di "Done" (DoD)

Un task, una feature o una milestone è **DONE** solo quando:
1. Tutti i criteri Given/When/Then (`FR-XXX` / `BR-XXX`) sono soddisfatti.
2. Tutti i comandi della Sezione 10 (lint, format, typecheck, test, build, `validate_harness.py`) **e la verifica runtime reale** passano senza test gaming.
3. `VERSION`, `changelog.json`, `architecture/state/features.json`, `architecture/state/progress.md` e `architecture/implementation-plan.md` sono aggiornati.
4. Per le milestone critiche e prima del rilascio finale, il Review Gate (`harness/protocols/review-protocol.md`) restituisce `PASS`.

---

## 12. Questioni Aperte

Nessuna questione aperta bloccante.
