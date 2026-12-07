# CR-004 — Notifiche Push Real-Time con Centrifugo Self-Hosted Multi-App

- **ID:** `CR-004`
- **Track:** `COMPLEX` *(motivo: multi-modulo Backend + Frontend + Infrastruttura VPS, nuovi endpoint API `/realtime-token` e `/heartbeat`, nuovi segreti/parametri `realtime.*` in `config.json`, nuova dipendenza FE `centrifuge`, installazione condizionale Centrifugo in `install.sh`, impatto sicurezza JWT/CSP e nuovo ADR)*
- **Stato:** `COMPLETATA`
- **Data creazione:** `2026-12-07`
- **Data completamento:** `2026-12-07`
- **Tipo bump versione previsto:** `MINOR` (`1.3.0` → `1.4.0`)

---

## 1. Richiesta e Valore

- **Cosa cambia / cosa si aggiunge:**
  1. **Hub Real-Time Condiviso Self-Hosted (Centrifugo) per VPS Multi-App:**
     - Adozione di **Centrifugo** (singolo binario Go su `127.0.0.1:8000`, zero Docker, ~25–40 MB RAM) come hub condiviso tra più applicativi sullo stesso VPS, isolati tramite **namespace** dedicati (es. `sprintdeck`, `app2`, ecc.) e JWT vincolati per canale.
     - Un'unica configurazione Nginx (`/realtime/`) condivisa una tantum per tutti gli applicativi del server; nessun applicativo interferisce con gli altri durante aggiornamenti o riavvii.
  2. **Sincronizzazione Stanza Push-to-Invalidate + Fallback Automatico (`FR-015`):**
     - **Backend PHP:** nuova astrazione `RealtimePublisherInterface` con driver configurabile in `backend/config/config.json` (`realtime.driver`: `"none"` | `"centrifugo"`).
       - Ad ogni mutazione di stanza (`join`, `vote`, `reveal`, `reset`, `createRound`, `activateRound`, `acceptRound`, `ban`), il backend pubblica in modo best-effort (timeout 1.5s, non bloccante) un micro-evento anonimo `{ "type": "state_changed", "reason": "...", "ts": "..." }` sul canale `sprintdeck:room_<sha256(sessionToken)>`.
       - **Zero dati sensibili o voti su Centrifugo:** la privacy dei voti pre-reveal e tutte le regole `BR-001..BR-012` restano 100% governate da `GET /api/v1/sessions/{sessionToken}/state`.
       - Nuovo endpoint `GET /api/v1/sessions/{sessionToken}/realtime-token` (autenticato via `X-User-Token`, verifica partecipante non bannato e sessione attiva) che emette `connectionToken` + `subscriptionToken` JWT HS256 a breve scadenza (1h) vincolati **esclusivamente** al canale della stanza richiesta.
       - Nuovo endpoint leggero `POST /api/v1/sessions/{sessionToken}/heartbeat` (singola `UPDATE participants SET last_seen_at = UTC_TIMESTAMP()`) per mantenere accurata la presenza `isOnline` (e il KPI live in Dashboard Admin) senza eseguire polling completo.
       - Estensione di `GET /api/v1/config/public` con il blocco `realtime: { enabled: bool, wsUrl: string | null }`.
     - **Frontend React + TanStack Query:**
       - Aggiunta dipendenza leggera `centrifuge` (~12 KB gzip) e hook `useRoomRealtime.ts`.
       - Quando `realtime.enabled === true` e la connessione WebSocket/SSE è attiva:
         - il polling ogni 3s viene sospeso (resta solo un safety-net ogni 60s + refetch automatico su riconnessione);
         - alla ricezione di `state_changed`, viene chiamato `queryClient.invalidateQueries(['roomState', sessionToken])` per aggiornamento istantaneo;
         - un heartbeat leggero viene inviato ogni 10s (`< offline_timeout_seconds`) finché la tab è visibile.
       - **Fallback trasparente:** se `realtime.enabled === false` (es. sviluppo locale / CI) oppure se la connessione verso Centrifugo cade, TanStack Query riattiva automaticamente il polling standard ogni 3s.
  3. **Installazione Condizionale in `scripts/install.sh`:**
     - `install.sh` verifica se Centrifugo è già installato sul VPS (`command -v centrifugo` oppure presenza di `/etc/systemd/system/centrifugo.service` / `/etc/centrifugo/config.json`):
       - **Se GIÀ presente:** non reinstalla nulla, non sovrascrive `/etc/centrifugo/config.json` e non disturba gli altri applicativi già collegati.
       - **Se NON presente** (salvo opzione `--skip-centrifugo`): scarica il binario ufficiale Centrifugo per l'architettura del server (`amd64`/`arm64`) con verifica checksum SHA256, crea utente di sistema `centrifugo`, genera `/etc/centrifugo/config.json` (permessi `0640`) con chiavi CSPRNG casuali e namespace `sprintdeck` pronto per multi-app, installa e avvia il servizio `systemd` `centrifugo.service` (bind solo `127.0.0.1:8000`).
     - In prima installazione di SprintDeck (`backend/config/config.json` creato da zero), `install.sh` popola automaticamente `realtime.*` leggendo le chiavi da `/etc/centrifugo/config.json` (se presente e leggibile) e imposta `realtime.driver = "centrifugo"`; sugli aggiornamenti successivi continua a lasciare `backend/config/config.json` **completamente inalterato**.
     - `install.sh` continua a **non modificare mai** `/etc/nginx/*` automaticamente: stampa un promemoria chiaro con lo snippet una tantum da `infra/system-setup/nginx-centrifugo.conf.example`.
  4. **Documentazione & Template Infrastruttura Completi:**
     - Aggiornamento completo di `README.md` (architettura Centrifugo, convivenza multi-app sul VPS, installazione automatica condizionale, flag `--skip-centrifugo`, guida sviluppo locale con/senza Centrifugo).
     - Nuovi file in `infra/system-setup/`:
       - `centrifugo-config.json.example` (configurazione multi-app commentata con namespace `sprintdeck` + esempio seconda app)
       - `centrifugo.service.example` (unità `systemd` hardened)
       - `nginx-centrifugo.conf.example` (`location /realtime/` condivisa WebSocket + SSE)
     - Aggiornamento `infra/system-setup/nginx-sprintdeck.conf.example` (CSP `connect-src 'self' wss:` e riferimento a `/realtime/`).

