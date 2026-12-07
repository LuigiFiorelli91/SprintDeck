# CR-005 — Storico Turni e Voti in Modalità Semplificata (App + Dashboard Admin)

- **ID:** `CR-005`
- **Track:** `COMPLEX` *(motivo: modifica logica backend multi-modulo `Round`/`Session`/`Admin`, estensione contratto payload `GET /sessions/{token}/state`, nuova UI compatta in `RoomPage` + rifinitura `SessionDetailModal`, i18n 4 lingue e test)*
- **Stato:** `COMPLETATA`
- **Data creazione:** `2026-12-07`
- **Data completamento:** `2026-12-07`
- **Tipo bump versione previsto:** `MINOR` (`1.4.1` → `1.5.0`)

---

## 1. Richiesta e Valore

- **Cosa cambia / cosa si aggiunge:**
  1. **Persistenza automatica in Modalità Semplificata ad ogni riavvio (`reset`):**
     - Quando il Moderatore riavvia il turno (`POST /api/v1/sessions/{sessionToken}/rounds/{roundId}/reset`) in una sessione `simplified`:
       - Se il turno corrente è in stato `revealed` **e** contiene almeno 1 voto, il turno viene **archiviato** in modo atomico (mantenendo intatti tutti i record in `votes`, salvando `stats_snapshot_json` calcolato sul mazzo della sessione e lasciando `status = 'revealed'`), e viene **creato automaticamente un nuovo turno** (`position = N + 1`, titolo `Round N+1`, `status = 'voting'`) impostato come `sessions.active_round_id`.
       - Se invece il turno corrente è ancora `voting` (riavvio prima dello svelamento) oppure ha `0` voti, viene resettato sul posto come oggi (cancellando eventuali voti parziali non svelati), evitando sia turni vuoti nello storico sia la fuga di voti non ancora svelati.
     - Il primo turno di una nuova sessione `simplified` nasce con titolo `Round 1` (coerente con la numerazione progressiva `Round 1`, `Round 2`, ...).
     - Nessuna migrazione DB richiesta: lo schema esistente (`rounds`, `votes`, `sessions.active_round_id`) supporta già nativamente `1..N` turni con `position`, `stats_snapshot_json` e voti per partecipante.
  2. **Storico turni nel payload di stato stanza (`GET /api/v1/sessions/{sessionToken}/state`):**
     - Ogni elemento di `rounds[]` viene arricchito con `votesCount`, `statistics`, `votes` (`[{ participantId, displayName, cardValue }]`) e `completedAt`.
     - **Vincolo di sicurezza:** per i turni in stato `voting`, `votes` è sempre `[]`, `statistics` è sempre `null` e `completedAt` è sempre `null` (nessuna esposizione di voti coperti).
  3. **Visualizzazione compatta dello storico dentro la Stanza (`RoomPage.tsx`):**
     - Per occupare pochissimo spazio e non distogliere l'attenzione dal tavolo di gioco:
       - **Card collassabile "Storico (N)"** nella sidebar destra subito sotto l'elenco partecipanti (visibile solo quando esiste almeno 1 turno archiviato, **chiusa di default**, ~40px di altezza). Una volta aperta mostra righe compatte da 1 linea (`#N · Media/Moda · X voti`) espandibili inline per vedere i voti di ciascun partecipante.
       - **Pulsante discreto `Storico (N)`** nella toolbar della stanza (utile soprattutto su mobile o per consultare comodamente molti turni) che apre una modale read-only con lo storico completo (ordine dal più recente al più vecchio, orario, statistiche e voti individuali).
       - Disponibile in entrambe le modalità (`simplified` e `complete`) per Moderatore e Partecipanti.
  4. **Dettaglio Sessione nella Dashboard Admin (`SessionDetailModal.tsx`):**
     - Mostra automaticamente tutti i turni salvati anche per le sessioni `simplified` (con statistiche, voti individuali e conteggi totali aggiornati), arricchiti con data/ora del turno, badge `Attivo` sul turno corrente e nascondimento del contatore `accettati` per le sessioni `simplified`.

- **Fuori perimetro (cosa NON cambia):**
  - Il comportamento di `reset` in modalità `complete` rimane invariato (pulisce i voti del turno selezionato e lo riapre in `voting`).
  - L'export CSV/JSON resta invariato (salvo richiesta esplicita di estenderlo anche a `simplified`).
  - Nessuna modifica allo schema MariaDB / nessuna nuova migrazione SQL.

