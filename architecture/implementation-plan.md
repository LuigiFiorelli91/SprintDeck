# IMPLEMENTATION PLAN — Registro Decisioni (ADR) e Piano di Sviluppo

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** tutti i file di specifica precedenti

> **Scopo:** consolidare le decisioni architetturali (ADR), le assunzioni, i
> rischi e fornire all'**AI sviluppatrice** (o al team) una roadmap ordinata,
> incrementale e verificabile per costruire l'infrastruttura e l'applicazione
> senza ambiguità.
>
> **Istruzioni per l'AI (Fase 1):** compila questo documento **per ultimo**,
> verificando che ogni requisito `MVP` di `functional-spec.md` sia coperto da
> almeno una milestone e che ogni scelta rilevante presa nei documenti
> precedenti abbia un ADR registrato qui.
>
> **Istruzioni per l'AI (Fase 2 — Sviluppo):** segui le milestone in ordine
> stretto. Per ogni milestone, completa tutti i task, esegui i **Comandi di
> Verifica** e la **Verifica Runtime Reale** indicati, aggiorna le caselle
> `- [x]` insieme a `architecture/state/features.json` e `architecture/state/progress.md` solo dopo
> che tutti i check passano. Per il Profilo `FULL` (e sulle milestone critiche
> in `STANDARD`), supera anche il **Review Gate indipendente**
> (`harness/protocols/review-protocol.md`) prima di procedere.
> Per il Profilo `LITE`, condensa la roadmap in 1–3 milestone snelle.

---

## 1. Registro delle Decisioni Architetturali (ADR)

Tracciare tutte le decisioni rilevanti (stack, pattern architetturale, DB,
autenticazione, hosting, monorepo vs polyrepo, librerie chiave, compromessi).

