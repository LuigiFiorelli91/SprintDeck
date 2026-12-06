# ARCHITECTURE BACKEND — Specifica Architetturale Lato Server / Core

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO | NON APPLICABILE]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `api-spec.md`, `security.md`

> **Scopo:** definire in modo concreto stack, librerie, architettura interna,
> organizzazione dei moduli, pattern di persistenza, validazione, resilienza,
> job asincroni e test del backend (o della logica core per app CLI/desktop).
>
> **Istruzioni per l'AI:**
> - Non duplicare il catalogo endpoint (sta in `api-spec.md`), né la matrice
>   permessi (sta in `security.md`), né la topologia cloud/CI-CD (sta in
>   `infrastructure.md`): fai riferimento esplicito a quei file.
> - Compila con precisione la **Tabella delle Librerie Chiave (Sezione 1.2)**
>   così l'AI sviluppatrice sa esattamente quali dipendenze installare.
> - Se l'applicazione non ha backend (es. sito statico puro), imposta lo stato
>   a `NON APPLICABILE` con motivazione.

---

## 1. Stack Tecnologico e Dipendenze Chiave

### 1.1 Runtime e Framework
- **Linguaggio e versione pinnata:** `[es. TypeScript 5.x su Node.js 22 LTS | Python 3.12 | Go 1.23 | Java 21]`
- **Framework applicativo:** `[es. Fastify / NestJS / FastAPI / Spring Boot / Gin / ...]`
- **Package manager & Build tool:** `[es. pnpm 9 / uv / Maven / Cargo]`
- **Motivazione delle scelte (ADR):** `[es. Vedi ADR-001 in implementation-plan.md]`

### 1.2 Librerie chiave approvate
| Categoria | Libreria / Pacchetto | Versione / Range | Ruolo preciso |
|---|---|---|---|
| ORM / Query Builder | `[...]` | `[...]` | `[Accesso DB e migrazioni]` |
| Validazione schemi | `[es. Zod / Pydantic v2]` | `[...]` | `[Validazione input API, DTO ed env]` |
| Autenticazione / Crypto | `[...]` | `[...]` | `[Password hashing Argon2id, JWT/sessioni]` |
| Logging strutturato | `[es. Pino / structlog]` | `[...]` | `[Log JSON con requestId]` |
| HTTP Client outbound | `[...]` | `[...]` | `[Chiamate a servizi esterni con timeout/retry]` |
| Mail / Queue / Storage SDK | `[...]` | `[...]` | `[...]` |
| Testing | `[es. Vitest + Supertest / pytest + httpx]` | `[...]` | `[Unit e Integration test]` |

---

## 2. Stile Architetturale e Suddivisione Moduli

- **Modello architetturale:** `[Monolite modulare | Clean/Hexagonal Architecture | Microservizi | Serverless | CLI Core]`
- **Motivazione:** [...]

### 2.1 Diagramma dei componenti e dipendenze

```mermaid
flowchart TB
    Client["Client (Web/Mobile/API Consumer)"] --> Gateway["HTTP Layer / Routers / Middleware"]
    Gateway --> Validation["Input Validation & Auth Guard"]
    Validation --> Modules["Domain Modules (Services / Use Cases)"]
    Modules --> Repo["Repositories / Data Access"]
    Modules --> Adapters["External Service Adapters"]
    Repo --> DB[("Database")]
    Modules --> Queue["Async Queue / Worker"]
```

### 2.2 Mappa dei moduli di dominio e confini
| Modulo | Responsabilità (cosa fa) | Cosa NON fa | Dipendenze interne consentite |
|---|---|---|---|
| `auth` | `[Registrazione, login, sessioni, token]` | `[Gestione profili business complessi]` | `users`, `notifications` |
| `[modulo_core]` | `[...]` | `[...]` | `[...]` |

- **Regola sui confini tra moduli:** `[es. un modulo accede ai dati di un altro solo tramite il suo Service/Facade pubblico, mai interrogandone direttamente le tabelle/repository]`

---

## 3. Struttura del Progetto

Albero completo delle directory del backend con il ruolo di ciascuna:

```text
backend/
├── src/
│   ├── config/          # Validazione fail-fast env e configurazione
│   ├── common/          # Errori custom, middleware globali, logger, utility pure
│   ├── db/              # Client DB, schema, migrazioni, seed
│   ├── modules/         # Moduli feature-based (es. auth/, users/, ...)
│   │   └── <modulo>/
│   │       ├── <modulo>.controller.ts
│   │       ├── <modulo>.service.ts
│   │       ├── <modulo>.repository.ts
│   │       ├── <modulo>.schema.ts   # Validazione e DTO
│   │       └── <modulo>.test.ts
│   ├── integrations/    # Adapter verso servizi esterni (email, pagamenti, storage, AI)
│   ├── jobs/            # Worker asincroni e task pianificati
│   ├── app.ts           # Composizione app (testabile senza ascolto porta)
│   └── server.ts        # Entrypoint avvio HTTP + graceful shutdown
├── tests/               # Integration & E2E API test
└── [...]
```