- **Fuori perimetro (cosa NON cambia):**
  - Nessuna modifica allo schema MariaDB (nessuna nuova migrazione SQL).
  - Nessun invio di voti, nomi utenti o PII attraverso Centrifugo (solo segnali `state_changed`).
  - Nessuna modifica alla logica di votazione, calcolo statistiche, export CSV/JSON, pagina Contatti o Dashboard Admin.
  - Nessuna modifica automatica ai file di configurazione Nginx esistenti sul VPS.

- **Criteri di accettazione (Given / When / Then):**
  - **Dato** un VPS con Centrifugo attivo e `realtime.driver = "centrifugo"` **Quando** un partecipante vota o il moderatore svela/resetta/cambia turno **Allora** gli altri client connessi ricevono l'evento push e aggiornano lo stato della stanza in `< 500ms` senza eseguire polling ogni 3s.
  - **Dato** una stanza con Centrifugo irraggiungibile o `realtime.driver = "none"` **Quando** un utente usa la stanza **Allora** il frontend attiva automaticamente il polling HTTP ogni 3s e le mutazioni REST continuano a funzionare senza errori.
  - **Dato** un partecipante della stanza A **Quando** richiede `GET /api/v1/sessions/{tokenA}/realtime-token` **Allora** riceve JWT validi esclusivamente per il canale della stanza A; se il partecipante è bannato o non autorizzato riceve `403` / `401`.
  - **Dato** un VPS dove Centrifugo è già installato **Quando** si esegue `install.sh` **Allora** lo script rileva l'installazione esistente, non reinstalla né sovrascrive `/etc/centrifugo/config.json` e non interrompe gli altri applicativi.
  - **Dato** un VPS privo di Centrifugo **Quando** si esegue `install.sh` (senza `--skip-centrifugo`) **Allora** lo script installa il binario verificato, genera `/etc/centrifugo/config.json` con segreti casuali, avvia `centrifugo.service` su `127.0.0.1:8000` e configura `realtime.*` in `backend/config/config.json` alla prima installazione.

---

## 2. Impact Analysis (`architecture/`)

- [x] `architecture/functional-spec.md` — attivazione/dettaglio `FR-015` (real-time push Centrifugo + fallback polling)
- [ ] `architecture/database-schema.md` — nessuna modifica DB
- [x] `architecture/api-spec.md` — nuovi endpoint `GET /api/v1/sessions/{sessionToken}/realtime-token` e `POST /api/v1/sessions/{sessionToken}/heartbeat`, estensione `GET /api/v1/config/public`
- [x] `architecture/security.md` — JWT HS256 scoped per stanza, isolamento multi-app via namespace, CSP `connect-src 'self' wss:`, segreti `realtime.api_key` / `realtime.token_hmac_secret`
- [x] `architecture/architecture-backend.md` — nuovo adapter `Integrations/Realtime/` (`RealtimePublisherInterface`, `CentrifugoPublisher`, `NullRealtimePublisher`, `CentrifugoTokenGenerator`)
- [ ] `architecture/design-spec.md` — nessuna modifica al design system
- [x] `architecture/architecture-frontend.md` — dipendenza `centrifuge`, hook `useRoomRealtime.ts`, integrazione TanStack Query + fallback polling
- [x] `architecture/infrastructure.md` — architettura Hub Centrifugo condiviso multi-app, nuovi parametri `realtime.*` in `config.template.json`, comportamento idempotente `install.sh` + nuovi file `infra/system-setup/`
- [ ] `architecture/coding-standards.md` — nessuna nuova convenzione
- [x] `architecture/implementation-plan.md` — nuovo `ADR-011` (Hub Real-Time Centrifugo self-hosted multi-app con Push-to-Invalidate e fallback polling)

