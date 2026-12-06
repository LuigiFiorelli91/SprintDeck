# HISTORY — Storico delle Modifiche e dei Piani di Evoluzione

> **Scopo:** mantenere lo **storico cronologico e persistente** di tutte le
> modifiche apportate al progetto dopo lo scaffolding iniziale — sia le
> modifiche piccole (`SMALL`, eseguite direttamente dall'AI) sia le modifiche
> complesse (`COMPLEX`, precedute da un piano salvato in questa cartella).
>
> **Convenzione file dei piani complessi (`architecture/changes/`):**
> - Nuove feature / evoluzioni / refactoring complessi: `CR-001-<slug>.md`, `CR-002-<slug>.md`, ...
> - Bugfix complessi (multi-modulo / DB / architetturali): `BUG-001-<slug>.md`, `BUG-002-<slug>.md`, ...
> - Template di riferimento: [`harness/protocols/change-request.md`](../../harness/protocols/change-request.md).
>
> **Regola:** non eliminare mai i piani completati. Aggiungi ogni nuova voce in
> cima alla tabella sotto, in ordine cronologico inverso (più recente in alto).

---

## Registro Cronologico delle Modifiche

| ID | Data | Track | Versione | Titolo / Sintesi | Piano persistito | File `architecture/` aggiornati | Stato / Commit |
|---|---|---|---|---|---|---|---|
| `INIT` | `—` | `BASELINE` | `0.1.0` | Rilascio iniziale / Baseline MVP (da `implementation-plan.md`) | `../implementation-plan.md` | Tutti i file applicabili | `PENDING` |