- **Criteri di accettazione (Given / When / Then):**
  - **Dato** una sessione `simplified` con turno `#1` in stato `revealed` e almeno 1 voto **Quando** il Moderatore clicca *Resetta turno* **Allora** il turno `#1` rimane salvato in DB con i suoi voti e `stats_snapshot_json`, viene creato il turno `#2` (`voting`) impostato come `activeRound`, e lo stato stanza restituisce entrambi i turni in `rounds[]`.
  - **Dato** una sessione `simplified` con turno in stato `voting` (o `revealed` con 0 voti) **Quando** il Moderatore clicca *Resetta turno* **Allora** il turno corrente viene resettato in place senza creare turni vuoti nello storico e senza esporre voti non svelati.
  - **Dato** una stanza con almeno 1 turno archiviato **Quando** un utente (Moderatore o Partecipante) guarda la stanza **Allora** vede il controllo compatto `Storico (N)` chiuso di default nella sidebar destra e il pulsante `Storico (N)` in toolbar; espandendolo o aprendo la modale può consultare statistiche e voti individuali di ogni turno passato.
  - **Dato** un turno ancora in stato `voting` **Quando** un client interroga `GET /api/v1/sessions/{token}/state` **Allora** `rounds[]` non espone mai `votes` né `statistics` per quel turno (`votes: []`, `statistics: null`).
  - **Dato** un Amministratore autenticato nella Dashboard Admin **Quando** apre il dettaglio di una sessione `simplified` con più riavvii **Allora** vede tutti i turni salvati con orario, statistiche e voti di ogni partecipante, e i contatori `roundsCount` / `votesCount` riflettono l'intera sessione.

---

## 2. Impact Analysis (`architecture/`)

- [x] `architecture/functional-spec.md` — aggiornamento descrizione modalità `simplified` (`FR-007`) e aggiunta requisito `FR-016` (Storico turni in modalità Semplificata e vista compatta in stanza).
- [x] `architecture/database-schema.md` — aggiornamento descrizione entità `rounds` (da "1 solo turno riciclabile" a "turni archiviati ad ogni riavvio dopo svelamento"; nessuna migrazione SQL).
- [x] `architecture/api-spec.md` — documentazione campi aggiuntivi in `rounds[]` su `GET /api/v1/sessions/{sessionToken}/state`, comportamento `POST .../reset` in modalità `simplified` e campo `activeRoundId` su `GET /api/v1/admin/sessions/{id}`.
- [ ] `architecture/security.md` — nessun nuovo ruolo/permesso; verificato rispetto della regola anti-leak voti non svelati.
- [ ] `architecture/architecture-backend.md` — nessuna nuova dipendenza o modulo.
- [x] `architecture/design-spec.md` — specifica del pattern UI compatto "Storico turni" (accordion collassato di default in sidebar + modale completa).
- [x] `architecture/architecture-frontend.md` — aggiornamento stati UI di `RoomPage` e `SessionDetailModal`.
- [ ] `architecture/infrastructure.md` — nessuna variazione infra o `.env`.
- [ ] `architecture/coding-standards.md` — nessuna variazione.
- [ ] `architecture/implementation-plan.md` — nessun nuovo ADR strutturale richiesto.

---

## 3. Piano di Implementazione e Verifica

- [x] Aggiornare i file SSOT spuntati sopra + aggiungere `FR-016` in `architecture/state/features.json`.
- [x] **Backend:**
  - Aggiungere `archiveAndAdvanceRound(...)` su `PlanningPokerRepositoryInterface`, `DatabasePlanningPokerRepository` e `InMemoryPlanningPokerRepository` (incluso `createdAt`/`updatedAt` nei dati del turno).
  - Aggiornare `DatabasePlanningPokerRepository::createSession` (titolo iniziale `Round 1` anche in `simplified`).
  - Aggiornare `RoundService::resetRound` per archiviare + avanzare turno quando `mode === 'simplified'`, `status === 'revealed'` e `count($votes) > 0`.
  - Aggiornare `SessionService::getState` per includere `votesCount`, `statistics`, `votes` e `completedAt` in `rounds[]` (solo per turni con `status !== 'voting'`, usando una sola query `listVotesForSession`).
  - Esporre `activeRoundId` in `DatabaseAdminRepository::getSessionDetail`.
- [x] **Frontend:**
  - Aggiornare `frontend/src/types/api.ts` (`RoundHistoryVote`, `RoundSummary`, `AdminSessionDetail`).
  - Aggiungere componente compatto `RoomHistoryPanel` (accordion collassato di default in sidebar destra + modale completa accessibile da toolbar/panel) in `frontend/src/features/room/`.
  - Rifinire `SessionDetailModal.tsx` (timestamp turno, badge turno attivo, nascondimento contatore `accettati` per sessioni `simplified`).
  - Aggiornare le 4 lingue i18n (`it.json`, `en.json`, `es.json`, `fr.json`).
- [x] **Test & Verifica:**
  - Aggiungere unit/integration test backend in `PlanningPokerApiTest.php` (archiviazione multi-round in `simplified`, reset in place se `voting` o 0 voti, anti-leak voti non svelati in `rounds[]`).
  - Aggiungere test frontend Vitest (`RoomHistoryPanel.test.tsx`) per il pannello storico compatto.
  - Eseguire `phpunit`, `phpstan`, `php-cs-fixer`, `eslint`, `tsc`, `prettier`, `vitest`, `vite build` e `python harness/scripts/validate_harness.py --mode all --require-approved`.
- [x] Incrementare versione a `1.5.0`, aggiornare `changelog.json`, `architecture/state/progress.md`, marcare questo piano `COMPLETATA` e registrare la voce in `architecture/changes/HISTORY.md`.
