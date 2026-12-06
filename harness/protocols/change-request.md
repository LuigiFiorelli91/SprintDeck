# CHANGE REQUEST & BUGFIX — Triage Autonomo e Template Piani (Fase 3)

> **Scopo:** governare **tutti gli ulteriori sviluppi** dopo lo scaffolding
> iniziale, distinguendo automaticamente modifiche piccole (eseguite
> direttamente) da modifiche complesse (che richiedono prima un piano persistito
> in `architecture/changes/`), mantenendo sempre lo storico completo in
> [`architecture/changes/HISTORY.md`](../../architecture/changes/HISTORY.md).

---

## 0. Regola di Triage Autonomo (`SMALL` vs `COMPLEX`)

Prima di scrivere codice su qualsiasi richiesta di evoluzione o fix:

- **Track `SMALL` (Esecuzione Diretta)** — solo se sono vere **tutte** le condizioni:
  - singolo modulo / ≤ 3–4 file sorgente;
  - **nessuna** modifica a schema DB / migrazioni;
  - **nessuna** modifica breaking a contratti API/CLI, sicurezza/RBAC, dipendenze o `.env`/infra;
  - requisito chiaro senza decisioni architetturali.
  - **Azioni:** esegui direttamente (se bugfix: regression test `RED -> GREEN`), aggiorna eventuali dettagli in `architecture/`, verifica test/lint/build, bump versione + changelog + `architecture/state/progress.md` e aggiungi 1 riga in **`architecture/changes/HISTORY.md`**.

- **Track `COMPLEX` (Piano Persistito Obbligatorio)** — se è vera **anche una sola** condizione:
  - multi-modulo (es. Backend + Frontend) o > 4 file / nuovo flusso utente;
  - modifica DB / migrazioni `up`/`down`;
  - nuovi endpoint/comandi o cambi contratti API/CLI;
  - impatto su sicurezza, auth, RBAC, multi-tenancy o dati sensibili;
  - nuove dipendenze esterne, job asincroni, nuove env var o cambi infra/CI;
  - refactoring trasversale o ambiguità/scelte architetturali (ADR).
  - **Azioni:** crea prima il piano in **`architecture/changes/CR-XXX-<slug>.md`** (o **`architecture/changes/BUG-XXX-<slug>.md`**), ottieni conferma utente, aggiorna i file impattati in `architecture/` e `architecture/state/features.json`, esegui e verifica il piano, marcalo `COMPLETATA` (senza eliminarlo) e registra la voce con link in **`architecture/changes/HISTORY.md`**.

---

## 1. Template Piano Change Request (`architecture/changes/CR-XXX-<slug>.md`)

```markdown
# CR-XXX — [Titolo breve della modifica]

- **ID:** `CR-XXX`
- **Track:** `COMPLEX` *(motivo: es. nuova migrazione DB + nuovo endpoint + nuova vista UI)*
- **Stato:** `PROPOSTA` | `APPROVATA` | `IN_CORSO` | `COMPLETATA`
- **Data creazione:** `YYYY-MM-DD`
- **Data completamento:** `—`
- **Tipo bump versione previsto:** `MINOR` | `MAJOR` | `PATCH`

---

## 1. Richiesta e Valore
- **Cosa cambia / cosa si aggiunge:** [...]
- **Fuori perimetro (cosa NON cambia):** [...]
- **Criteri di accettazione (Given / When / Then):**
  - **Dato** `[...]` **Quando** `[...]` **Allora** `[...]`.
  - **Dato** `[caso limite/errore]` **Quando** `[...]` **Allora** `[...]`.

## 2. Impact Analysis (`architecture/`)
*(Spunta solo i file realmente impattati e aggiornali prima di implementare.)*

- [ ] `architecture/functional-spec.md` — nuovi `FR-XXX` / `BR-XXX` / stati
- [ ] `architecture/database-schema.md` — tabelle/colonne/indici + nuova migrazione `up`/`down` retrocompatibile
- [ ] `architecture/api-spec.md` — nuovi endpoint/eventi/comandi o campi payload
- [ ] `architecture/security.md` — nuovi ruoli/permessi, dati sensibili, superfici di attacco
- [ ] `architecture/architecture-backend.md` — nuovi moduli, job, librerie, integrazioni
- [ ] `architecture/design-spec.md` — nuovi token, componenti o pattern UX
- [ ] `architecture/architecture-frontend.md` — nuove rotte, schermate, stati UI
- [ ] `architecture/infrastructure.md` — nuove env var (`.env.example`), servizi, CI/CD
- [ ] `architecture/coding-standards.md` — nuovi comandi o convenzioni
- [ ] `architecture/implementation-plan.md` — nuovo ADR (se scelta architetturale)

## 3. Piano di Implementazione e Verifica
- [ ] Aggiornare i file SSOT spuntati sopra + aggiungere i nuovi `FR-XXX` in `architecture/state/features.json`.
- [ ] Implementare i task ordinati (rispettando `architecture/coding-standards.md` e migrazioni `up`/`down` se tocca il DB).
- [ ] Scrivere/aggiornare unit, integration, security (401/403/IDOR) ed E2E test.
- [ ] Eseguire verifica runtime reale + comandi standard (`lint`, `typecheck`, `test`, `build`) + `python harness/scripts/validate_harness.py --mode all --require-approved`.
- [ ] Incrementare la **versione** app, aggiornare `CHANGELOG`, `architecture/state/progress.md`, marcare questo piano `COMPLETATA` e registrare la voce in `architecture/changes/HISTORY.md`.
```

---

## 2. Template Bugfix Strutturato (`architecture/changes/BUG-XXX-<slug>.md`)

*(Per bug `SMALL` localizzati esegui comunque il flusso Regression Test First `RED -> GREEN` senza creare un file separato, registrando la voce in `architecture/changes/HISTORY.md`; per bug `COMPLEX` salva prima questo piano in `architecture/changes/BUG-XXX-<slug>.md`.)*

```markdown
# BUG-XXX — [Sintomo breve del bug]

- **ID:** `BUG-XXX`
- **Track:** `COMPLEX`
- **Severità:** `CRITICAL` | `HIGH` | `MEDIUM` | `LOW`
- **Stato:** `APERTO` | `RIPRODOTTO` | `RISOLTO` | `VERIFICATO`
- **Data:** `YYYY-MM-DD`

---

## 1. Riproduzione (Obbligatoria Prima del Fix)
- **Comportamento atteso** *(riferimento `FR-XXX` / `BR-XXX`)*: [...]
- **Comportamento osservato:** [...]
- **Passi di riproduzione / input:** [...]
- **Test di regressione che fallisce (RED):** `[file test e comando eseguito]`

## 2. Analisi Causa Radice (Root Cause)
- **Causa tecnica:** [...]
- **File coinvolti:** [...]
- **Buco o ambiguità in `architecture/`?** `No` | `Sì — [file da aggiornare]`

## 3. Piano di Fix e Verifica (GREEN)
- [ ] Fix minimale e mirato implementato (più eventuale migrazione/aggiornamento spec).
- [ ] Test di regressione + intera suite verdi (`GREEN`).
- [ ] Controlli qualità verdi (`lint`, `typecheck`, `test`, `build`, runtime) + `validate_harness.py --mode all --require-approved`.
- [ ] Bump versione `PATCH` + `CHANGELOG` + `architecture/state/progress.md` + `architecture/state/lessons-learned.md` (se trappola ricorrente) + voce in `architecture/changes/HISTORY.md`.
```
