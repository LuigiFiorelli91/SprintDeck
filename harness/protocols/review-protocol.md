# REVIEW PROTOCOL — Verificatore Indipendente (Adversarial QA Gate)

> **Scopo:** separare chi **scrive** il codice (Implementer) da chi lo
> **verifica** (Reviewer / Evaluator) per eliminare il *confirmation bias*.
>
> **Quando usarlo:**
> - **Profilo `FULL`:** obbligatorio alla fine di **ogni** milestone.
> - **Profilo `STANDARD`:** raccomandato su ogni milestone critica (sicurezza,
>   core domain, UI principale) e obbligatorio prima della consegna finale.
> - **Profilo `LITE`:** opzionale, consigliato prima del rilascio finale.
>
> **Come eseguirlo:** avvia una **nuova sessione/chat** (o un subagent dedicato)
> con contesto pulito usando [`harness/prompts/04-milestone-review.md`](../prompts/04-milestone-review.md).

---

## 1. Regole Fondamentali del Reviewer

1. **Modalità sola lettura sul codice:** il Reviewer **NON modifica** codice
   applicativo né test. Produce finding oggettivi e riproducibili.
2. **Atteggiamento adversarial:** cerca attivamente edge case non gestiti,
   scostamenti dalle specifiche, falle di autorizzazione/IDOR, stati UI
   mancanti e scorciatoie nei test.
3. **Evidenza reale obbligatoria:** ispeziona `git diff`, leggi i file
   modificati ed esegui personalmente i comandi di verifica (validatore harness,
   lint, typecheck, test, build, smoke runtime).
4. **Severità chiara:**
   - **`BLOCKER`:** viola specifiche, sicurezza, integrità dati, test/build rotti o test gaming → impedisce il `PASS`.
   - **`MAJOR`:** edge case importante, stato UI mancante, debito tecnico significativo → richiede fix o deroga esplicita dell'utente.
   - **`MINOR`:** rifinitura non bloccante → non blocca il `PASS`.

---

## 2. Input da Caricare (Context Map del Reviewer)

1. `architecture/state/progress.md` e `architecture/state/features.json` (solo requisiti della milestone in esame).
2. Sezione della milestone corrente in `architecture/implementation-plan.md`.
3. `architecture/coding-standards.md` (guardrail AI + comandi standard).
4. Specifiche impattate in `architecture/` (`functional-spec.md`, `database-schema.md`, `api-spec.md`, `security.md`, `design-spec.md`, `architecture-frontend.md`).
5. `git diff` / file aggiunti o modificati nella milestone.

---

## 3. Checklist di Audit Adversarial

### 3.1 Validazione Meccanica e Anti-Test-Gaming
- [ ] `python harness/scripts/validate_harness.py --mode all --require-approved` passa senza errori bloccanti.
- [ ] Tutti i comandi di verifica della milestone (`lint`, `format:check`, `typecheck`, `test`, `build`) passano con exit code `0`.
- [ ] **Controllo Anti-Test-Gaming:** nessun test skippato (`.skip`, `xit`, `@pytest.mark.skip`), nessuna soppressione di tipi/lint ingiustificata (`any`, `@ts-ignore`, `eslint-disable`, `# type: ignore`, `# noqa`), nessuna soglia coverage abbassata, nessun mock improprio.
- [ ] Versione dell'applicazione incrementata e `CHANGELOG` aggiornato (se abilitato).

### 3.2 Fedeltà alle Specifiche (Spec Compliance)
- [ ] Tutti i criteri Given/When/Then dei requisiti `FR-XXX` e le regole `BR-XXX` della milestone sono coperti da implementazione **e** test reali.
- [ ] Contratti API/CLI (`architecture/api-spec.md`): path/comandi, status/exit code, payload/errori e validazione input combaciano 1:1.
- [ ] Database (`architecture/database-schema.md`): PK intere, `created_at`/`updated_at` automatici DB, migrazioni nuove `up`/`down` idempotenti e retrocompatibili (`up -> down -> up` verificato).

### 3.3 Sicurezza e Integrità (Adversarial Check)
- [ ] Nessun segreto, chiave o URL hardcoded; `.env.example` allineato a `architecture/infrastructure.md`.
- [ ] Controlli auth e RBAC default-deny presenti su ogni endpoint/azione protetta.
- [ ] **Test negativi verificati:** assenza token (`401`), ruolo errato (`403`), accesso risorsa altro utente/tenant (**IDOR / BOLA**).
- [ ] Protezione Mass Assignment e nessun leak di campi sensibili in risposte o log.

### 3.4 UI / UX / Design System *(se applicabile)*
- [ ] Token di `architecture/design-spec.md` usati senza colori/spacing raw sparsi.
- [ ] Stati UI obbligatori presenti: `loading`, `empty`, `error`, `hover`, `focus-visible`, `disabled`.
- [ ] **Verifica Runtime Reale:** app avviata realmente, zero errori console browser, zero chiamate HTTP inattese `4xx/5xx`, layout verificato su Mobile (`375px`) e Desktop (`1280px+`), navigazione tastiera ok.

### 3.5 Verifica Runtime Backend / CLI *(se applicabile)*
- [ ] App avviata realmente in locale/container: `/health/live` e `/health/ready` rispondono con la versione attesa (oppure comandi CLI verificati end-to-end).

---

## 4. Formato Obbligatorio del Report di Review

```markdown
# Milestone Review Report — [M# / CR-XXX]

- **Data:** YYYY-MM-DD
- **Verdetto:** `PASS` | `CHANGES REQUESTED`
- **Commit / Stato analizzato:** `<git-sha o working tree>`

## Verifica Comandi & Runtime
| Controllo | Comando | Esito | Note |
|---|---|---|---|
| Harness Validator | `python harness/scripts/validate_harness.py --mode all --require-approved` | PASS / FAIL | ... |
| Build / Lint / Typecheck | `...` | PASS / FAIL | ... |
| Test Suite | `...` | PASS / FAIL | ... |
| Runtime Smoke Check | `...` | PASS / FAIL | ... |

## Finding
*(Se nessuno, scrivere "Nessun finding rilevato".)*

1. **[BLOCKER | MAJOR | MINOR] `[Titolo breve]`**
   - **Dove:** `percorso/file.ext#L10-L25`
   - **Specifica violata:** `es. architecture/security.md Sezione 4.1 / FR-003`
   - **Evidenza:** descrizione oggettiva del problema o output del test
   - **Azione richiesta:** cosa correggere per ottenere `PASS`

## Prossimo Passo
- Se `PASS`: aggiornare `architecture/state/features.json` (`reviewerStatus: "approved"`) e `architecture/state/progress.md`, poi passare alla milestone successiva.
- Se `CHANGES REQUESTED`: l'Implementer risolve tutti i `BLOCKER` e `MAJOR`, aggiorna `architecture/state/lessons-learned.md` se emerge un pattern ricorrente, e richiede nuova verifica.
```
