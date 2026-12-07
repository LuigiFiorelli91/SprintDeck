# ARCHITECTURE BACKEND — Specifica Architetturale Lato Server / Core

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `api-spec.md`, `security.md`

---

## 1. Stack Tecnologico e Dipendenze Chiave

### 1.1 Runtime e Framework
- **Linguaggio e versione pinnata:** `PHP 8.3+` (`declare(strict_types=1);` obbligatorio in ogni file PHP; compatibile con PHP-FPM 8.3/8.4 su VPS Linux)
- **Framework applicativo:** `Slim Framework 4.x` (`slim/slim ^4.14` + `slim/psr7 ^1.7`) — micro-framework PSR-7/PSR-15 leggero, zero magia globale, perfetto per Nginx + PHP-FPM su VPS condiviso.
- **Package manager & Build tool:** `Composer 2.x` (`composer.lock` committato).
- **Motivazione delle scelte (ADR):** Vedi `ADR-001`, `ADR-002`, `ADR-003` in `implementation-plan.md`.

### 1.2 Librerie chiave approvate

| Categoria | Libreria / Pacchetto | Versione / Range | Ruolo preciso |
|---|---|---|---|
| Micro-framework HTTP | `slim/slim` + `slim/psr7` | `^4.14` / `^1.7` | Routing REST, middleware PSR-15, Request/Response |
| Database Access | `ext-pdo` (`pdo_mysql`) | PHP stdlib | Query parametrizzate native su MariaDB (no ORM pesante) |
| Email / SMTP | `phpmailer/phpmailer` | `^7.0` | Invio email form Contatti (driver `smtp` o `mail` VPS, allineato a `LuigiFiorelli`) |
| Logging strutturato | `monolog/monolog` | `^3.7` | Log JSON strutturati con `requestId` e redaction |
| UUID / Token CSPRNG | `ramsey/uuid` | `^4.7` | Generazione e validazione rigorosa UUIDv4 (`session_token`, `user_token`) |
| Analisi statica (dev) | `phpstan/phpstan` | `^1.12` | Typechecking statico livello 8 |
| Code Style (dev) | `friendsofphp/php-cs-fixer` | `^3.64` | Formattazione PSR-12 automatica |
| Testing (dev) | `phpunit/phpunit` | `^11.4` | Unit, Integration e Security API tests |

---

## 2. Stile Architetturale e Suddivisione Moduli

- **Modello architetturale:** `Monolite modulare` a layer puliti (Controller → Service/Domain → Repository), con separazione netta della logica di business pura (calcolo mazzi, statistiche, consigli, sanitizzazione) dall'I/O MariaDB/SMTP.
- **Motivazione:** Semplicità operativa per team ridotto su singolo VPS Nginx + PHP-FPM, bassissimo consumo RAM, altissima testabilità unitaria senza dipendenze esterne.

### 2.1 Diagramma dei componenti e dipendenze

```mermaid
flowchart TB
    Client["React SPA (Polling + Actions)"] --> Nginx["Nginx Reverse Proxy"]
    Nginx --> PublicEntry["backend/public/index.php (PHP-FPM)"]
    PublicEntry --> MW["Middleware Pipeline (RequestId, Headers/CORS, BodyLimit, RateLimit, Auth)"]
    MW --> Controllers["HTTP Controllers (Input Validation + DTO Mapping)"]
    Controllers --> Services["Domain Services (Sessions, Rounds, Stats, Contact, Admin)"]
    Services --> Repos["PDO Repositories (Parameterized SQL)"]
    Services --> MailAdapter["MailerPort (PHPMailer / Mock)"]
    Services --> RealtimeAdapter["RealtimePublisherInterface (Centrifugo / Null)"]
    Repos --> DB[("MariaDB")]
```

### 2.2 Mappa dei moduli di dominio e confini

