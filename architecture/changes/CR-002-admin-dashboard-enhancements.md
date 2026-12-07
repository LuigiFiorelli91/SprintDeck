# CR-002 — Potenziamento Dashboard Admin e Modale Dettagli Sessione

- **ID:** `CR-002`
- **Track:** `COMPLEX` *(motivo: multi-modulo Backend + Frontend, nuova migrazione DB `000002` per IP partecipanti, nuovo endpoint admin `GET /api/v1/admin/sessions/{id}`, estensione payload KPI/sessioni e impatto su PII/privacy IP in dashboard admin)*
- **Stato:** `COMPLETATA`
- **Data creazione:** `2026-12-07`
- **Data completamento:** `2026-12-07`
- **Tipo bump versione previsto:** `MINOR` (`1.1.1` → `1.2.0`)

---

## 1. Richiesta e Valore

- **Cosa cambia / cosa si aggiunge:**
  1. **Tabella Sessioni arricchita (`GET /api/v1/admin/sessions` + Tab Sessioni):**
     - Nuovi campi per ogni riga: numero voti espressi (`votesCount`), turni totali e accettati (`roundsCount`, `acceptedRoundsCount`), partecipanti online ora (`onlineParticipantsCount`), partecipanti bannati (`bannedParticipantsCount`), mazzo utilizzato (`deckType`), data creazione (`createdAt`), scadenza prevista (`expiresAt`) e pulsante **"Dettagli"**.
     - Barra di ricerca/filtri per titolo (`q`), modalità (`simplified` / `complete`) e stato (`active` / `expired`), più paginazione completa e intestazioni localizzate (`it`, `en`, `es`, `fr`).
  2. **Modale Dettagli Sessione (`GET /api/v1/admin/sessions/{id}` + `SessionDetailModal`):**
     - **Intestazione & Riepilogo:** titolo, descrizione completa della sessione, modalità, stato (`Attiva`/`Scaduta`), configurazione mazzo (tipo + carte), data creazione, ultima attività, scadenza prevista, mini-KPI (partecipanti, online, turni, voti).
     - **Sezione Partecipanti:** elenco completo con nome scelto (`displayName`), ruolo (`Moderatore` / `Partecipante`), indirizzo IP (`ipAddress`), numero voti espressi nella sessione (`votesCount`), stato (`Online` / `Offline` / `Bannato`), data ingresso e ultima attività. Il `user_token` resta **sempre nascosto**.
     - **Sezione Turni / Sessioni di voto salvate:** lista ordinata di tutti i turni con posizione, titolo, descrizione, stato (`In votazione` / `Svelato` / `Accettato`), voto finale accettato, numero voti, statistiche sintetiche (media, valore mazzo più vicino, moda) e dettaglio dei singoli voti espressi dai partecipanti.
  3. **Tracciamento IP Partecipanti (`000002_participant_ip_address`):**
     - Nuova colonna opzionale `ip_address VARCHAR(45) NULL` sulla tabella `participants` popolata alla creazione sessione (moderatore) e al join/rientro dei partecipanti.
     - Fallback automatico su `audit_logs` (`COALESCE`) per mostrare l'IP anche per le sessioni già esistenti prima della migrazione.
     - Retention GDPR invariata: `ON DELETE CASCADE` alla pulizia delle sessioni scadute (60 gg) e visibilità strettamente limitata a `ROLE_ADMIN`.
  4. **Potenziamento Panoramica & KPI (`GET /api/v1/admin/dashboard` + Tab Panoramica):**
     - Nuovi KPI utili: turni totali e turni stimati/accettati, media partecipanti per sessione, media voti per sessione, partecipanti attualmente online live, sessioni e voti ultimi 7 giorni, stato consegne email SMTP (`emailHealth`: inviate vs fallite).
     - Nuovi widget visuali: ripartizione modalità (`Semplificata` vs `Completa`), classifica mazzi più utilizzati (`deckBreakdown`) e elenco **Sessioni recenti** con accesso rapido alla modale Dettagli.
- **Fuori perimetro (cosa NON cambia):**
  - Nessuna modifica alle logiche di votazione, calcolo statistiche di stanza, export CSV/JSON o autenticazione admin.
  - Nessuna esposizione di `user_token` o di IP verso utenti non amministratori (`ROLE_PUBLIC`, `ROLE_PARTICIPANT`, `ROLE_MODERATOR`).
  - Nessuna eliminazione singola di sessioni attive dalla dashboard (resta solo il cleanup delle sessioni scadute).
