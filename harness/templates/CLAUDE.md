# CLAUDE — Istruzioni per Claude Code

Questo repository usa l'AI Harness auto-contenuto nella cartella `harness/`:

- **Entrypoint universale:** [`AGENTS.md`](./AGENTS.md)
- **Compilazione guidata richiesta:** [`harness/check-request.md`](./harness/check-request.md)
- **Playbook operativo master (SSOT):** [`harness/start.md`](./harness/start.md)
- **Stato vivo multi-sessione:** [`architecture/state/progress.md`](./architecture/state/progress.md), [`architecture/state/features.json`](./architecture/state/features.json), [`architecture/state/lessons-learned.md`](./architecture/state/lessons-learned.md)
- **Specifiche SSOT:** [`architecture/`](./architecture/)

Leggi `AGENTS.md` e `harness/start.md` (o `harness/check-request.md` se
l'utente vuole compilare/verificare `architecture/request.md`) prima di agire, ed
esegui `python harness/scripts/validate_harness.py --mode all` per verificare
oggettivamente lo stato del harness.