---

## 4. Strati, Dependency Injection e Flusso di una Richiesta

- **Controller / Transport layer:** `[Parsing HTTP/CLI, validazione schema, chiamata al service, mapping risposta — ZERO logica di business]`
- **Service / Use Case layer:** `[Orchestrazione logica di business, regole BR-XXX, transazioni, emissione eventi, controllo autorizzazione di dominio]`
- **Repository / Data Access layer:** `[Query tipizzate verso DB, applicazione automatica filtro tenant_id / soft-delete]`
- **Domain / Entity & Value Objects:** `[Tipi di dominio, invarianti, macchine a stati]`
- **DTO & Validazione ai confini:** `[Validazione rigorosa in ingresso con stripping campi sconosciuti; serializzazione esplicita in uscita per non esporre mai campi sensibili come password_hash]`
- **Dependency Injection:** `[es. Constructor injection manuale / container DI — tutti i service ricevono interfacce per facilitare il mocking nei test]`

---

## 5. Gestione Errori e Risposte

> Formato esatto del payload di errore e codici in `api-spec.md`.

- **Gerarchia di errori di dominio:** `[es. AppError base -> ValidationError (422), UnauthorizedError (401), ForbiddenError (403), NotFoundError (404), ConflictError (409), ExternalServiceError (502/503)]`
- **Error Handler centralizzato:** `[Middleware globale che intercetta ogni eccezione, mappa AppError al formato api-spec.md, logga stacktrace per 5xx e restituisce messaggio generico sicuro al client]`
- **Gestione eccezioni non catturate (`uncaughtException` / `unhandledRejection`):** `[Log critico + chiusura controllata per restart sicuro dal runtime]`

---

## 6. Integrazione Autenticazione e Autorizzazione

> Specifiche complete di sicurezza, hashing e matrice permessi in `security.md`.

- **Pipeline middleware/guard:** `[RequestId -> Security Headers/CORS -> Rate Limiter -> Auth Middleware -> Tenant Context -> RBAC Guard -> Controller]`
- **Contesto richiesta (Request Context):** `[Oggetto tipizzato con userId, roles, tenantId, requestId propagato tramite argomento esplicito o AsyncLocalStorage/context]`
- **Prevenzione IDOR nel backend:** `[Ogni query per ID include sempre il vincolo di ownership/tenantId a livello di repository o service]`

---

## 7. Persistenza, Transazioni e Concorrenza

> Schema completo in `database-schema.md`.

- **Pattern di accesso dati:** `[es. Repository pattern sopra ORM/Query Builder; niente query N+1]`
- **Gestione transazioni:** `[Unit of Work / transazione esplicita nei Service per operazioni multi-tabella; livello isolamento default READ COMMITTED, SERIALIZABLE o row-lock dove necessario]`
- **Idempotenza operazioni critiche:** `[Gestione header Idempotency-Key su pagamenti/creazioni sensibili]`
- **Transactional Outbox (se applicabile):** `[es. scrittura evento in tabella outbox nella stessa transazione DB per garantire pubblicazione affidabile]`

---

## 8. Gestione File Upload e Download

> Se non previsto, `Non applicabile — [motivo]`.

- **Flusso upload:** `[es. Presigned URL verso S3/R2 oppure streaming controllato sul backend]`
- **Validazioni obbligatorie:** `[Dimensione massima, allowlist estensioni + verifica magic bytes MIME, sanitizzazione nome file]`

---

## 9. Comunicazione, Integrazioni Esterne e Resilienza

> Contratti servizi esterni in `api-spec.md`.

- **Pattern Adapter / Port:** `[Ogni servizio terzo (email, pagamenti, AI, ERP) è incapsulato dietro un'interfaccia con implementazione reale + implementazione mock/in-memory per dev e test]`
- **Timeout obbligatori:** `[Nessuna chiamata HTTP esterna senza timeout esplicito, es. connect 3s / read 10s]`
- **Retry & Circuit Breaker:** `[Retry con exponential backoff + jitter solo su errori transitori 5xx/network e operazioni idempotenti; circuit breaker su dipendenze instabili]`
- **Comunicazione interna asincrona:** `[es. Event bus in-process | Coda Redis/RabbitMQ]`

---

## 10. Cache

> Se non necessaria nell'MVP, scrivere `Non applicabile — [motivo]`.

