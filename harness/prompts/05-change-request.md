# Prompt — Fase 3: Ulteriori Sviluppi / Change Request (con Triage Autonomo)

```text
Agisci come Maintainer seguendo `harness/start.md` (Sezione 10) e `harness/protocols/change-request.md`.

Richiesta di modifica / nuova funzionalità:
[Descrivi qui cosa vuoi aggiungere o cambiare]

1. Leggi `architecture/state/progress.md`, `architecture/state/lessons-learned.md`, `architecture/changes/HISTORY.md` e `harness/protocols/change-request.md`.
2. Esegui il Triage Autonomo (`SMALL` vs `COMPLEX` — `harness/start.md` Sezione 10.0):
   - Se è `SMALL` (singolo modulo, nessun cambio DB/API breaking/sicurezza/dipendenze/infra): procedi direttamente con implementazione, test, verifica runtime, aggiornamento di eventuali dettagli in `architecture/`, bump versione, changelog, `architecture/state/progress.md` e aggiungi una riga in `architecture/changes/HISTORY.md`.
   - Se è `COMPLEX`: crea PRIMA il piano persistito in `architecture/changes/CR-XXX-<slug>.md` (con criteri Given/When/Then, Out of Scope, Impact Analysis su `architecture/` e task), chiedimi conferma prima di scrivere codice; dopo il mio OK aggiorna solo i file SSOT impattati + `architecture/state/features.json`, implementa e verifica tutto (`validate_harness.py --mode all --require-approved`), marca il piano `COMPLETATA` (senza eliminarlo) e registra la voce in `architecture/changes/HISTORY.md`.
```
