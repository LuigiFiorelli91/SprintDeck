# Prompt — Passo 3: Avvio del Progetto (`harness/start.md`)

```text
Leggi `harness/start.md` e `architecture/request.md` (più eventuali file in `architecture/mockup/`) e avvia il progetto.

1. Esegui la Sezione 0 di `harness/start.md` (copia nella root `AGENTS.md`, `CLAUDE.md` e `.github/copilot-instructions.md` da `harness/templates/` se mancano).
2. Verifica `architecture/request.md` con `python harness/scripts/validate_harness.py --mode request`. Se mancano sezioni obbligatorie, fermati e avvia il flusso di `harness/check-request.md`.
3. Se ci sono ancora punti bloccanti aperti, chiariscili in 1 breve blocco con opzioni raccomandate; altrimenti evita domande ridondanti e compila ordinatamente i 10 file in `architecture/` secondo il Profilo Harness scelto (`LITE` / `STANDARD` / `FULL`), inizializzando `architecture/state/features.json` e `architecture/state/progress.md`.
4. Esegui l'audit di coerenza incrociata e `python harness/scripts/validate_harness.py --mode all` fino ad avere 0 errori.
5. Presentami il Riepilogo Esecutivo (stack, ADR, assunzioni, roadmap milestone) così appena ti do l'OK marchiamo `APPROVATO` e parti subito con la Milestone 0.
```
