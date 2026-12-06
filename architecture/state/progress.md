# PROGRESS — Stato Operativo Multi-Sessione e Handoff

> **Scopo:** memoria operativa persistente tra sessioni, chat, modelli o agenti
> diversi. Ogni agente **legge questo file all'avvio della sessione** (Session
> Boot) e **lo aggiorna prima di terminare** (Session Close / Handoff).
>
> **Regola:** mantieni questo documento conciso e fattuale. Le decisioni
> architetturali stabili vanno in `architecture/implementation-plan.md` (ADR);
> le trappole/errori ricorrenti vanno in `architecture/state/lessons-learned.md`.

---

## 1. Stato Corrente

- **Progetto:** `[Nome progetto da architecture/request.md]`
- **Versione applicazione corrente:** `0.0.0` *(non ancora inizializzata)*
- **Fase attiva:** `[FASE_0_BROWNFIELD | FASE_1_SPECIFICHE | FASE_2_IMPLEMENTAZIONE | FASE_3_MANUTENZIONE]`
- **Profilo Harness:** `[LITE | STANDARD | FULL]`
- **Milestone corrente:** `[Nessuna | M0 | M1 | ...]`
- **Stato Milestone corrente:** `[NOT_STARTED | IN_PROGRESS | READY_FOR_REVIEW | CHANGES_REQUESTED | VERIFIED]`
- **Ultimo commit verificato verde:** `[nessuno / <git-sha>]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD HH:MM]`

---

## 2. Ultima Verifica Eseguita (Evidence)

| Controllo | Comando | Esito | Data / Note |
|---|---|---|---|
| Validatore Harness | `python harness/scripts/validate_harness.py --mode all` | `[PENDING / PASS / FAIL]` | `[...]` |
| Lint & Format | `[da architecture/coding-standards.md]` | `[PENDING / PASS / FAIL]` | `[...]` |
| Typecheck | `[da architecture/coding-standards.md]` | `[PENDING / PASS / FAIL]` | `[...]` |
| Test (Unit/Int/E2E) | `[da architecture/coding-standards.md]` | `[PENDING / PASS / FAIL]` | `[...]` |
| Build & Smoke Runtime | `[da architecture/coding-standards.md]` | `[PENDING / PASS / FAIL]` | `[...]` |

---

## 3. Handoff per la Prossima Sessione

- **Cosa è stato completato nell'ultima sessione:**
  - `[...]`
- **Prossimo passo esatto da eseguire (Next Action):**
  - `[Indicare 1 azione concreta e circoscritta, es. "Completare task 2 di M1: implementare middleware RBAC e relativi test 401/403"]`
- **File chiave da leggere per il prossimo passo (secondo la Context Map):**
  - `[es. architecture/security.md, architecture/api-spec.md]`
- **Blocchi o decisioni in attesa dell'utente:**
  - `[Nessuno | Elenco puntuale]`

---

## 4. Registro Sintetico Sessioni (ultime 10)

*(Aggiungere le nuove voci in testa; archiviare/comprimere le più vecchie se la tabella supera 10 righe.)*

| Data | Ruolo / Agente | Milestone / CR | Sintesi svolta | Esito Gate / Commit |
|---|---|---|---|---|
| `[YYYY-MM-DD]` | `[Architect / Implementer / Reviewer]` | `[Fase 1 / M0 / CR-001]` | `[Sintesi in 1 frase]` | `[PASS / IN_PROGRESS — <sha>]` |
