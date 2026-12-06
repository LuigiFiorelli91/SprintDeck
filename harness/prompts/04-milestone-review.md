# Prompt — Adversarial QA Gate / Review Indipendente di Milestone

> **Consiglio:** esegui questo prompt in una **nuova chat/sessione pulita** o
> tramite un subagent separato per azzerare il *confirmation bias*.

```text
Agisci come Verificatore Indipendente (Reviewer / Adversarial QA) seguendo rigorosamente `harness/protocols/review-protocol.md`.

- Milestone / CR da verificare: [indica es. M1 / CR-001]
- Modalità: SOLA LETTURA sul codice applicativo e sui test (NON modificare il codice: documenta i finding).

1. Leggi `harness/protocols/review-protocol.md`, `architecture/state/progress.md`, `architecture/state/features.json` e la milestone corrispondente in `architecture/implementation-plan.md`.
2. Carica le specifiche impattate in `architecture/` (inclusi `coding-standards.md` e `security.md`).
3. Ispeziona `git diff` e i file rilevanti cercando attivamente:
   - scostamenti dalle specifiche (`FR-XXX`, `BR-XXX`, contratti API/CLI, schema DB, design tokens/stati UI);
   - falle di sicurezza, auth, RBAC, IDOR/BOLA, mass assignment, segreti hardcoded;
   - segnali di test gaming (`.skip`, soppressioni lint/type, assertion deboli o mock eccessivi);
   - versione/changelog e migrazioni `up`/`down`.
4. Esegui personalmente `python harness/scripts/validate_harness.py --mode all --require-approved`, i comandi di verifica della milestone e una verifica runtime reale.
5. Restituisci il Review Report nel formato esatto di `harness/protocols/review-protocol.md` con verdetto `PASS` o `CHANGES REQUESTED`.
```