| Modulo | Responsabilità (cosa fa) | Cosa NON fa | Dipendenze interne consentite |
|---|---|---|---|
| `Config` | Caricamento e validazione fail-fast di `backend/config/config.json`, lettura `VERSION` e `changelog.json` | Query DB o rendering HTTP | — |
| `Security` | `InputSanitizer`, `RateLimiter`, `AdminAuthService`, `CsrfValidator`, middleware auth/RBAC/headers | Logica di Planning Poker | `Config`, `Audit` |
| `Deck` | Definizione dei 5 mazzi (`BR-004`), costruzione mazzo da `deck_config`, validazione carta | Accesso DB | — |
| `Stats` | Calcolo puro di media, valore più vicino, moda, distribuzione, `spreadSteps` e `adviceCode` (`BR-005`, `BR-006`) | Accesso DB | `Deck` |
| `Session` | Creazione sessione, join/nome, polling stato, presence online/offline (`15s`), ban, export CSV/JSON | Logica admin/contatti | `Deck`, `Stats`, `Audit`, `Config` |
| `Round` | Voto (con `SELECT ... FOR UPDATE` + auto-reveal), reveal manuale, reset, creazione/navigazione/accettazione turni | Autenticazione admin | `Deck`, `Stats`, `Audit` |
| `Contact` | Validazione/sanitizzazione form contatti, salvataggio DB, invio email via `MailerPort` | Autenticazione stanze | `Security`, `Audit`, `Mail` |
| `Admin` | Login/logout admin, KPI dashboard, lista sessioni, cleanup sessioni scadute (`60 gg`), gestione messaggi, audit log | Votazione stanze | `Security`, `Audit`, `Config` |
| `Audit` | Scrittura append-only e lettura paginata su `audit_logs` | Logica di dominio | `Database` |

- **Regola sui confini tra moduli:** Un modulo accede ai dati di un altro solo tramite il suo Service o Repository dedicato; i moduli puri `Deck` e `Stats` non hanno alcuna dipendenza da PDO o HTTP.

---

## 3. Struttura del Progetto

```text
backend/
├── bin/
│   ├── migrate.php              # Runner CLI migrazioni SQL (up | down | status | verify)
│   ├── seed.php                 # Seed demo idempotente (solo dev/local)
│   ├── cleanup-sessions.php     # Pulizia CLI sessioni scadute (schedulabile via cron)
│   └── hash-password.php        # Helper CLI generazione hash Argon2id per config.json
├── config/
│   ├── config.template.json     # Template versionato in Git (nessun segreto reale)
│   └── config.json              # Configurazione reale locale/VPS (GITIGNORED, permessi 0640)
├── public/
│   └── index.php                # Unico file esposto da Nginx PHP-FPM (bootstrap Slim)
├── src/
│   ├── AppFactory.php           # Composizione app DI + routes + middleware (testabile in-process)
│   ├── Config/
│   │   ├── AppConfig.php        # Value object tipizzato + validazione fail-fast
│   │   └── VersionProvider.php  # Lettura VERSION e changelog.json
│   ├── Common/
│   │   ├── Database.php         # Factory PDO (UTC, emulated prepares off, exception mode)
│   │   ├── Exception/           # AppException, ValidationException, ForbiddenException, ConflictException...
│   │   ├── Middleware/          # RequestId, SecurityHeaders, Cors, JsonBodyLimit, ErrorHandler, RateLimit, Auth
│   │   ├── Security/            # InputSanitizer, CsvSanitizer, TokenValidator
│   │   └── LoggerFactory.php    # Monolog JSON con redaction
│   ├── Modules/
│   │   ├── Deck/                # DeckPreset, DeckBuilder
│   │   ├── Stats/               # RoundStatisticsCalculator, AdviceEngine
│   │   ├── Session/             # SessionController, SessionService, SessionRepository, ExportService
│   │   ├── Round/               # RoundController, RoundService, RoundRepository
│   │   ├── Contact/             # ContactController, ContactService, ContactRepository
│   │   ├── Admin/               # AdminController, AdminAuthService, AdminDashboardService, AdminRepository
│   │   ├── Audit/               # AuditRepository
│   │   └── System/              # HealthController, PublicConfigController, ChangelogController
│   └── Integrations/
│       ├── Mail/                # MailerInterface, PhpMailerAdapter, NullMailerAdapter (test)
│       └── Realtime/            # RealtimePublisherInterface, CentrifugoPublisher, NullRealtimePublisher, CentrifugoTokenGenerator
├── tests/
│   ├── Unit/                    # Deck, Stats, Advice, InputSanitizer, CsvSanitizer
│   ├── Integration/             # API + MariaDB test (inclusi 401/403/IDOR/XSS/SQLi/CSV)
│   └── Support/                 # TestAppFactory, DatabaseTestHelper
├── composer.json
├── composer.lock
├── phpstan.neon
├── .php-cs-fixer.dist.php
└── phpunit.xml.dist
```

