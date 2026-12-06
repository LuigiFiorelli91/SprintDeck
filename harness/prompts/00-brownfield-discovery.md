# Prompt — Fase 0: Discovery Brownfield (Codebase Esistente)

```text
Agisci come AI Architetto in modalità Fase 0 (Brownfield Discovery).

1. Leggi `harness/start.md` (Sezioni 0 e 3.0) e `architecture/request.md` (se presente).
2. Installa nella root gli entrypoint mancanti (`AGENTS.md`, `CLAUDE.md`, `.github/copilot-instructions.md`) da `harness/templates/`.
3. Ispeziona il codice sorgente esistente, le configurazioni, le migrazioni DB, le CI pipeline e le dipendenze reali — NON modificare alcun file di codice applicativo.
4. Compila i file pertinenti in `architecture/` fotografando fedelmente lo stato reale attuale (As-Is), distinguendo ciò che esiste oggi dai debiti tecnici futuri.
5. Proponimi il Profilo Harness adatto (`LITE` / `STANDARD` / `FULL`), inizializza `architecture/state/progress.md`, `architecture/state/features.json` e `architecture/state/lessons-learned.md`.
6. Esegui `python harness/scripts/validate_harness.py --mode specs` e presentami il riepilogo As-Is prima di pianificare qualsiasi modifica (To-Be).
```

