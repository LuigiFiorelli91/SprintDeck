# Prompt — Fase 3: Bugfix Strutturato (Triage Autonomo + Regression Test First)

```text
Agisci come Maintainer/Debugger seguendo `harness/start.md` (Sezione 10) e `harness/protocols/change-request.md`.

Descrizione del bug:
[Descrivi sintomo, passi di riproduzione, log/errore osservato]

1. Leggi `architecture/state/progress.md`, `architecture/state/lessons-learned.md`, `architecture/changes/HISTORY.md` e `harness/protocols/change-request.md`.
2. Esegui il Triage Autonomo (`SMALL` vs `COMPLEX`):
   - Se è `COMPLEX` (tocca DB/migrazioni, più moduli, contratti API o sicurezza): salva PRIMA il piano di fix in `architecture/changes/BUG-XXX-<slug>.md` e chiedimi conferma.
   - Se è `SMALL` (localizzato): procedi direttamente.
3. PRIMA di scrivere il fix: individua la causa radice e scrivi un test di regressione automatico che riproduce il bug e fallisce (RED).
4. Applica il fix minimale fino a portare a verde (GREEN) il nuovo test e tutta la suite + `python harness/scripts/validate_harness.py --mode all --require-approved`.
5. Incrementa la versione `PATCH`, aggiorna changelog, `architecture/state/progress.md`, `architecture/changes/HISTORY.md` (con link al piano se `COMPLEX`) e `architecture/state/lessons-learned.md` se utile.
```
