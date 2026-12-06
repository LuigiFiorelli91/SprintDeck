# AGENTS — Entrypoint Universale per Agenti AI

> **Single Source of Truth (SSOT):** tutte le regole operative vincolanti di
> questo repository vivono in [`harness/start.md`](./harness/start.md). Questo
> file è un puntatore intenzionalmente snello compatibile con ogni agente AI
> (Codex, Cursor, Windsurf, Copilot, Antigravity, OpenCode, ecc.).

## Avvio Obbligatorio (Session Boot)

1. **Leggi il playbook operativo:** [`harness/start.md`](./harness/start.md).
2. **Identifica subito cosa chiede l'utente:**
   - **Compilare / verificare `request.md`:** segui [`harness/check-request.md`](./harness/check-request.md).
   - **Avviare, riprendere o far evolvere il progetto:** segui [`harness/start.md`](./harness/start.md) (rileva automaticamente Fase 0 Brownfield / Fase 1 Specifiche / Fase 2 Sviluppo / Fase 3 Ulteriori Sviluppi).
   - **Ulteriori sviluppi / Modifiche / Bugfix (Triage Autonomo — `harness/start.md` Sezione 10.0):**
     - **Modifica piccola (`SMALL`):** singolo modulo, nessun cambio DB/API breaking/sicurezza/infra → **esegui direttamente** con test, bump versione/changelog e riga in [`architecture/changes/HISTORY.md`](./architecture/changes/HISTORY.md).
     - **Modifica complessa (`COMPLEX`):** DB/migrazioni, nuovi contratti API/CLI, sicurezza, multi-modulo o nuove feature → **crea prima il piano persistito** in `architecture/changes/CR-XXX-<slug>.md` (o `BUG-XXX-<slug>.md`) secondo [`harness/protocols/change-request.md`](./harness/protocols/change-request.md), attendi conferma, aggiorna `architecture/`, esegui e registra in [`architecture/changes/HISTORY.md`](./architecture/changes/HISTORY.md).
   - **Review / Adversarial QA indipendente:** segui [`harness/protocols/review-protocol.md`](./harness/protocols/review-protocol.md).
3. **Verifica meccanica:**
   ```bash
   python harness/scripts/validate_harness.py --mode all
   ```

## Regole Non Negoziabili (Estratto Rapido)

- **Zero invenzioni silenziose:** rispetta i confini di autonomia in `harness/start.md` (Sezione 9.4).
- **No Test Gaming:** vietato saltare test (`.skip`) o indebolire assertion/linter per forzare un verde.
- **Circuit Breaker:** dopo 3 tentativi falliti sullo stesso errore, fermati, diagnostica la causa radice e scala all'utente.
- **Handoff e storico puliti:** prima di chiudere aggiorna `architecture/state/progress.md`, `architecture/state/features.json`, `architecture/changes/HISTORY.md` (per ogni modifica) e `architecture/state/lessons-learned.md` (se utile).

## Mappa Rapida (`harness/`)

| Percorso | Ruolo |
|---|---|
| [`architecture/request.md`](./architecture/request.md) | Input iniziale dell'utente |
| [`harness/check-request.md`](./harness/check-request.md) | Assistente AI guidato per compilare e validare `request.md` |
| [`harness/start.md`](./harness/start.md) | Playbook operativo master (SSOT) |
| [`architecture/`](./architecture/) | I 10 documenti di specifica SSOT |
| [`architecture/changes/HISTORY.md`](./architecture/changes/HISTORY.md) | Storico cronologico delle modifiche e dei piani `CR-XXX` / `BUG-XXX` |
| [`architecture/state/`](./architecture/state/) | `progress.md`, `features.json`, `lessons-learned.md` |
| [`harness/protocols/`](./harness/protocols/) | `review-protocol.md`, `change-request.md` |
| [`harness/prompts/`](./harness/prompts/) | Prompt pronti copia-incolla per ogni fase/ruolo |
| [`harness/scripts/validate_harness.py`](./harness/scripts/validate_harness.py) | Validatore automatico deterministico |