- **Criteri di accettazione (Given / When / Then):**
  - **Dato** un amministratore autenticato nel tab *Sessioni* **Quando** visualizza la tabella **Allora** vede per ogni sessione ID, titolo, modalità/mazzo, partecipanti (totale + online), turni e voti, data creazione, ultima attività, stato e pulsante "Dettagli", e può filtrare per testo, modalità e stato.
  - **Dato** una sessione con partecipanti, voti e turni salvati **Quando** l'amministratore clicca su "Dettagli" **Allora** si apre una modale con descrizione completa, tabella partecipanti (nome, ruolo, IP, numero voti, stato) e lista ordinata dei turni salvati con esito, statistiche e dettaglio voti.
  - **Dato** un utente non autenticato o senza cookie admin valido **Quando** invoca `GET /api/v1/admin/sessions/{id}` **Allora** riceve `401 UNAUTHORIZED` e nessun dato o IP viene esposto.
  - **Dato** un ID sessione inesistente o non valido **Quando** l'amministratore invoca `GET /api/v1/admin/sessions/{id}` **Allora** riceve `404 RESOURCE_NOT_FOUND` (o `400 BAD_REQUEST` se non intero positivo).
  - **Dato** il tab *Panoramica & KPI* **Quando** l'amministratore accede alla dashboard **Allora** visualizza i KPI estesi (inclusi online live, medie, turni accettati, stato SMTP), il trend 30 giorni, la distribuzione modalità/mazzi e le sessioni recenti apribili in dettaglio.

---

## 2. Impact Analysis (`architecture/`)

- [x] `architecture/functional-spec.md` — estensione `FR-014` (dettaglio sessione admin, filtri e KPI avanzati)
- [x] `architecture/database-schema.md` — aggiunta colonna `participants.ip_address`, aggiornamento ER, tabella Privacy/GDPR e migrazione `000002_participant_ip_address`
- [x] `architecture/api-spec.md` — nuovo endpoint `GET /api/v1/admin/sessions/{id}` e arricchimento payload `GET /api/v1/admin/dashboard` e `GET /api/v1/admin/sessions`
- [x] `architecture/security.md` — classificazione `participants.ip_address` come PII tecnica accessibile solo a `ROLE_ADMIN`
- [ ] `architecture/architecture-backend.md` — nessun nuovo modulo o dipendenza
- [ ] `architecture/design-spec.md` — riuso design system e componente `Modal` esistenti
- [x] `architecture/architecture-frontend.md` — aggiunta `SessionDetailModal` e filtri/widget in `AdminDashboardPage`
- [ ] `architecture/infrastructure.md` — nessuna nuova env var o modifica infra
- [ ] `architecture/coding-standards.md` — nessun nuovo comando o convenzione
- [ ] `architecture/implementation-plan.md` — nessun nuovo ADR necessario

---

## 3. Piano di Implementazione e Verifica

- [x] **Step 1 — Aggiornamento specifiche SSOT:** aggiornare `functional-spec.md`, `database-schema.md`, `api-spec.md`, `security.md`, `architecture-frontend.md` e `architecture/state/features.json`.
- [x] **Step 2 — Migrazione DB (`000002`):** creare `migrations/000002_participant_ip_address.up.sql` e `.down.sql` idempotenti e retrocompatibili (`ADD COLUMN IF NOT EXISTS` / `DROP COLUMN IF EXISTS`) + salvare `ip_address` in `DatabasePlanningPokerRepository` (`createSession`, `upsertParticipant`) e `SessionService`.
- [x] **Step 3 — Backend Admin API:**
  - Arricchire `DatabaseAdminRepository::getDashboardStats()` (nuovi KPI, `modeBreakdown`, `deckBreakdown`, `emailHealth`, `recentSessions`).
  - Arricchire `DatabaseAdminRepository::paginateSessions()` (`votesCount`, `acceptedRoundsCount`, `onlineParticipantsCount`, `bannedParticipantsCount`, `expiresAt`, `hasDescription`).
  - Implementare `DatabaseAdminRepository::getSessionDetail()` e `AdminDashboardController::sessionDetail()` + registrare rotta `GET /api/v1/admin/sessions/{id}` in `AppFactory.php`.
- [x] **Step 4 — Frontend Dashboard & Modale Dettagli:**
  - Aggiornare `frontend/src/types/api.ts` e `Modal.tsx` (supporto `maxWidth` personalizzabile).
  - Creare `frontend/src/features/admin/SessionDetailModal.tsx`.
  - Potenziare `frontend/src/features/admin/AdminDashboardPage.tsx` (KPI estesi, widget modalità/mazzi/recenti, filtri + paginazione + nuove colonne tabella Sessioni + bottone Dettagli).
  - Aggiornare traduzioni in `it.json`, `en.json`, `es.json`, `fr.json`.
- [x] **Step 5 — Test & Verifica Meccanica:**
  - Aggiornare/aggiungere test PHPUnit (incl. test sicurezza `401` su `/admin/sessions/{id}`, `404`, `400`, payload dettaglio e KPI estesi) e test Frontend Vitest.
  - Eseguire `composer run lint`, `composer run typecheck`, `composer run test:unit`, `npm run lint`, `npm run typecheck`, `npm run test:unit`, `npm run build` e `python harness/scripts/validate_harness.py --mode all --require-approved`.
- [x] **Step 6 — Chiusura & Versioning:**
  - Bump versione a `1.2.0` (`VERSION`, `changelog.json`, `frontend/package.json`), aggiornare `architecture/state/progress.md`, marcare questo piano `COMPLETATA` e registrare la voce in `architecture/changes/HISTORY.md`.
