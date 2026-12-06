# Prompt — Fase 3: Spec-Drift Audit (Riallineamento Codice ↔ Specifiche)

```text
Agisci come Auditor in modalità Spec-Drift Audit (`harness/start.md` Sezione 10.3).

1. Leggi `architecture/state/progress.md` e `architecture/state/features.json`.
2. Esegui `python harness/scripts/validate_harness.py --mode all --require-approved`.
3. Confronta lo stato reale del codice (schema DB/migrazioni, endpoint/comandi, permessi, `.env.example`, librerie/versioni, rotte UI, comandi standard) con i relativi documenti SSOT in `architecture/`.
4. Produci una tabella compatta di tutti i disallineamenti (Drift Report), distinguendo per ciascuno:
   - dove il codice è giusto e va aggiornata la specifica;
   - dove la specifica è giusta e va corretto il codice (bug o regressione).
5. NON applicare modifiche finché non ti confermo quali azioni eseguire.
```