| ID | Decisione | Alternative considerate | Motivazione / Trade-off | Impatto (file correlati) | Stato |
|---|---|---|---|---|---|
| `ADR-001` | `[es. Monolite modulare in TypeScript + NestJS / Python + FastAPI]` | `[Microservizi, Serverless]` | `[Semplicità operativa per team ridotto, basso costo, facile evoluzione]` | `architecture-backend.md`, `infrastructure.md` | `[Proposto / Approvato]` |
| `ADR-002` | `[es. PostgreSQL 16 come DBMS unico + Redis solo se...]` | `[MongoDB, MySQL]` | `[Dati relazionali, integrità ACID, eccellente supporto JSONB e full-text]` | `database-schema.md` | `[Proposto / Approvato]` |
| `ADR-003` | `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 2. Assunzioni e Registro dei Rischi

### 2.1 Assunzioni esplicite
*(Decisioni prese su punti delegati dall'utente con `"proponi tu"` o non specificati in `request.md`.)*

| ID | Assunzione | Se fosse falsa, cosa cambia | Confermata dall'utente? |
|---|---|---|---|
| `ASM-001` | `[...]` | `[...]` | `[Sì / Da confermare]` |

### 2.2 Rischi tecnici e operativi e mitigazioni
| ID | Rischio | Probabilità / Impatto | Strategia di mitigazione |
|---|---|---|---|
| `RSK-001` | `[es. Indisponibilità provider esterno pagamenti/email]` | `[Bassa / Alto]` | `[Code asincrone con retry, idempotenza, graceful degradation]` |
| `RSK-002` | `[...]` | `[...]` | `[...]` |

### 2.3 Scelte e Deroghe Confermate Consapevolmente dall'Utente
*(Registrare qui eventuali scelte incoerenti o deroghe rispetto alle raccomandazioni dell'AI su cui l'utente, informato di motivazioni e conseguenze, ha confermato la propria decisione finale. Se nessuna, scrivere `Nessuna deroga`.)*

| ID | Scelta utente | Avviso / Conseguenze comunicate dall'AI | Alternative proposte | Confermata dall'utente |
|---|---|---|---|---|
| `OVR-001` | `[...]` | `[...]` | `[...]` | `[Sì — YYYY-MM-DD]` |

---

## 3. Strategia di Repository e Scaffolding Iniziale

- **Organizzazione repository:** `[Monorepo | Polyrepo | Singolo progetto]`
- **Struttura radice del repository:**
```text
[...]  (albero root del repo: apps/, packages/, infra/, docs/, .github/, docker-compose.yml, ecc.)
```
- **File fondativi da creare per primi (Bootstrap):**
  - `[es. .gitignore, .editorconfig, .env.example, docker-compose.yml, README di progetto, configurazioni lint/format/typecheck, CI workflow]`

---

## 4. Roadmap di Implementazione a Milestone

> Ogni milestone deve produrre un incremento **compilabile, eseguibile e
> testabile** (vertical slice dove possibile). Adatta il numero di milestone
> alla complessità reale del progetto.

### Milestone 0 — Fondamenta, Infrastruttura Locale e CI
- **Obiettivo:** repository inizializzato, ambiente locale riproducibile con un
  solo comando, linting/typecheck/test runner funzionanti, pipeline CI attiva.
- **Requisiti coperti:** Setup infrastrutturale (`infrastructure.md`, `coding-standards.md`)
- **Task:**
  - [ ] Inizializzare struttura directory, package manager, versioni runtime pinnate, **versione iniziale app** (es. `0.1.0`) e **file changelog** (se selezionato, con voce iniziale strutturata)
  - [ ] Configurare linter, formatter, typechecker e pre-commit hook
  - [ ] Configurare il sistema di configurazioni scelto in `request.md` Sezione 9.2 (es. cartella `config/` nel BE con file template + logica copy-if-missing non distruttiva, oppure `.env.example`) e validazione fail-fast allo startup
  - [ ] Configurare `docker-compose.yml` (DB, eventuali servizi locali/mail catcher) e `Dockerfile`
  - [ ] Implementare endpoint `/health/live` e `/health/ready` (con esposizione versione corrente) + logging strutturato
  - [ ] Configurare pipeline CI base (lint, typecheck, test, build)
- **Criteri di verifica (Gate M0):**
  - `[es. docker compose up -d && <cmd:lint> && <cmd:typecheck> && <cmd:test> && <cmd:build> passano con exit code 0]`
  - `[Verifica Runtime Reale: app avviata realmente e GET /health/ready risponde 200 OK con versione iniziale]`
  - `[Validatore Harness: python harness/scripts/validate_harness.py --mode all passa con exit code 0]`

### Milestone 1 — Modello Dati, Migrazioni, Seed e Sicurezza Base (Auth & RBAC)
- **Obiettivo:** schema DB completo migrato, seed idempotente, autenticazione,
  gestione sessioni e middleware di autorizzazione funzionanti e testati.
- **Requisiti coperti:** `[FR-...]` (`database-schema.md`, `security.md`, `api-spec.md`)
- **Task:**
  - [ ] Configurare il sistema di migrazioni idempotenti (`up` + `down`, modificabili a mano) e creare la migrazione di bootstrap (inclusa funzione/trigger automatici `updated_at`)
  - [ ] Creare lo schema iniziale con **chiavi primarie intere** e colonne automatiche `created_at`/`updated_at` su ogni tabella, con script `up` e `down` retrocompatibili
  - [ ] Creare script di seed idempotente (ruoli, utente admin/demo per dev)
  - [ ] Implementare flussi di autenticazione, hashing, sessione/token e rate limiting coerenti con il **Preset di sicurezza** in `security.md`
  - [ ] Implementare middleware/guard RBAC/ABAC e isolamento tenant (se multi-tenant)
  - [ ] Scrivere test di integrazione auth + **test negativi di autorizzazione (401/403/IDOR)** + test automatici su aggiornamento automatico `updated_at`
- **Criteri di verifica (Gate M1):**
  - `[es. Ciclo db:migrate:up -> db:migrate:down -> db:migrate:up e riesecuzione idempotente su DB pulito verdi; seed ripetuto 2 volte senza errori]`
  - `[es. Verifica che ogni tabella abbia PK intera e created_at/updated_at automatici a livello DB]`
  - `[es. Suite test auth, Preset di sicurezza e controllo accessi verde al 100%]`

### Milestone 2 — Core Domain e API Principali (MVP Backend)
- **Obiettivo:** implementazione delle funzionalità core di business, validazioni,
  macchine a stati ed endpoint principali definiti in `api-spec.md`.
- **Requisiti coperti:** `[FR-..., BR-...]`
- **Task:**
  - [ ] [...]
  - [ ] [...]
  - [ ] Scrivere unit test per regole di business e integration test per ogni endpoint
- **Criteri di verifica (Gate M2):**
  - `[es. Tutti i test unit/integration verdi; OpenAPI/contratti coerenti con api-spec.md]`
  - `[Verifica Runtime Reale: chiamate reali agli endpoint/comandi core su ambiente avviato]`
  - `[Review Gate (se Profilo FULL o richiesto): harness/protocols/review-protocol.md -> PASS]`

### Milestone 3 — Interfaccia Client Core (MVP Frontend / CLI)
> *(Se solo API/backend senza UI, marcare `Non applicabile — solo backend`.)*
- **Obiettivo:** shell applicativa, design system base, autenticazione client,
  schermate core con gestione completa di stati loading/empty/error/form.
- **Requisiti coperti:** `[FR-...]` (`design-spec.md`, `architecture-frontend.md`)
- **Task:**
  - [ ] [...]
  - [ ] [...]
  - [ ] Scrivere test componenti e test E2E sui flussi critici principali
- **Criteri di verifica (Gate M3):**
  - `[es. Build frontend ok, test component/E2E verdi, nessun errore console/a11y critico, Checklist Design QA di design-spec.md Sezione 9 superata]`
  - `[Verifica Runtime Reale UI: app avviata nel browser/Playwright su Mobile 375px e Desktop 1280px+ con zero errori console e zero chiamate 4xx/5xx inattese]`
  - `[Review Gate (se Profilo FULL o richiesto): harness/protocols/review-protocol.md -> PASS]`

### Milestone 4 — Integrazioni Esterne, Job Asincroni, File e Notifiche
- **Obiettivo:** completare integrazioni terze (email, pagamenti, storage,
  webhook, AI, worker) con mock/adapter testabili.
- **Requisiti coperti:** `[FR-...]`
- **Task:**
  - [ ] [...]
  - [ ] Scrivere test con mock/sandbox dei provider esterni e verifica idempotenza webhook
- **Criteri di verifica (Gate M4):**
  - `[...]`

### Milestone 5 — Hardening, Osservabilità, Performance e Prontezza Produzione
- **Obiettivo:** verifica finale sicurezza, performance, backup/IaC, documentazione
  operativa e smoke test di produzione.
- **Requisiti coperti:** NFR (`functional-spec.md`), `security.md`, `infrastructure.md`
- **Task:**
  - [ ] Verificare security headers, CORS, rate limit, secret scan e dependency audit (SCA)
  - [ ] Verificare metriche, log strutturati (nessuna PII/segreto nei log) e alert
  - [ ] Completare configurazione IaC / deploy pipeline, script di build/deploy (es. script di build in root + `dist/` installer non invasivo se scelto in `request.md` 9.1) e procedura di rollback
  - [ ] Aggiornare `README` operativo di progetto (setup, comandi, deploy, troubleshooting)
- **Criteri di verifica (Gate M5 — Prontezza Rilascio):**
  - `[...]`

---

## 5. Checklist di Accettazione Finale (End-to-End)

Prima di dichiarare il progetto completato, l'AI sviluppatrice DEVE verificare:
- [ ] Ogni requisito `MVP` (`FR-XXX`) in `functional-spec.md` soddisfa tutti i suoi criteri Given/When/Then ed è marcato `verified` con evidenze reali in `architecture/state/features.json`.
- [ ] Tutti i comandi standard in `coding-standards.md` (`lint`, `typecheck`, `test`, `build`) e `python harness/scripts/validate_harness.py --mode all` passano senza errori e senza test gaming.
- [ ] L'applicazione si avvia da zero in locale seguendo le istruzioni del `README` senza interventi manuali non documentati e supera la **verifica runtime reale** (API/UI/CLI).
- [ ] Nessun segreto, credenziale o chiave reale è committato nel repository.
- [ ] I test di autorizzazione (inclusi casi negativi 401/403 e prevenzione IDOR) e tutti i controlli del **Preset di sicurezza** scelto in `security.md` passano.
- [ ] Ogni tabella del DB usa **chiavi primarie intere** e colonne **`created_at`/`updated_at` automatiche a livello DB**; tutte le migrazioni hanno script **`up` e `down` idempotenti e retrocompatibili** e superano il test `up -> down -> up`.
- [ ] La **versione dell'applicazione** è aggiornata coerentemente alle modifiche effettuate e la strategia **changelog** scelta (incluso il file con *versione, data, titolo ed elenco puntato* se attivo) è popolata e allineata.
- [ ] Il **Review Report indipendente** (`harness/protocols/review-protocol.md`) riporta verdetto `PASS` (obbligatorio in `STANDARD` / `FULL`).
- [ ] `architecture/state/progress.md` e `architecture/state/lessons-learned.md` sono aggiornati e non esiste nessuna divergenza non documentata rispetto a `architecture/`.

---

## 6. Questioni Aperte

- [ ] [...]