---

## 4. Strati, Dependency Injection e Flusso di una Richiesta

- **Controller / Transport layer:** Estrae payload JSON e header, valida formato base, chiama il Service e serializza la risposta nell'envelope standard (`api-spec.md` Sezione 2.2) — **zero logica di business nei controller**.
- **Service / Use Case layer:** Implementa le regole `BR-001`..`BR-012`, orchestra le transazioni DB, verifica stato/ruoli e registra gli eventi in `audit_logs`.
- **Repository / Data Access layer:** Incapsula tutte le query PDO parametrizzate; nessun SQL sparso nei controller o nei service.
- **DTO & Validazione ai confini:** Ogni input passa attraverso `InputSanitizer` + validatori dedicati con allowlist esplicita dei campi; la serializzazione in uscita usa mapper espliciti che non includono mai `user_token` altrui né campi interni sensibili.
- **Dependency Injection:** Constructor injection manuale esplicita in `AppFactory::create(AppConfig $config, ?MailerInterface $mailer = null)` — zero reflection overhead, sostituzione immediata di `MailerInterface` nei test.

---

## 5. Gestione Errori e Risposte

- **Gerarchia di errori di dominio:** `AppException` (base) → `BadRequestException (400)`, `UnauthorizedException (401)`, `ForbiddenException (403)`, `NotFoundException (404)`, `ConflictException (409)`, `GoneException (410)`, `ValidationException (422, con array details)`, `RateLimitException (429, con retryAfter)`.
- **Error Handler centralizzato:** Middleware globale Slim che intercetta `AppException` (mappandola al payload `error.{code, message, details, requestId}` di `api-spec.md`) e ogni `\Throwable` inattesa (loggando stacktrace su Monolog e restituendo `500 INTERNAL_ERROR` generico senza dettagli interni).

---

## 6. Integrazione Autenticazione e Autorizzazione

- **Pipeline middleware:** `ErrorHandler` → `RequestIdMiddleware` → `SecurityHeadersMiddleware` → `CorsMiddleware` → `JsonBodyLimitMiddleware (64KB)` → `RateLimitMiddleware` → `[SessionAuthMiddleware / ModeratorGuardMiddleware / AdminAuthMiddleware + CsrfMiddleware]` → `Controller`.
- **Contesto richiesta:** Attributi PSR-7 tipizzati sulla `ServerRequestInterface` (`requestId`, `sessionContext`, `participantContext`, `adminSession`).
- **Prevenzione IDOR:** Ogni query di stanza risolve prima `session.id` da `sessionToken` e vincola tutte le query successive con `AND session_id = :sessionId`.

---

## 7. Persistenza, Transazioni e Concorrenza

- **Pattern di accesso dati:** Repository Pattern su PDO nativo; caricamento dello stato stanza in polling eseguito con al massimo 3 query indicizzate (`sessions`, `participants`, `rounds` + `votes` del turno attivo) — zero N+1.
- **Gestione transazioni:** `Database::transaction(callable $fn)` usato per: creazione sessione + turni iniziali + moderatore; voto + controllo auto-reveal con `SELECT ... FROM rounds WHERE id = :id FOR UPDATE`; ban partecipante + rimozione voto; accettazione turno.

---

## 8. Gestione File Upload e Download

- **Upload:** Non applicabile — nessun upload file utente previsto.
- **Download Export (`FR-009`):** `ExportService` genera in streaming/memoria i payload `text/csv; charset=utf-8` (con UTF-8 BOM e `CsvSanitizer` anti-formula `BR-012`) e `application/json; charset=utf-8` con header `Content-Disposition: attachment; filename="sprintdeck-session-<shortToken>.<ext>"`.