---

## 3. Piano di Implementazione e Verifica

- [x] **Step 1 — Aggiornamento specifiche SSOT:**
  - Aggiornare `functional-spec.md`, `api-spec.md`, `security.md`, `architecture-backend.md`, `architecture-frontend.md`, `infrastructure.md`, `implementation-plan.md` (`ADR-011`) e `architecture/state/features.json`.
- [x] **Step 2 — Backend Config & Modulo Real-Time:**
  - Aggiungere la sezione `realtime` (`driver`, `api_url`, `api_key`, `token_hmac_secret`, `public_ws_url`, `channel_namespace`, `timeout_seconds`) in `backend/config/config.template.json` e `AppConfig.php` (retrocompatibile se la chiave `realtime` manca in vecchi `config.json` → default `driver: "none"`).
  - Implementare `backend/src/Integrations/Realtime/`:
    - `RealtimePublisherInterface`
    - `NullRealtimePublisher`
    - `CentrifugoPublisher` (HTTP POST JSON con `curl`/stream timeout 1.5s, best-effort con log Monolog su errore)
    - `CentrifugoTokenGenerator` (JWT HS256 puro PHP senza dipendenze pesanti, con `sub`, `exp`, `channel`)
  - Esporre `GET /api/v1/sessions/{sessionToken}/realtime-token` e `POST /api/v1/sessions/{sessionToken}/heartbeat` in `SessionController` / `SessionService` / `AppFactory.php`.
  - Aggiornare `PublicConfigController` per esporre `realtime.enabled` e `realtime.wsUrl` (mai esporre `api_key` né `token_hmac_secret`).
  - Pubblicare `state_changed` in `SessionService` (`join`, `ban`) e `RoundService` (`vote`, `reveal`, `reset`, `createRound`, `activateRound`, `acceptRound`).
  - Aggiornare `SecurityHeadersMiddleware` (CSP `connect-src 'self' wss: ws:` in dev / `wss:` in prod quando realtime è abilitato).
- [x] **Step 3 — Frontend Real-Time & Fallback:**
  - Installare `centrifuge` in `frontend/package.json`.
  - Aggiornare tipi API in `frontend/src/types/api.ts` e metodi in `frontend/src/lib/apiClient.ts` (`getRealtimeToken`, `sendHeartbeat`).
  - Creare `frontend/src/features/room/useRoomRealtime.ts` (connessione WebSocket/SSE con refresh automatico token, `invalidateQueries` su `state_changed`, stato `isRealtimeConnected`, heartbeat leggero ogni 10s su tab visibile).
  - Integrare `useRoomRealtime` in `RoomPage.tsx`: polling `3s` solo quando `!isRealtimeConnected`, safety-net `60s` quando connesso.
- [x] **Step 4 — Installer `scripts/install.sh` & Packaging:**
  - Aggiungere in `scripts/install.sh` la logica idempotente di controllo/installazione di Centrifugo (rilevamento binario/servizio/config esistente, download pinnato con verifica SHA256 solo se assente, creazione utente/config/systemd, flag `--skip-centrifugo`, auto-configurazione `realtime.*` solo su prima installazione di `config.json`, promemoria snippet Nginx).
  - Verificare `build.sh` / `build.ps1` affinché il pacchetto `dist/` continui a essere pulito e completo.
- [x] **Step 5 — Template Infrastrutturali & Documentazione:**
  - Creare `infra/system-setup/centrifugo-config.json.example`, `infra/system-setup/centrifugo.service.example`, `infra/system-setup/nginx-centrifugo.conf.example`.
  - Aggiornare `infra/system-setup/nginx-sprintdeck.conf.example` e `README.md` con tutte le istruzioni su Centrifugo, convivenza multi-app sul VPS, `install.sh` e avvio locale.
- [x] **Step 6 — Test & Verifica Meccanica:**
  - Scrivere unit test PHPUnit per `CentrifugoTokenGenerator` (verifica firma HS256, `exp`, `channel`), `CentrifugoPublisher` / `NullRealtimePublisher`, e integration/security test per `/realtime-token` (`200`, `401`, `403` bannato, `410` scaduta) e `/heartbeat`.
  - Scrivere test Vitest per `useRoomRealtime` (connesso → invalidazione query senza polling 3s; disconnesso/disabilitato → fallback polling 3s).
  - Eseguire `composer run lint`, `composer run typecheck`, `composer run test:unit`, `npm run lint`, `npm run typecheck`, `npm run test:unit`, `npm run build` e `python harness/scripts/validate_harness.py --mode all --require-approved`.
- [x] **Step 7 — Chiusura & Versioning:**
  - Bump versione a `1.4.0` (`VERSION`, `changelog.json`, `frontend/package.json`), aggiornare `architecture/state/progress.md`, marcare questo piano `COMPLETATA` e registrare la voce in `architecture/changes/HISTORY.md`.
