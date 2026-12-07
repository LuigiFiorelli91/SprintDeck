# API SPEC — Contratti di Interfaccia, Eventi e Integrazioni

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `security.md`

---

## 1. Panoramica e Protocolli

- **Stile / Protocolli adottati:** `REST JSON` su HTTP/HTTPS + **Push real-time opzionale via Centrifugo (WebSocket/SSE)** in modalità *Push-to-Invalidate* con fallback automatico al polling HTTP (`ADR-005`, `ADR-011`).
- **Base URL (per ambiente):**
  - Locale: `http://localhost:8080/api/v1` (proxied da Vite su `http://localhost:5173/api/v1`)
  - Test / Staging: `https://<test-domain>/api/v1`
  - Produzione: `https://luigifiorelli.it/app/sprintdeck/api/v1` *(configurabile tramite `app.base_path`)*
- **Strategia di versioning:** Prefisso URI path `/api/v1`.
- **Content-Type & Encoding:** `application/json; charset=utf-8` (e `text/csv; charset=utf-8` per l'export CSV).
- **Formato identificativi, date, orari e valute:**
  - Identificativi risorse: interi (`id`) per turni, partecipanti, messaggi e audit log; `sessionToken` (UUIDv4) e `userToken` (UUIDv4) per l'accesso pubblico alle stanze (prevenzione enumerazione ID).
  - Date/Timestamp: ISO-8601 UTC (`2026-12-06T21:30:00Z`).
  - Valute/Importi: `Non applicabile — nessuna gestione monetaria`.
- **Naming payload JSON:** `camelCase` uniforme su tutte le richieste e risposte.
- **Documentazione generata automaticamente:** Specifica OpenAPI 3.1 statica `backend/docs/openapi.yaml` (servibile in solo `development` / `test`, disabilitata in `production`).

---

## 2. Convenzioni Trasversali

### 2.1 Header standard

| Header | Direzione | Obbligatorio | Descrizione |
|---|---|---|---|
| `X-Session-Token` | Request | Condizionale (opzionale se già nel path `/sessions/{sessionToken}`, verificato se presente) | GUID della sessione di Planning Poker (`BR-001`) |
| `X-User-Token` | Request | Obbligatorio su tutti gli endpoint di stanza | UUIDv4 del Moderatore o Partecipante (`localStorage` 30 gg) |
| `Cookie` (`sprintdeck_admin_sid`) | Request | Obbligatorio su `/api/v1/admin/*` (eccetto `/login`) | Session cookie `HttpOnly; Secure; SameSite=Strict` |
| `X-CSRF-Token` | Request | Obbligatorio su mutazioni Admin (`POST`/`PATCH`/`DELETE`) | Token CSRF anti-forgery abbinato alla sessione admin |
| `X-Request-Id` | Request/Response | Sì (generato UUIDv4 dal BE se assente) | Correlazione log e tracing errori |
| `Accept-Language` | Request | Opzionale (`it`, `en`, `es`, `fr`) | Suggerisce lingua messaggi di errore |

### 2.2 Formato risposta standard (Successo)

```json
{
  "data": {},
  "meta": {
    "requestId": "9f1c2e34-5678-4abc-9def-0123456789ab"
  }
}
```

### 2.3 Paginazione, filtri e ordinamento
- **Strategia di paginazione:** `offset/page-based` (ottimale per tabelle amministrative di volumi medio-piccoli con salto pagina).
- **Parametri standard:** `?page=1&pageSize=20&sort=-createdAt&status=unread&q=search`
- **Limite massimo `pageSize`:** default `20`, massimo `100`.
- **Struttura risposta paginata:**
```json
{
  "data": [],
  "meta": {
    "requestId": "9f1c2e34-5678-4abc-9def-0123456789ab",
    "page": 1,
    "pageSize": 20,
    "totalItems": 48,
    "totalPages": 3,
    "hasNext": true
  }
}
```

### 2.4 Formato risposta standard (Errore)

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "One or more fields are invalid.",
    "details": [
      { "field": "title", "reason": "Must be between 1 and 120 characters." }
    ],
    "requestId": "9f1c2e34-5678-4abc-9def-0123456789ab"
  }
}
```

### 2.5 Catalogo codici errore applicativi

| HTTP Status | Error Code | Significato | Azione attesa lato client |
|---|---|---|---|
| `400` | `BAD_REQUEST` | JSON malformato o header token malformato | Mostra errore generico e log client |
| `401` | `UNAUTHORIZED` | Token mancante/invalido o sessione admin scaduta | Per admin: redirect a `/admin/login` |
| `403` | `FORBIDDEN` | Ruolo insufficiente (es. Partecipante tenta azione Moderatore) | Mostra toast "Azione riservata al Moderatore" |
| `403` | `PARTICIPANT_BANNED` | Utente bannato dalla sessione | Mostra schermata di esclusione dalla stanza |
| `404` | `RESOURCE_NOT_FOUND` | Sessione, turno, partecipante o messaggio non trovato | Mostra schermata 404 / stato non trovato |
| `409` | `ROUND_NOT_VOTING` | Voto inviato su turno già svelato o accettato | Sincronizza stato turno dallo stato server |
| `409` | `ROUND_NOT_REVEALED` | Tentativo di accettare turno non ancora svelato | Mostra avviso contestuale |
| `409` | `MODE_NOT_COMPLETE` | Azione multi-turno invocata su sessione `simplified` | Blocca azione / nasconde controllo |
| `410` | `SESSION_EXPIRED` | Sessione inattiva da più di `session_expiration_days` | Mostra stato "Sessione scaduta" + CTA "Crea nuova sessione" |
| `422` | `VALIDATION_ERROR` | Errore di validazione campi o carta fuori mazzo | Evidenzia errori inline nei campi del form |
| `422` | `CANNOT_BAN_SELF` | Il Moderatore tenta di bannare sé stesso | Mostra toast informativo |
| `429` | `RATE_LIMIT_EXCEEDED` | Troppe richieste (header `Retry-After`) | Attende e informa l'utente |
| `500` | `INTERNAL_ERROR` | Errore server inatteso (mai esporre stacktrace) | Mostra errore con `requestId` |

---

## 3. Catalogo Endpoint / Operazioni

### 3.1 Risorsa: Configurazione Pubblica, Changelog e Contatti

#### Riepilogo rapido
| Metodo | Path | Sommario | Auth / Ruoli | Requisito | Rate Limit |
|---|---|---|---|---|---|
| `GET` | `/api/v1/config/public` | Restituisce configurazione client-safe (intervallo polling, timeout offline, versione, mazzi preset, config pubblica `realtime`) | `ROLE_PUBLIC` | `FR-001`, `FR-004`, `FR-010`, `FR-011`, `FR-015` | `120/min` |
| `GET` | `/api/v1/changelog` | Espone la cronologia strutturata da `changelog.json` | `ROLE_PUBLIC` | `FR-011` | `60/min` |
| `POST` | `/api/v1/contact` | Valida, sanitizza, salva in DB e invia email SMTP | `ROLE_PUBLIC` | `FR-012` | `5/15min` per IP |

#### Dettaglio contratti chiave

##### `POST /api/v1/contact` — Invio messaggio pagina Contatti
- **Auth & Permessi:** `ROLE_PUBLIC` (protetto da rate limiting stretto + campo honeypot opzionale `website`).
- **Request Body:**
```json
{
  "senderName": "Mario Rossi",
  "senderEmail": "mario.rossi@example.com",
  "subject": "Richiesta informazioni su SprintDeck",
  "message": "Ciao, usiamo SprintDeck per i nostri sprint...",
  "privacyAccepted": true,
  "website": ""
}
```
  - `senderName`: string, obbligatorio, 2–100 char, sanitizzato.
  - `senderEmail`: string, obbligatorio, email RFC valida, max 190 char, nessun `\r`/`\n`.
  - `subject`: string, obbligatorio, 3–150 char, sanitizzato.
  - `message`: string, obbligatorio, 10–4000 char, sanitizzato (solo testo puro).
  - `privacyAccepted`: boolean, obbligatorio `true`.
  - `website`: string, opzionale (honeypot anti-bot; se valorizzato, scarto silenzioso senza salvare né inviare email).
- **Response `201 Created`:**
```json
{
  "data": {
    "id": 12,
    "status": "received",
    "createdAt": "2026-12-06T21:10:00Z"
  },
  "meta": { "requestId": "uuid" }
}
```
- **Errori specifici:** `400`, `422 (VALIDATION_ERROR)`, `429 (RATE_LIMIT_EXCEEDED)`.
- **Effetti collaterali:** Salva `contact_messages`, tenta invio SMTP, registra `audit_logs` (`contact.submitted`).

---

### 3.2 Risorsa: Sessioni di Planning Poker & Partecipanti

#### Riepilogo rapido
| Metodo | Path | Sommario | Auth / Ruoli | Requisito | Rate Limit |
|---|---|---|---|---|---|
| `POST` | `/api/v1/sessions` | Crea una nuova sessione (Semplificata o Completa) e assegna `ROLE_MODERATOR` | `ROLE_PUBLIC` | `FR-002` | `20/min` per IP |
| `POST` | `/api/v1/sessions/{sessionToken}/join` | Registra/aggiorna il partecipante (o moderatore) e imposta il `displayName` | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` (`X-User-Token`) | `FR-003` | `30/min` |
| `GET` | `/api/v1/sessions/{sessionToken}/state` | Polling stato completo sessione + aggiornamento `last_seen_at` | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` (`X-User-Token`) | `FR-004`, `FR-006` | `60/min` per token |
| `GET` | `/api/v1/sessions/{sessionToken}/realtime-token` | Emette JWT HS256 scoped per connessione/sottoscrizione al canale Centrifugo della stanza | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` (`X-User-Token`) | `FR-015` | `30/min` per token |
| `POST` | `/api/v1/sessions/{sessionToken}/heartbeat` | Aggiorna `participants.last_seen_at` senza ricaricare l'intero stato stanza (usato in modalità push) | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` (`X-User-Token`) | `FR-004`, `FR-015` | `60/min` per token |
| `POST` | `/api/v1/sessions/{sessionToken}/participants/{participantId}/ban` | Banna un partecipante e rimuove il suo voto sul turno aperto | `ROLE_MODERATOR` | `FR-007` | `20/min` |
| `GET` | `/api/v1/sessions/{sessionToken}/export` | Esporta risultati sessione `complete` (`?format=csv\|json`) | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` | `FR-009` | `15/min` |

#### Dettaglio contratti chiave

##### `POST /api/v1/sessions` — Creazione sessione
- **Auth & Permessi:** `ROLE_PUBLIC`. Se il client invia `X-User-Token` UUIDv4 valido viene riusato, altrimenti il BE genera un nuovo UUIDv4.
- **Request Body:**
```json
{
  "mode": "complete",
  "title": "Sprint 24 — Refinement Backend",
  "description": "Stima delle user story prioritarie",
  "moderatorName": "Luigi",
  "deck": {
    "type": "modified_fibonacci",
    "allowZero": true,
    "maxValue": "100",
    "allowQuestion": true,
    "allowCoffee": true
  },
  "initialRounds": [
    { "title": "US-101 Login OAuth", "description": "Integrazione provider esterno" },
    { "title": "US-102 Export CSV", "description": "Download tabella ordini" }
  ]
}
```
  - `mode`: enum `simplified` | `complete` (obbligatorio).
  - `title`: string, 1–120 char (obbligatorio).
  - `description`: string, 0–1000 char (opzionale).
  - `moderatorName`: string, 1–40 char (opzionale in creazione; se vuoto verrà chiesto all'ingresso stanza).
  - `deck`: oggetto configurazione validato contro `BR-004` (almeno 2 carte votabili).
  - `initialRounds`: array opzionale (solo se `mode = complete`, max 100 elementi).
- **Response `201 Created`:**
```json
{
  "data": {
    "sessionToken": "550e8400-e29b-41d4-a716-446655440000",
    "userToken": "a1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d",
    "role": "moderator",
    "state": { "...": "oggetto SessionState completo" }
  },
  "meta": { "requestId": "uuid" }
}
```

##### `GET /api/v1/sessions/{sessionToken}/state` — Polling stato completo
- **Auth & Permessi:** `X-User-Token` obbligatorio (UUIDv4). Se `user_token` non è ancora registrato nella sessione, ritorna metadati minimi (`joined: false`, titolo, descrizione, modalità) per mostrare il modale scelta nome senza esporre i voti. Se bannato → `403 PARTICIPANT_BANNED`.
- **Response `200 OK`:**
```json
{
  "data": {
    "session": {
      "sessionToken": "550e8400-e29b-41d4-a716-446655440000",
      "mode": "complete",
      "title": "Sprint 24 — Refinement Backend",
      "description": "Stima delle user story prioritarie",
      "deck": {
        "type": "modified_fibonacci",
        "allowZero": true,
        "maxValue": "100",
        "allowQuestion": true,
        "allowCoffee": true,
        "cards": ["0", "0.5", "1", "2", "3", "5", "8", "13", "20", "40", "100", "?", "coffee"]
      },
      "activeRoundId": 101,
      "pollingIntervalSeconds": 3,
      "offlineTimeoutSeconds": 15
    },
    "me": {
      "participantId": 12,
      "displayName": "Luigi",
      "role": "moderator",
      "joined": true,
      "myVote": "5"
    },
    "participants": [
      {
        "id": 12,
        "displayName": "Luigi",
        "role": "moderator",
        "isOnline": true,
        "hasVoted": true,
        "vote": "5"
      }
    ],
    "activeRound": {
      "id": 101,
      "position": 1,
      "title": "US-101 Login OAuth",
      "description": "Integrazione provider esterno",
      "status": "revealed",
      "acceptedVote": null,
      "statistics": {
        "totalVotes": 4,
        "numericVotesCount": 3,
        "average": 5.33,
        "nearestDeckValue": "5",
        "mode": ["5"],
        "distribution": { "3": 1, "5": 1, "8": 1, "?": 1 },
        "spreadSteps": 2,
        "adviceCode": "DISCUSS_SPREAD_AND_REVOTE"
      }
    },
    "rounds": [
      {
        "id": 101,
        "position": 1,
        "title": "US-101 Login OAuth",
        "description": "Integrazione provider esterno",
        "status": "revealed",
        "acceptedVote": null,
        "votesCount": 4,
        "completedAt": "2026-12-06T21:30:00Z",
        "statistics": { "...": "RoundStatistics (null se voting)" },
        "votes": [
          { "participantId": 12, "displayName": "Luigi", "cardValue": "5" }
        ]
      }
    ]
  },
  "meta": { "requestId": "uuid" }
}
```
  - *Nota sicurezza:* quando un turno ha `status === 'voting'`, il campo `vote` di tutti gli altri partecipanti in `participants[]` è sempre `null`, e nella relativa voce di `rounds[]` i campi `votes` (`[]`), `statistics` (`null`) e `completedAt` (`null`) non espongono mai i voti coperti; solo `me.myVote` espone il proprio voto.

---

### 3.3 Risorsa: Turni e Votazione

#### Riepilogo rapido
| Metodo | Path | Sommario | Auth / Ruoli | Requisito | Rate Limit |
|---|---|---|---|---|---|
| `PUT` | `/api/v1/sessions/{sessionToken}/rounds/{roundId}/vote` | Invia o aggiorna il proprio voto (innesca auto-reveal se tutti gli online hanno votato) | `ROLE_MODERATOR`, `ROLE_PARTICIPANT` | `FR-005`, `FR-006` | `60/min` |
| `POST` | `/api/v1/sessions/{sessionToken}/rounds/{roundId}/reveal` | Gira manualmente le carte del turno attivo | `ROLE_MODERATOR` | `FR-005`, `FR-007` | `30/min` |
| `POST` | `/api/v1/sessions/{sessionToken}/rounds/{roundId}/reset` | In `complete` resetta i voti e riporta il turno in `voting`; in `simplified` archivia il turno se `revealed` con voti (salvando snapshot statistiche) e crea/attiva il turno successivo `Round N+1` (altrimenti reset in place) | `ROLE_MODERATOR` | `FR-007`, `FR-008`, `FR-016` | `30/min` |
| `POST` | `/api/v1/sessions/{sessionToken}/rounds` | Aggiunge un nuovo turno in coda (solo `mode = complete`) | `ROLE_MODERATOR` | `FR-008` | `30/min` |
| `POST` | `/api/v1/sessions/{sessionToken}/rounds/{roundId}/activate` | Seleziona/naviga al turno indicato (avanti/indietro, solo `mode = complete`) | `ROLE_MODERATOR` | `FR-008` | `60/min` |
| `POST` | `/api/v1/sessions/{sessionToken}/rounds/{roundId}/accept` | Accetta il voto finale del turno (qualsiasi carta del mazzo, solo `mode = complete`) | `ROLE_MODERATOR` | `FR-008` | `30/min` |

---

### 3.4 Risorsa: Amministrazione (Dashboard Admin)

#### Riepilogo rapido
| Metodo | Path | Sommario | Auth / Ruoli | Requisito | Rate Limit |
|---|---|---|---|---|---|
| `POST` | `/api/v1/admin/login` | Login amministratore (Argon2id + cookie `HttpOnly`) | `ROLE_PUBLIC` | `FR-013` | `5/15min` per IP |
| `POST` | `/api/v1/admin/logout` | Invalida la sessione admin corrente e cancella il cookie | `ROLE_ADMIN` | `FR-013` | `30/min` |
| `GET` | `/api/v1/admin/me` | Verifica sessione admin attiva e restituisce token CSRF | `ROLE_ADMIN` | `FR-013` | `60/min` |
| `GET` | `/api/v1/admin/dashboard` | Statistiche KPI aggregate (incl. online live, turni, medie, 7gg, SMTP), trend 30 giorni, distribuzione modalità/mazzi e sessioni recenti | `ROLE_ADMIN` | `FR-014` | `60/min` |
| `GET` | `/api/v1/admin/sessions` | Elenco paginato e filtrabile di tutte le sessioni (con conteggi partecipanti, online, turni, voti, creazione, scadenza) | `ROLE_ADMIN` | `FR-014` | `60/min` |
| `GET` | `/api/v1/admin/sessions/{id}` | Dettaglio completo sessione: descrizione, mazzo, partecipanti (nome, ruolo, IP, voti, stato) e lista turni salvati con voti e statistiche | `ROLE_ADMIN` | `FR-014` | `60/min` |
| `POST` | `/api/v1/admin/sessions/cleanup` | Elimina le sessioni scadute (`last_activity_at < cutoff`) | `ROLE_ADMIN` | `FR-014` | `10/min` |
| `GET` | `/api/v1/admin/contacts` | Elenco paginato e filtrabile messaggi contatti | `ROLE_ADMIN` | `FR-014` | `60/min` |
| `PATCH` | `/api/v1/admin/contacts/{id}` | Aggiorna stato messaggio (`unread` \| `read` \| `archived`) | `ROLE_ADMIN` | `FR-014` | `60/min` |
| `DELETE` | `/api/v1/admin/contacts/{id}` | Eliminazione definitiva messaggio (GDPR) | `ROLE_ADMIN` | `FR-014` | `30/min` |
| `GET` | `/api/v1/admin/audit-logs` | Elenco paginato e filtrabile dell'audit log | `ROLE_ADMIN` | `FR-014` | `60/min` |

---

## 4. Health Check e Endpoint Operativi

| Metodo | Path | Auth | Scopo | Risposta attesa |
|---|---|---|---|---|
| `GET` | `/api/v1/health/live` | Pubblico | Liveness probe + versione app corrente | `200 {"status":"ok","version":"0.1.0"}` |
| `GET` | `/api/v1/health/ready` | Pubblico | Readiness probe (connessione MariaDB + configurazione caricata) | `200 {"status":"ready","version":"0.1.0","checks":{"database":"ok"}}` o `503` |
| `GET` | `/api/v1/changelog` | Pubblico | Espone il changelog strutturato da `changelog.json` | `200 {"data":[{"version":"0.1.0","date":"2026-12-06","title":"Bootstrap iniziale","changes":["Scaffolding iniziale"]}]}` |
| `GET` | `/metrics` | Non applicabile | Non previsto in v1 (metriche aggregate visibili in Dashboard Admin) | `Non applicabile — monitoring via /api/v1/health/ready e Dashboard Admin` |

---

## 5. Eventi Real-Time e Webhook

### 5.1 Canali Real-Time (WebSocket / SSE)
Non applicabile — in v1 la sincronizzazione della stanza avviene tramite polling HTTP (`GET /api/v1/sessions/{sessionToken}/state`) ogni `3` secondi (configurabile). WebSocket/SSE sono esplicitamente posticipati a `FR-015` (Post-MVP).

### 5.2 Webhook in ingresso
Non applicabile — nessuna integrazione esterna con webhook in ingresso prevista in v1.

### 5.3 Webhook in uscita
Non applicabile — nessun webhook in uscita previsto in v1.

---

## 6. Interfaccia CLI / Bot / IPC

L'applicazione è primariamente HTTP/Web; espone tuttavia 2 utility CLI amministrative/operative lato backend per migrazioni e manutenzione sul VPS:

| Comando | Argomenti e Flag | Input / Output | Exit Codes | Requisito |
|---|---|---|---|---|
| `php backend/bin/migrate.php` | `up \| down \| status \| verify` | Applica/rollbacka/verifica migrazioni SQL su MariaDB (`stdout` testo strutturato) | `0` ok, `1` errore DB/SQL, `2` uso errato | Infra / `ADR-003` |
| `php backend/bin/cleanup-sessions.php` | `[--dry-run]` | Pulisce le sessioni scadute oltre `session_expiration_days` (eseguibile anche da cron VPS) | `0` ok, `1` errore | `FR-014`, `BR-010` |

---

## 7. Contratti con Servizi Esterni (Outbound APIs)

| Servizio esterno | Scopo | Tipo integrazione | Timeout & Retry | Fallback in caso di indisponibilità |
|---|---|---|---|---|
| Server Email / SMTP del VPS (allineato a `LuigiFiorelli`) | Invio notifica email per i messaggi del form Contatti (`FR-012`) | `PHPMailer` (driver configurabile `smtp` o `mail` in `backend/config/config.json`) | Connect timeout `5s`, command timeout `10s`; nessun retry bloccante in HTTP | Il messaggio rimane salvato in `contact_messages` con `email_sent = 0` ed errore registrato per la Dashboard Admin |

---

## 8. Questioni Aperte

Nessuna questione aperta bloccante.
