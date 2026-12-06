# CODING STANDARDS — Standard di Sviluppo, Guardrail e Contratto Comandi

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `architecture-backend.md`, `architecture-frontend.md`, `infrastructure.md`

> **Scopo:** definire convenzioni di codice, regole di qualità, tooling,
> strategia di test, workflow Git, **guardrail vincolanti per l'AI
> sviluppatrice** e il **contratto dei comandi eseguibili**. Garantisce codice
> coerente, pulito, sicuro e verificabile.
>
> **Istruzioni per l'AI:**
> - Ogni strumento (linter, formatter, typechecker, test runner) e ogni comando
>   nella **Tabella Comandi (Sezione 10)** deve corrispondere esattamente allo
>   stack definito in `architecture-backend.md` / `architecture-frontend.md` e
>   agli step CI di `infrastructure.md`.
> - Non lasciare regole vaghe: scrivi convenzioni concrete che si possono
>   verificare automaticamente.

---

## 1. Lingua, Stile e Formattazione

- **Lingua del codice (identificatori, file, commenti, commit, log tecnici):** `[Inglese | Italiano — coerente con request.md]`
- **Lingua testi rivolti all'utente (UI, messaggi errore utente, email):** `[Coerente con i18n in functional-spec.md]`
- **Guida di stile di riferimento:** `[es. TypeScript Strict + ESLint recommended | PEP 8 / Ruff | Effective Go]`
- **Formattazione automatica:** `[es. Prettier / Biome / Ruff format / gofmt — nessuna discussione manuale di stile]`
- **Impostazioni `.editorconfig`:** `[UTF-8, LF line endings, indentazione 2/4 spazi, newline finale]`

---

## 2. Convenzioni di Denominazione

| Elemento | Convenzione | Esempio |
|---|---|---|
| Variabili, funzioni, metodi | `[es. camelCase / snake_case]` | `[calculateTotal / calculate_total]` |
| Classi, tipi, interfacce, componenti UI | `[es. PascalCase]` | `[OrderService, UserCard]` |
| Costanti globali / Env var | `[es. UPPER_SNAKE_CASE]` | `[MAX_RETRY_COUNT, DATABASE_URL]` |
| File sorgente | `[es. kebab-case / snake_case / PascalCase per componenti]` | `[order.service.ts / order_service.py]` |
| Directory / Moduli | `[es. kebab-case / snake_case]` | `[user-profiles / user_profiles]` |
| Tabelle e colonne DB | `[Rinvio a database-schema.md]` | `[snake_case]` |
| Campi payload API | `[Rinvio a api-spec.md]` | `[camelCase / snake_case]` |

---

## 3. Principi di Struttura e Qualità del Codice

- **Organizzazione:** `[Feature-based / Vertical slices allineate ai moduli in architecture-backend.md e architecture-frontend.md]`
- **Modularità e dimensioni:**
  - Funzioni corte e focalizzate su una singola responsabilità (preferire < 40–50 righe, max 3 livelli di annidamento, usare early return).
  - File coesi (segnale di refactoring se superano ~300–400 righe).
  - Separare sempre la logica di business pura dall'I/O (DB, HTTP, filesystem) per massimizzare la testabilità.
- **Gestione import e dipendenze:**
  - `[es. Path alias chiari (@/...), ordinamento automatico import, divieto di dipendenze circolari e di import trasversali dentro internals di altri moduli]`