- **Livelli e tecnologia:** `[es. Redis / In-memory LRU]`
- **Dati cachati e TTL:** [...]
- **Convenzione chiavi:** `[es. app:<env>:<tenant>:<risorsa>:<id>]`
- **Strategia di invalidazione:** `[es. Write-through / invalidazione esplicita su mutazione + TTL di sicurezza]`

---

## 11. Job Asincroni, Worker e Pianificazione

> Se non presenti, scrivere `Non applicabile — [motivo]`.

- **Strumento / Runtime worker:** `[es. BullMQ / Celery / Cron / Cloud Scheduler]`
- **Catalogo job:**

| Nome Job | Trigger (Evento / Cron) | Idempotente? | Retry & Dead Letter Queue | Descrizione |
|---|---|---|---|---|
| `[es. send_email]` | `[Evento]` | `[Sì]` | `[5 tentativi backoff -> DLQ]` | `[Invio email transazionali]` |
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 12. Configurazione, Health Check e Ciclo di Vita

> Elenco completo delle variabili d'ambiente in `infrastructure.md`.

- **Validazione configurazione allo startup (Fail-Fast):** `[All'avvio l'app valida tutte le env richieste con schema tipizzato; se ne manca una critica termina immediatamente con errore leggibile]`
- **Health Checks:** `[Implementazione /health/live e /health/ready come da api-spec.md]`
- **Graceful Shutdown:** `[Gestione SIGTERM/SIGINT: smette di accettare nuove connessioni, completa le richieste in corso entro timeout es. 15s, chiude pool DB/Redis/worker e termina con exit 0]`

---

## 13. Osservabilità Applicativa

> Stack centralizzato di raccolta, dashboard e alerting in `infrastructure.md`.

- **Structured Logging:** `[JSON strutturato, livelli DEBUG/INFO/WARN/ERROR, campi obbligatori: timestamp, level, requestId, userId/tenantId (se presenti), durationMs, event]`
- **Redaction obbligatoria:** `[Mascheramento automatico nei log di password, token, cookie, header Authorization, chiavi API e dati PII sensibili]`
- **Metriche e Tracing applicativi:** `[es. OpenTelemetry / middleware conteggio richieste, latenze p95, errori 4xx/5xx]`

---

## 14. Architettura AI / LLM, Prompt Versioning ed Evals *(se applicabile)*

> Se l'applicazione non integra funzionalità AI/LLM, scrivere `Non applicabile — nessuna funzionalità AI/LLM prevista`. Per sicurezza LLM/RAG e protezione PII, vedi `security.md` Sezione 7.3.

- **Provider, modelli e strategia di fallback:** `[es. Modello primario + modello fallback economico/veloce in caso di 429/5xx o timeout, dietro interfaccia Adapter]`
- **Prompt Management & Versioning:** `[I prompt di sistema e i template sono file versionati in codice (es. src/prompts/<nome>.v1.md) con changelog, MAI stringhe sparse nei controller]`
- **Output strutturato e validazione:** `[JSON Schema / Structured Outputs validati con Zod/Pydantic + retry controllato con messaggio di riparazione in caso di schema mismatch]`
- **Streaming, Timeout e Controllo Costi/Token:** `[es. SSE streaming per UX chat; max_tokens esplicito; budget giornaliero/mensile per tenant/utente; caching semantico o esatto dove sicuro]`
- **Dataset di Evals e Test di Regressione Qualità:**
  - `[Golden dataset versionato in tests/evals/ con casi tipici, edge case e tentativi di prompt injection]`
  - `[Metriche target: es. accuracy/groundedness >= 90%, formato JSON valido 100%, latenza p95 < Xs, costo medio/richiesta < $Y]`
  - `[Esecuzione evals in CI su modifiche ai prompt/modelli, con mock deterministico negli unit test ordinari]`
- **Tracing e Osservabilità LLM:** `[Log di model, promptVersion, latencyMs, inputTokens, outputTokens, estimatedCost, outcome — senza loggare PII in chiaro]`

---

## 15. Strategia di Test Backend

> Convenzioni generali e comandi in `coding-standards.md`.

- **Unit test:** `[Logica di business pura, regole BR-XXX, validatori, macchine a stati — veloci, senza DB]`
- **Integration test:** `[Endpoint API completi contro DB reale effimero/containerizzato (es. Testcontainers o DB test dedicato) con rollback/reset tra test]`
- **Security & Auth test:** `[Test espliciti per accessi non autenticati (401), ruoli non autorizzati (403) e isolamento dati tra utenti/tenant (IDOR)]`
- **Mock servizi esterni:** `[Stub/mock deterministico a livello HTTP o adapter per email, pagamenti, AI, webhook]`

---

## 16. Questioni Aperte

- [ ] [...]