---

## 9. Comunicazione, Integrazioni Esterne e Resilienza

- **Pattern Adapter / Port:** `MailerInterface` con `PhpMailerAdapter` (supporta modalità `smtp` con TLS/auth e modalità `mail` nativa del VPS, configurabili in `backend/config/config.json`) e `NullMailerAdapter` / `InMemoryMailer` per test automatici.
- **Timeout obbligatori:** Connect timeout `5s`, command timeout `10s` su PHPMailer.
- **Graceful degradation:** Se l'invio SMTP fallisce su `POST /api/v1/contact`, l'eccezione viene catturata, salvata in `contact_messages.email_error` (troncata e senza segreti) e loggata, preservando il messaggio su MariaDB.

---

## 10. Cache

Non applicabile — ai volumi stimati (1–100 utenti, < 35 req/s) MariaDB InnoDB con indici mirati risponde in `< 10ms` sul polling senza introdurre Redis o complessità di invalidazione sul VPS condiviso.

---

## 11. Job Asincroni, Worker e Pianificazione

- **Strumento:** Cron standard di sistema sul VPS (opzionale, configurabile dall'operatore — mai installato automaticamente in `/etc/cron*` dall'installer non invasivo) + trigger manuale dalla Dashboard Admin.
- **Catalogo job:**

| Nome Job | Trigger | Idempotente? | Retry & Gestione Errori | Descrizione |
|---|---|---|---|---|
| `cleanup-sessions.php` | Cron giornaliero (es. `03:00`) o click Admin | `Sì` | Log JSON + exit code `1` su errore DB | Elimina sessioni con `last_activity_at < NOW() - session_expiration_days`, sessioni admin scadute e bucket `rate_limits` scaduti |

---

## 12. Configurazione, Health Check e Ciclo di Vita

- **Validazione configurazione allo startup (Fail-Fast):** `AppConfig::fromFile()` verifica l'esistenza di `backend/config/config.json`, decodifica JSON con `JSON_THROW_ON_ERROR` e valida tutti i campi obbligatori (DB, polling `1..30s`, offline `5..120s`, scadenza sessioni `1..365gg`, hash Argon2id admin, parametri mail).
- **Health Checks:** `GET /api/v1/health/live` (200 + `VERSION`) e `GET /api/v1/health/ready` (verifica `SELECT 1` su MariaDB + `VERSION`, 503 se DB irraggiungibile).
- **Graceful Shutdown:** Gestito nativamente da PHP-FPM (`process_control_timeout`).

---

## 13. Osservabilità Applicativa

- **Structured Logging:** Monolog su file rotante `backend/logs/app.log` (o `php://stderr` in locale/CI) in formato JSON con `timestamp`, `level`, `requestId`, `event`, `durationMs`, `httpStatus`.
- **Redaction obbligatoria:** Processor Monolog che oscura chiavi `password`, `token`, `cookie`, `authorization`, `smtp_password`, `sender_email`.

---

## 14. Architettura AI / LLM, Prompt Versioning ed Evals

Non applicabile — nessuna funzionalità AI/LLM a runtime prevista.

---

## 15. Strategia di Test Backend

- **Unit test (`tests/Unit/`):** `DeckBuilder`, `RoundStatisticsCalculator`, `AdviceEngine`, `InputSanitizer`, `CsvSanitizer`, `AppConfig` (target coverage `>= 85%` su logica core).
- **Integration test (`tests/Integration/`):** Chiamate HTTP Slim in-process contro MariaDB di test reale (creazione sessione, join, polling, presenza offline con clock iniettabile, voto + auto-reveal, ban, modalità Completa multi-turno, export CSV/JSON, contatti, dashboard admin).
- **Security & Auth test:** Suite dedicata per `401` su `/admin/*`, `403` su azioni Moderatore da Partecipante, `403` su partecipante bannato, cross-session IDOR, payload XSS/SQLi/Header Injection/CSV Formula Injection, rate limiting.
- **Mock servizi esterni:** `InMemoryMailer` iniettato in `AppFactory::create()`.

---

## 16. Questioni Aperte

Nessuna questione aperta bloccante.