- **Monorepo / Codice condiviso (se applicabile):** `[es. Pacchetto packages/shared per tipi, enum e schemi di validazione condivisi tra BE e FE | Non applicabile]`
- **Gestione dipendenze esterne:**
  - Lockfile sempre committato.
  - Installare solo librerie approvate nelle specifiche architetturali (o giustificarne l'aggiunta prima di installarle).

---

## 4. Commenti e Documentazione

- **Regola d'oro:** il codice spiega il *cosa* (nomi espressivi e tipi precisi); i commenti spiegano il *perché* (vincoli di business, workaround, trade-off non ovvi).
- **Evitare:** commenti ridondanti che parafrasano la riga sotto e codice morto commentato (usare Git per la storia).
- **Docstring / JSDoc:** obbligatori su interfacce pubbliche, funzioni di libreria condivise e regole di business complesse (`BR-XXX`).
- **Aggiornamento `README`:** ogni nuovo comando, env var o prerequisito operativo va documentato immediatamente.

---

## 5. Gestione degli Errori

- **Mai silenziare errori:** vietati blocchi `catch` vuoti o che ignorano eccezioni senza gestirle o rilanciarle con contesto.
- **Errori tipizzati:** usare esclusivamente la gerarchia di errori applicativi definita in `architecture-backend.md` (e mappata in `api-spec.md`).
- **Fail-fast sui confini:** validare tutti gli input esterni (HTTP, env, file, webhook, risposte di API terze) appena entrano nel sistema.
- **Messaggi sicuri:** mai esporre stacktrace, query SQL o dettagli interni nelle risposte verso l'utente finale.

---

## 6. Linting, Analisi Statica e Type Checking

- **Linter:** `[es. ESLint 9 flat config / Biome / Ruff / golangci-lint]`
- **Type Checker:** `[es. tsc --noEmit con strict: true, noUncheckedIndexedAccess: true | mypy --strict / pyright]`
- **File di configurazione:** `[es. eslint.config.mjs, tsconfig.json, pyproject.toml]`
- **Zero-warning policy in CI:** `[Lint, format check e typecheck sono bloccanti in CI — build fallisce su qualsiasi errore]`
- **Architectural Fitness Functions (Guardrail Meccanici):**
  - `[es. Regole lint/import boundaries per impedire dipendenze circolari e import diretti negli internals di altri moduli]`
  - `[es. Verifica automatica su migrazioni DB: PK intere, colonne created_at/updated_at e coppia up/down]`
  - `[Validatore automatico harness: python harness/scripts/validate_harness.py --mode all]`

---

## 7. Standard di Testing

- **Framework e strumenti:** `[Allineati a architecture-backend.md e architecture-frontend.md]`
- **Convenzione file di test:** `[es. *.test.ts / test_*.py; unit test vicini al modulo, integration/e2e in tests/]`
- **Struttura test:** pattern **Arrange – Act – Assert** con nomi descrittivi del comportamento (`should reject cancellation within 24h of appointment`).
- **Determinismo:** zero `sleep` arbitrari nei test; usare clock/time mockabili, seed deterministici e DB isolato/transazionale.
- **Soglie di copertura minime:**
  - Logica di business core (`services` / `domain` / `BR-XXX`): `[es. >= 80%]`
  - Endpoint API critici e controlli di autorizzazione (inclusi casi 401/403/IDOR): `[100% dei percorsi critici]`
  - Flussi utente MVP (E2E): `[Copertura di tutti i flussi critici in functional-spec.md]`

---

## 8. Controllo Versione (Git), Versionamento App e Changelog

### 8.1 Git e Code Review
- **Strategia di branching:** `[es. Trunk-based (main sempre rilasciabile + branch brevi feat/*, fix/*, chore/*) | GitHub Flow]`
- **Convenzioni commit:** `[es. Conventional Commits: feat(scope): ..., fix(scope): ..., refactor(...): ..., test(...): ..., docs(...): ..., chore(...): ...]`
- **Cosa NON committare mai (`.gitignore`):** `.env`, `.env.local`, chiavi private (`*.pem`, `*.key`), build output, cache locali, database locali (`*.sqlite`), log.
- **Checklist di Review / Auto-Review prima di chiudere una PR o milestone:**
  - [ ] Rispetta le specifiche (`functional-spec`, `api-spec`, `database-schema`, `security`).
  - [ ] Nessun segreto hardcoded o PII nei log.
  - [ ] Input validati e controlli di autorizzazione/ownership presenti.
  - [ ] **Versione applicazione aggiornata** e **changelog aggiornato** (secondo Sezione 8.2).
  - [ ] Test aggiunti/aggiornati e tutti verdi.
  - [ ] Lint, format, typecheck e build verdi.

### 8.2 Versionamento dell'Applicazione (Obbligatorio ad ogni modifica)
- **Schema di versionamento:** `[es. Semantic Versioning MAJOR.MINOR.PATCH — es. 0.1.0 -> 0.1.1 (fix) / 0.2.0 (nuova feature) / 1.0.0 (prima release o breaking change)]`
- **File sorgente unico della versione (SSOT):** `[es. VERSION | package.json | pyproject.toml — sincronizzato tra tutti i moduli/app del repository]`
- **Regola di aggiornamento:** la versione DEVE essere incrementata **ad ogni modifica/task completato o rilascio** dell'applicazione sviluppata.
- **Esposizione della versione:** `[es. GET /health/live, CLI --version, footer/pagina Info in UI, tag release/immagine Docker]`

### 8.3 Strategia di Supporto al Changelog
- **Modalità scelta dall'utente:** `[File dedicato aggiornato ad ogni modifica (uso libero da parte dell'utente) | File dedicato + visualizzazione in UI/API | Generato da Git/Release | Gestito su DB/Backoffice | Nessun changelog]`
- **Percorso e formato file (se su file):** `[es. CHANGELOG.md | changelog.json | changelog.yaml | Non applicabile]`
- **Esposizione nell'app:** `[es. Nessuna (solo file gestito dall'utente) | Pagina/Modale "Novità" + GET /api/v1/changelog | Comando CLI --changelog]`
- **Campi obbligatori di ogni voce del Changelog:**
  1. **Versione** (allineata 1:1 alla versione corrente dell'app)
  2. **Data** (`YYYY-MM-DD`)
  3. **Titolo** (sintesi breve del rilascio/modifica)
  4. **Elenco puntato delle modifiche** (lista dettagliata e leggibile delle variazioni fatte)

> **Formato standard di riferimento — Markdown (`CHANGELOG.md`):**
> ```markdown
> ## [0.2.0] - 2026-11-27 — Gestione prenotazioni e notifiche email
> - Aggiunta creazione e cancellazione prenotazioni con vincolo 24 ore.
> - Integrato invio email automatico di conferma prenotazione.
> - Corretta validazione del fuso orario sul calendario.
> ```
>
> **Formato standard di riferimento — Strutturato (`changelog.json`, ideale se l'utente vorrà poi leggerlo o mostrarlo nell'app):**
> ```json
> [
>   {
>     "version": "0.2.0",
>     "date": "2026-11-27",
>     "title": "Gestione prenotazioni e notifiche email",
>     "changes": [
>       "Aggiunta creazione e cancellazione prenotazioni con vincolo 24 ore.",
>       "Integrato invio email automatico di conferma prenotazione.",
>       "Corretta validazione del fuso orario sul calendario."
>     ]
>   }
> ]
> ```

---

## 9. Guardrail Vincolanti per l'AI Sviluppatrice

L'agente AI che implementa il codice DEVE rispettare **senza eccezioni**
queste regole:

1. **Nessun segreto o configurazione hardcoded:** URL, porte, credenziali, chiavi API e soglie di ambiente vanno sempre letti dalla configurazione tipizzata (`.env`).
2. **Nessuna scorciatoia sui tipi o sul linter:** vietato usare `any`, `@ts-ignore`, `@ts-expect-error`, `# type: ignore`, `eslint-disable` o soppressioni analoghe salvo casi eccezionali documentati con commento esplicito.
3. **Nessun codice placeholder / stub dimenticato:** vietato consegnare funzioni vuote, dati finti hardcodati in produzione o commenti `// TODO: implementare` sui requisiti della milestone corrente.
4. **Coerenza contrattuale rigorosa:** ogni modifica a schema DB, endpoint API o env var deve restare sincronizzata con migrazioni, DTO/tipi, test e `.env.example`.
5. **Sicurezza by default:** ogni nuovo endpoint o query DB deve includere validazione input, controllo permessi/ruolo e filtro ownership/tenant dove richiesto dal Preset di sicurezza e dalla matrice in `security.md`.
6. **Integrità schema DB e migrazioni:** ogni tabella DEVE avere chiave primaria intera (`BIGINT`/`INTEGER` identity) e colonne `created_at`/`updated_at` gestite automaticamente dal DB. È vietato modificare migrazioni già rilasciate: ogni modifica allo schema richiede una **nuova** migrazione idempotente (scrivibile/modificabile a mano) con script **`up` e `down` retrocompatibili**, verificata con il ciclo `up -> down -> up`.
7. **Versionamento e Changelog continui:** ad ogni modifica dell'applicazione, incrementa la **versione** nel file sorgente unico (Sezione 8.2) e, se il changelog su file è attivo, aggiungi in testa la relativa voce completa di **versione, data, titolo ed elenco puntato delle modifiche** (Sezione 8.3).
8. **Verifica reale prima di dichiarare completato:** eseguire sempre i comandi della Sezione 10 (incluso `validate_harness.py` e smoke test runtime reale) e verificare l'output effettivo prima di marcare un task come completato.
9. **Divieto assoluto di Test Gaming / Reward Hacking:** vietato saltare test (`.skip`, `xit`, `@pytest.mark.skip`), commentare assertion, abbassare soglie di coverage/lint o sostituire comportamenti reali con mock fittizi per forzare un passaggio verde.
10. **Circuit Breaker Anti-Loop e Confini di Autonomia:** se lo stesso errore fallisce per **3 tentativi consecutivi**, fermati, produci una diagnosi strutturata e scala all'utente invece di tentare patch casuali. Rispetta rigorosamente la matrice di autonomia in `harness/start.md` (Sezione 9.4).
11. **Handoff e Memoria Multi-Sessione:** aggiorna sempre `architecture/state/progress.md`, `architecture/state/features.json` (passando a `verified` solo su evidenza reale) e `architecture/state/lessons-learned.md` (in caso di errori non ovvi o correzioni) prima di chiudere una sessione o milestone.

---

## 10. Contratto dei Comandi Standard (Command Contract)

> Questi sono i comandi canonici del progetto (es. script in `package.json`,
> `Makefile` o `justfile`), usati da sviluppatori, AI e pipeline CI.

| Scopo | Comando canonico | Note |
|---|---|---|
| Installazione dipendenze | `[es. pnpm install --frozen-lockfile]` | Deterministico da lockfile |
| Avvio ambiente locale | `[es. pnpm dev]` | Avvia app in modalità sviluppo |
| Build di produzione | `[es. pnpm build]` | Verifica compilazione/bundle completo |
| Build & Packaging deploy (`dist/`) | `[es. ./build.sh [--env test] | Non applicabile]` | Se previsto in `infrastructure.md` Sezione 8.1: default `production`, opzionale `test`, genera archivio + installer in `dist/` |
| Lint | `[es. pnpm lint]` | Exit code != 0 su errori |
| Controllo formattazione | `[es. pnpm format:check]` | `format` per applicare fix |
| Typecheck | `[es. pnpm typecheck]` | Analisi statica tipi |
| Test Unit | `[es. pnpm test:unit]` | Veloci, senza dipendenze esterne |
| Test Integration | `[es. pnpm test:integration]` | Con DB/servizi di test |
| Test E2E | `[es. pnpm test:e2e]` | Flussi end-to-end critici |
| Crea nuova migrazione (`up`/`down`) | `[es. pnpm db:migrate:create <nome>]` | Genera coppia file `up` + `down` modificabili a mano |
| Applica migrazioni DB (`up`) | `[es. pnpm db:migrate:up]` | Applica tutte le migrazioni pendenti (idempotente) |
| Rollback migrazione DB (`down`) | `[es. pnpm db:migrate:down]` | Esegue lo script `down` dell'ultima migrazione |
| Verifica ciclo migrazioni | `[es. pnpm db:migrate:verify]` | Esegue `up -> down -> up` + riesecuzione idempotente su DB test |
| Seed DB | `[es. pnpm db:seed]` | Idempotente |
| Security / Audit dipendenze | `[es. pnpm audit --audit-level=high]` | Controllo vulnerabilità note |
| Validazione meccanica Harness | `python harness/scripts/validate_harness.py --mode all` | Verifica segnaposto, tracciabilità `FR`/`ADR`, `features.json` e `.env` |

---

## 11. Definizione di "Done" (DoD)

Un task, una feature o una milestone si considera **DONE** solo quando:
1. Tutti i criteri di accettazione associati (`FR-XXX` / `BR-XXX`) sono soddisfatti.
2. Il codice rispetta convenzioni, guardrail e architettura definita.
3. Tutti i controlli automatici (`lint`, `format:check`, `typecheck`, `test`, `build`, `validate_harness.py`) **e la verifica runtime reale** passano con successo senza test gaming.
4. Le eventuali migrazioni DB, variabili `.env.example`, **versione dell'applicazione**, **changelog** (se abilitato), `architecture/state/features.json`, `architecture/state/progress.md` e documentazione operativa sono aggiornati.
5. Nessuna regressione introdotta su feature o test esistenti (e Review indipendente `PASS` se richiesta dal Profilo Harness).

---

## 12. Questioni Aperte

- [ ] [...]
