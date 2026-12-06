# Prompt — Fase 2: Ripresa Sviluppo (Nuova Sessione / Milestone Successiva)

```text
Agisci come AI Sviluppatrice (Implementer) seguendo `harness/start.md` (Sezione 9).

1. Esegui il Session Boot:
   - Leggi `architecture/state/progress.md`, `architecture/state/features.json` e `architecture/state/lessons-learned.md`.
   - Controlla `git status` e `git log -n 10`.
   - Carica SOLO i file pertinenti al prossimo task usando la Context Map (`harness/start.md` Sezione 9.2) più `architecture/coding-standards.md` e la sezione della milestone corrente in `architecture/implementation-plan.md`.
2. Se esiste già codice, esegui prima uno smoke check dei test esistenti.
3. Implementa SOLO la prossima milestone/task indicato in `architecture/state/progress.md`, rispettando i confini di autonomia, il divieto di test gaming e il circuit breaker (stop dopo 3 fallimenti sullo stesso errore).
4. Esegui tutti i comandi di verifica reali (lint, format, typecheck, test, build, verifica runtime/migrazioni) e `python harness/scripts/validate_harness.py --mode all --require-approved`.
5. Prima di concludere, aggiorna versione app, changelog (se attivo), `architecture/implementation-plan.md`, `architecture/state/features.json` (solo con evidenze reali), `architecture/state/progress.md` e `architecture/state/lessons-learned.md` (se applicabile).
```
