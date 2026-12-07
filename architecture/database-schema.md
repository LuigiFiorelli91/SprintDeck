# DATABASE SCHEMA — Specifica del Modello Dati

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `functional-spec.md`

---

## 1. Motore e Infrastruttura Dati

- **DBMS primario:** `MariaDB 10.11+` / `11.x` (motore `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`)
- **Driver / Client / ORM:** `PHP 8.3+ PDO` (`ext-pdo_mysql`) con query parametrizzate native (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`) — nessun ORM pesante, Repository Pattern tipizzato.
- **Hosting / Ambiente:** MariaDB già installato sul server VPS Linux condiviso (in locale: MariaDB locale o Docker MariaDB opzionale per lo sviluppo — vedi `infrastructure.md`).
- **Altri datastore (se presenti):**
  - **Cache / Sessioni:** `Non applicabile — sessioni admin e rate limit persistiti su tabelle MariaDB leggere (zero servizi extra sul VPS)`
  - **Ricerca Full-Text / Vettoriale:** `Non applicabile — filtri relazionali su indici B-Tree`
  - **Code / Event Streaming:** `Non applicabile — invio email sincrono con timeout corto e fallback stato in DB`
  - **File / Object Storage:** `Non applicabile — nessun upload file utente; asset .webp statici serviti da Nginx`
- **Motivazione delle scelte (riferimento ADR):** Vedi `ADR-002` e `ADR-003` in `implementation-plan.md`.

---

## 2. Convenzioni e Pattern Trasversali

### 2.1 Convenzioni di denominazione e tipi standard
- **Tabelle:** `snake_case` plurale (`sessions`, `rounds`, `participants`, `votes`, `contact_messages`, `admin_sessions`, `audit_logs`, `rate_limits`, `schema_migrations`).
- **Colonne:** `snake_case`.
- **Chiavi primarie (SEMPRE intere):** `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY` su **tutte** le tabelle applicative.
  - Per le risorse esposte in URL/API pubbliche (`sessions`, `participants`), si affianca una colonna dedicata `session_token CHAR(36) UNIQUE` / `user_token CHAR(36)` per impedire enumerazione di ID, mantenendo `id` intero come PK/FK interna.
- **Chiavi esterne (SEMPRE intere):** `<entità_singolare>_id BIGINT UNSIGNED` referenziante `<tabella>(id)`.
- **Indici e vincoli:** `idx_<tabella>_<colonne>`, `uq_<tabella>_<colonne>`, `fk_<tabella>_<riferimento>`, `chk_<tabella>_<regola>`.
- **Colonne automatiche di creazione e modifica (OBBLIGATORIE su ogni tabella):**
  - `created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)` (UTC).
  - `updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` (UTC, aggiornata automaticamente da MariaDB ad ogni `UPDATE`).
  - La connessione PDO imposta sempre `SET time_zone = '+00:00'` all'apertura per garantire coerenza UTC assoluta.
- **Valute / Importi:** `Non applicabile — nessuna gestione monetaria prevista`.

### 2.2 Strategia Multi-Tenancy
- **Modello:** `Single-tenant` (spazio unico condiviso per tutte le sessioni; isolamento logico per `session_id` verificato da `session_token` + `user_token`).
- **Garanzie di isolamento dati:** Ogni operazione di stanza filtra sempre per `session_id` risolto dal `session_token` GUID e verifica l'appartenenza di `user_token` alla sessione stessa.

### 2.3 Cancellazione (Soft Delete vs Hard Delete), Audit e Concorrenza
- **Strategia eliminazione:** Hard delete con `ON DELETE CASCADE` sulle sessioni scadute (`cleanup`) e sui messaggi di contatto eliminati dall'admin (conformità GDPR); nessuna tabella orfana.
- **Campi di audit:** `created_at` e `updated_at` automatici su ogni tabella + tabella dedicata `audit_logs` append-only per eventi applicativi e di sicurezza.
- **Concorrenza / Locking:** Transazioni `InnoDB` con `SELECT ... FOR UPDATE` sulla riga `rounds` durante l'invio del voto e lo svelamento automatico (`BR-007`) per evitare race condition tra due ultimi voti simultanei.

---

## 3. Diagramma Entità-Relazioni (ER)

```mermaid
erDiagram
    SESSIONS ||--o{ ROUNDS : has
    SESSIONS ||--o{ PARTICIPANTS : contains
    ROUNDS ||--o{ VOTES : collects
    PARTICIPANTS ||--o{ VOTES : casts

    SESSIONS {
        bigint id PK
        char session_token UK
        varchar mode
        varchar title
        text description
        varchar deck_type
        json deck_config_json
        bigint active_round_id
        datetime last_activity_at
        datetime created_at
        datetime updated_at
    }
    ROUNDS {
        bigint id PK
        bigint session_id FK
        int position
        varchar title
        text description
        varchar status
        varchar accepted_vote
        json stats_snapshot_json
        datetime created_at
        datetime updated_at
    }
    PARTICIPANTS {
        bigint id PK
        bigint session_id FK
        char user_token
        varchar display_name
        varchar role
        varchar ip_address
        tinyint is_banned
        datetime last_seen_at
        datetime created_at
        datetime updated_at
    }
    VOTES {
        bigint id PK
        bigint round_id FK
        bigint participant_id FK
        varchar card_value
        datetime created_at
        datetime updated_at
    }
    CONTACT_MESSAGES {
        bigint id PK
        varchar sender_name
        varchar sender_email
        varchar subject
        text message_body
        varchar status
        tinyint email_sent
        varchar email_error
        datetime created_at
        datetime updated_at
    }
    ADMIN_SESSIONS {
        bigint id PK
        char token_hash UK
        varchar ip_address
        varchar user_agent
        datetime expires_at
        datetime created_at
        datetime updated_at
    }
    AUDIT_LOGS {
        bigint id PK
        varchar event_type
        varchar actor_role
        varchar actor_ref
        bigint session_id
        varchar ip_address
        json metadata_json
        datetime created_at
        datetime updated_at
    }
    RATE_LIMITS {
        bigint id PK
        varchar bucket_key UK
        int hits
        datetime window_reset_at
        datetime created_at
        datetime updated_at
    }
```

---

## 4. Entità e Schema Dettagliato

### 4.1 `sessions`
- **Descrizione:** Rappresenta una sessione live di Planning Poker (Semplificata o Completa).
- **Ambito / Modulo (`functional-spec.md`):** Creazione e gestione sessione (`FR-002`, `FR-003`, `FR-004`, `FR-014`).
- **Multi-tenant:** `No (globale, isolata per session_token GUID)`
- **Strategia cancellazione:** `Hard delete` alla pulizia delle sessioni scadute (`BR-010`).

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `session_token` | `CHAR(36)` | no | — | `UK` (`uq_sessions_token`) | No (Token accesso) | UUIDv4 condiviso nel link |
| `mode` | `VARCHAR(16)` | no | `'simplified'` | `CHECK (mode IN ('simplified','complete'))` | No | Modalità operativa |
| `title` | `VARCHAR(120)` | no | — | — | No | Titolo sanitizzato |
| `description` | `TEXT` | sì | `NULL` | — | No | Descrizione opzionale (max 1000 char validati) |
| `deck_type` | `VARCHAR(32)` | no | `'modified_fibonacci'` | `CHECK` | No | Uno dei 5 mazzi (`BR-004`) |
| `deck_config_json` | `LONGTEXT` | no | — | `CHECK (JSON_VALID(deck_config_json))` | No | JSON con `allowZero`, `maxValue`, `allowQuestion`, `allowCoffee`, `cards[]` |
| `active_round_id` | `BIGINT UNSIGNED` | sì | `NULL` | `idx_sessions_active_round` | No | ID del turno attualmente attivo |
| `last_activity_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | `idx_sessions_last_activity` | No | Aggiornata al polling/azioni per scadenza 60 gg |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

- **Indici:** `uq_sessions_token (session_token)`, `idx_sessions_last_activity (last_activity_at)`, `idx_sessions_created_at (created_at)`.
- **Chiavi esterne e ON DELETE:** `active_round_id` referenzia logicamente `rounds(id)` (gestito applicativamente in transazione per evitare dipendenza circolare in creazione/cancellazione).

### 4.2 `rounds`
- **Descrizione:** Singolo turno / user story di una sessione. Sia in modalità `simplified` (dove ogni riavvio di un turno `revealed` con voti archivia il turno e avanza al successivo) sia in `complete` contiene da 1 a 200 turni ordinati per `position`.
- **Ambito / Modulo (`functional-spec.md`):** Votazione, svelamento, modalità Completa (`FR-005`, `FR-006`, `FR-008`, `FR-009`).
- **Multi-tenant:** `No (scoped via session_id)`
- **Strategia cancellazione:** `Hard delete` via `ON DELETE CASCADE` da `sessions`.

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `session_id` | `BIGINT UNSIGNED` | no | — | `FK -> sessions(id)` | No | Sessione proprietaria |
| `position` | `INT UNSIGNED` | no | `1` | `uq_rounds_session_position` | No | Ordine progressivo `1..N` |
| `title` | `VARCHAR(160)` | no | — | — | No | Titolo turno (default es. "Round 1") |
| `description` | `TEXT` | sì | `NULL` | — | No | Descrizione turno (max 2000 char) |
| `status` | `VARCHAR(16)` | no | `'voting'` | `CHECK (status IN ('voting','revealed','accepted'))` | No | Stato macchina a stati |
| `accepted_vote` | `VARCHAR(16)` | sì | `NULL` | — | No | Carta finale accettata dal Moderatore |
| `stats_snapshot_json` | `LONGTEXT` | sì | `NULL` | `CHECK (stats_snapshot_json IS NULL OR JSON_VALID(stats_snapshot_json))` | No | Snapshot statistiche al momento dell'accettazione |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

- **Indici:** `uq_rounds_session_position (session_id, position)`, `idx_rounds_session_status (session_id, status)`.
- **Chiavi esterne e ON DELETE:** `fk_rounds_session`: `session_id -> sessions(id) ON DELETE CASCADE`.

### 4.3 `participants`
- **Descrizione:** Moderatore e partecipanti associati a una specifica sessione tramite `user_token`.
- **Ambito / Modulo (`functional-spec.md`):** Accesso, presenza, ban (`FR-003`, `FR-004`, `FR-007`).
- **Multi-tenant:** `No (scoped via session_id)`
- **Strategia cancellazione:** `Hard delete` via `ON DELETE CASCADE` da `sessions`.

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `session_id` | `BIGINT UNSIGNED` | no | — | `FK -> sessions(id)` | No | Sessione di appartenenza |
| `user_token` | `CHAR(36)` | no | — | `uq_participants_session_token` | Riservato (Token) | UUIDv4 salvato in `localStorage` (30 gg); mai esposto ad altri utenti |
| `display_name` | `VARCHAR(40)` | no | `''` | — | No (Nickname) | Nome scelto dall'utente nella stanza |
| `role` | `VARCHAR(16)` | no | `'participant'` | `CHECK (role IN ('moderator','participant'))` | No | Ruolo nella sessione |
| `ip_address` | `VARCHAR(45)` | sì | `NULL` | — | PII (Tecnico) | Indirizzo IPv4/IPv6 del client al momento della creazione/join (visibile solo a `ROLE_ADMIN`) |
| `is_banned` | `TINYINT(1)` | no | `0` | `CHECK (is_banned IN (0,1))` | No | `1` se bannato dal Moderatore |
| `last_seen_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | `idx_participants_session_seen` | No | Aggiornato ad ogni polling/azione (soglia offline 15s) |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

- **Indici:** `uq_participants_session_token (session_id, user_token)`, `idx_participants_session_seen (session_id, is_banned, last_seen_at)`.
- **Chiavi esterne e ON DELETE:** `fk_participants_session`: `session_id -> sessions(id) ON DELETE CASCADE`.

### 4.4 `votes`
- **Descrizione:** Singolo voto espresso da un partecipante su uno specifico turno.
- **Ambito / Modulo (`functional-spec.md`):** Votazione e statistiche (`FR-005`, `FR-006`, `FR-009`).
- **Multi-tenant:** `No (scoped via round_id)`
- **Strategia cancellazione:** `Hard delete` su reset turno, ban partecipante o scadenza sessione.

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `round_id` | `BIGINT UNSIGNED` | no | — | `FK -> rounds(id)` | No | Turno votato |
| `participant_id` | `BIGINT UNSIGNED` | no | — | `FK -> participants(id)` | No | Autore del voto |
| `card_value` | `VARCHAR(16)` | no | — | — | No | Valore carta validato contro `deck_config_json` |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

- **Indici:** `uq_votes_round_participant (round_id, participant_id)`, `idx_votes_participant (participant_id)`.
- **Chiavi esterne e ON DELETE:** `fk_votes_round -> rounds(id) ON DELETE CASCADE`, `fk_votes_participant -> participants(id) ON DELETE CASCADE`.

### 4.5 `contact_messages`
- **Descrizione:** Messaggi inviati dal form pubblico Contatti, salvati per la Dashboard Admin e tracciati rispetto all'invio SMTP.
- **Ambito / Modulo (`functional-spec.md`):** Contatti e Dashboard Admin (`FR-012`, `FR-014`).
- **Multi-tenant:** `No`
- **Strategia cancellazione:** `Hard delete` su richiesta Admin (GDPR).

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `sender_name` | `VARCHAR(100)` | no | — | — | PII | Nome mittente sanitizzato |
| `sender_email` | `VARCHAR(190)` | no | — | — | PII | Email mittente validata |
| `subject` | `VARCHAR(150)` | no | — | — | Confidenziale | Oggetto messaggio |
| `message_body` | `TEXT` | no | — | — | Confidenziale | Corpo messaggio (testo puro sanitizzato, max 4000 char) |
| `status` | `VARCHAR(16)` | no | `'unread'` | `CHECK (status IN ('unread','read','archived'))` | No | Stato gestione admin |
| `email_sent` | `TINYINT(1)` | no | `0` | `CHECK (email_sent IN (0,1))` | No | `1` se inoltro email riuscito |
| `email_error` | `VARCHAR(255)` | sì | `NULL` | — | No | Messaggio errore SMTP sintetico (senza credenziali) |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | `idx_contact_created` | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

- **Indici:** `idx_contact_status_created (status, created_at DESC)`.

### 4.6 `admin_sessions`
- **Descrizione:** Sessioni autenticate dell'Amministratore (memorizza solo l'hash SHA-256 del token del cookie `HttpOnly`).
- **Ambito / Modulo (`functional-spec.md`):** Auth Admin (`FR-013`).
- **Multi-tenant:** `No`
- **Strategia cancellazione:** `Hard delete` al logout o alla scadenza.

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `token_hash` | `CHAR(64)` | no | — | `UK` (`uq_admin_sessions_hash`) | Riservato | SHA-256 hex del cookie token |
| `ip_address` | `VARCHAR(45)` | no | — | — | PII (Tecnico) | IPv4/IPv6 client |
| `user_agent` | `VARCHAR(255)` | no | `''` | — | No | User-Agent troncato |
| `expires_at` | `DATETIME(6)` | no | — | `idx_admin_sessions_expires` | No | Scadenza sessione (default +8h) |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

### 4.7 `audit_logs`
- **Descrizione:** Registro append-only degli eventi applicativi e di sicurezza (utilizzato anche per statistiche storiche in Dashboard Admin).
- **Ambito / Modulo (`functional-spec.md`):** Audit e statistiche (`FR-013`, `FR-014`).
- **Multi-tenant:** `No`
- **Strategia cancellazione:** Retention 365 giorni (pulizia opzionale schedulata; nessuna modifica/cancellazione ordinaria).

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `event_type` | `VARCHAR(64)` | no | — | `idx_audit_event_created` | No | Es. `session.created`, `participant.joined`, `round.revealed`, `admin.login_failed` |
| `actor_role` | `VARCHAR(16)` | no | `'public'` | — | No | `public`, `moderator`, `participant`, `admin`, `system` |
| `actor_ref` | `VARCHAR(64)` | sì | `NULL` | — | No | Riferimento pseudonimizzato (es. `participant:12`, `admin`) |
| `session_id` | `BIGINT UNSIGNED` | sì | `NULL` | `idx_audit_session` | No | ID sessione correlata (senza FK CASCADE per mantenere lo storico dopo cleanup) |
| `ip_address` | `VARCHAR(45)` | sì | `NULL` | — | PII (Tecnico) | IP troncato/registrato per sicurezza |
| `metadata_json` | `LONGTEXT` | sì | `NULL` | `CHECK (metadata_json IS NULL OR JSON_VALID(metadata_json))` | No | Metadati sintetici non sensibili |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | `idx_audit_created` | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

### 4.8 `rate_limits`
- **Descrizione:** Contatori a finestra fissa per il rate limiting senza necessità di Redis sul VPS condiviso.
- **Ambito / Modulo (`functional-spec.md`):** Sicurezza (`FR-012`, `FR-013`, `security.md`).
- **Multi-tenant:** `No`
- **Strategia cancellazione:** `Hard delete` periodico delle finestre scadute.

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | no | `AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `bucket_key` | `VARCHAR(128)` | no | — | `UK` (`uq_rate_limits_bucket`) | No | Es. `admin_login:<sha256_ip>` |
| `hits` | `INT UNSIGNED` | no | `0` | — | No | Numero richieste nella finestra |
| `window_reset_at` | `DATETIME(6)` | no | — | `idx_rate_limits_reset` | No | Timestamp scadenza finestra |
| `created_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6)` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `DATETIME(6)` | no | `CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` | — | No | Modifica automatica UTC (DB) |

---

## 5. Relazioni e Integrità Referenziale

| Entità A | Cardinalità | Entità B | Tabella Join | Comportamento `ON DELETE` | Note |
|---|---|---|---|---|---|
| `sessions` | `1:N` | `rounds` | — | `CASCADE` | Eliminare una sessione scaduta rimuove i suoi turni |
| `sessions` | `1:N` | `participants` | — | `CASCADE` | Eliminare una sessione rimuove i suoi partecipanti |
| `rounds` | `1:N` | `votes` | — | `CASCADE` | Eliminare un turno rimuove i suoi voti |
| `participants` | `1:N` | `votes` | — | `CASCADE` | Eliminare un partecipante rimuove i suoi voti |

---

## 6. Enumerazioni e Dati di Riferimento

### 6.1 Enumerazioni di dominio

| Nome Enum | Implementazione DB | Valori ammessi | Note |
|---|---|---|---|
| `session_mode` | `VARCHAR(16) + CHECK` | `simplified`, `complete` | Allineato a `functional-spec.md` e `api-spec.md` |
| `deck_type` | `VARCHAR(32) + CHECK` | `modified_fibonacci`, `fibonacci`, `powers_of_two`, `sequential`, `tshirt` | 5 mazzi predefiniti (`BR-004`) |
| `round_status` | `VARCHAR(16) + CHECK` | `voting`, `revealed`, `accepted` | Macchina a stati turno |
| `participant_role` | `VARCHAR(16) + CHECK` | `moderator`, `participant` | Ruolo nella stanza |
| `contact_status` | `VARCHAR(16) + CHECK` | `unread`, `read`, `archived` | Stato gestione admin |

### 6.2 Tabelle di lookup / configurazione
- `schema_migrations` (tabella tecnica di tracking del runner migrazioni): `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `version VARCHAR(64) UNIQUE NOT NULL`, `name VARCHAR(255) NOT NULL`, `applied_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)`, `created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)`, `updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)`.

---

## 7. File, Media e Object Storage

Non applicabile — solo dati strutturati. Nessun upload file da parte degli utenti; le illustrazioni statiche `.webp` delle carte sono asset versionati nel frontend (`frontend/public/assets/cards/`), e gli export CSV/JSON vengono generati on-the-fly in memoria dal backend.

---

## 8. Indicizzazione, Pattern di Query e Performance

### 8.1 Query critiche e indici dedicati

| Query / Caso d'uso frequente | Tabella | Indice previsto | Frequenza stimata |
|---|---|---|---|
| Polling stato stanza per `session_token` | `sessions` | `uq_sessions_token (session_token)` | Altissima (ogni 3s per client) |
| Lista partecipanti + stato online/offline | `participants` | `idx_participants_session_seen (session_id, is_banned, last_seen_at)` | Altissima |
| Lookup partecipante da `(session_id, user_token)` | `participants` | `uq_participants_session_token (session_id, user_token)` | Altissima |
| Lettura voti del turno attivo | `votes` | `uq_votes_round_participant (round_id, participant_id)` | Altissima |
| Lista ordinata turni della sessione | `rounds` | `uq_rounds_session_position (session_id, position)` | Alta |
| Pulizia sessioni scadute (`last_activity_at < cutoff`) | `sessions` | `idx_sessions_last_activity (last_activity_at)` | Giornaliera / su richiesta Admin |
| KPI e trend Dashboard Admin | `audit_logs` | `idx_audit_event_created (event_type, created_at)` | Bassa |

- **Stima volumi (anno 1 e anno 3):** Anno 1: ~5.000 sessioni, ~30.000 partecipanti, ~120.000 voti (< 50 MB totali); Anno 3: ~25.000 sessioni (< 250 MB totali grazie al cleanup a 60 gg).
- **Partizionamento / Archiviazione:** Non necessario per i volumi stimati.
- **Connection pooling:** Connessione PDO persistente/per-request gestita da PHP-FPM (`pm.max_children` calibrato sul VPS).

---

## 9. Privacy, Retention e Anonimizzazione Dati (GDPR / Compliance)

| Tabella | Campi PII / Sensibili | Periodo di retention | Strategia cancellazione / Diritto all'oblio |
|---|---|---|---|
| `contact_messages` | `sender_name`, `sender_email` | Fino a gestione/eliminazione da Dashboard Admin (consigliato max 12 mesi) | Eliminazione definitiva (`DELETE`) eseguibile in 1 click da Dashboard Admin |
| `sessions` / `participants` / `votes` | `display_name` (nickname non identificativo), `user_token`, `ip_address` (PII tecnico solo admin) | `60 giorni` dall'ultimo accesso (`last_activity_at`, configurabile) | Hard delete automatico/manuale via cleanup sessioni scadute (`CASCADE`) |
| `audit_logs` | `ip_address` | `365 giorni` | Pulizia/anonimizzazione IP sui record oltre 365 giorni |
| `admin_sessions` | `token_hash`, `ip_address` | `8 ore` (scadenza cookie) | Hard delete al logout o alla scadenza |

---

## 10. Migrazioni e Versionamento dello Schema

- **Strumento di migrazione scelto:** Runner SQL PHP dedicato (`backend/bin/migrate.php`, vedi `ADR-003`) basato su PDO senza dipendenze binarie esterne, con tabella `schema_migrations` e lock cooperativo MariaDB (`GET_LOCK('sprintdeck_migrations', 10)`).
- **Directory migrazioni:** `migrations/` nella root del repository.
- **Convenzione nomi file (coppia obbligatoria `up` + `down`):**
  - `000001_init_schema.up.sql` e `000001_init_schema.down.sql`
  - Numerazione progressiva a 6 cifre (`000002_<slug>.up.sql` / `.down.sql`).
- **Regole obbligatorie di migrazione:**
  1. **Append-Only:** mai modificare una migrazione già committata/rilasciata; ogni modifica crea una nuova coppia `up`/`down`.
  2. **Idempotenza garantita:** ogni script `up` utilizza `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, `CREATE INDEX IF NOT EXISTS` (nativamente supportati da MariaDB 10.11+); ogni script `down` utilizza `DROP TABLE IF EXISTS`, `DROP COLUMN IF EXISTS`, `DROP INDEX IF EXISTS`.
  3. **Verifica automatica:** in sviluppo e CI viene eseguito `php backend/bin/migrate.php verify` che testa il ciclo `up -> down -> up` + riesecuzione idempotente su DB di test pulito.
  4. **Retrocompatibilità (Expand-and-Contract):** modifiche distruttive (rinomina/rimozione colonne) vanno divise in migrazioni separate per preservare compatibilità con la release precedente.
  5. **Migrazione di bootstrap (`000001_init_schema`):** crea tutte le tabelle MVP con PK intere `BIGINT UNSIGNED AUTO_INCREMENT` e colonne automatiche `created_at` / `updated_at` (`DATETIME(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)`).
- **Esecuzione negli ambienti:** Eseguita automaticamente da `dist/install.sh` sul VPS e tramite i comandi in `coding-standards.md` Sezione 10 in locale/CI.

---

## 11. Seed e Dati Iniziali (Bootstrap)

- **Dati obbligatori di bootstrap (tutti gli ambienti):** Nessun dato obbligatorio su DB (le credenziali dell'Amministratore unico sono gestite in `backend/config/config.json` con password Argon2id generata alla prima installazione).
- **Dati demo/sviluppo (solo local/dev):** Script `backend/bin/seed.php` che popola 2 sessioni demo (1 `simplified`, 1 `complete` con 3 turni), partecipanti, voti e 2 messaggi contatti di esempio.
- **Strategia di idempotenza:** Chiavi deterministiche fisse (UUID demo riservati) con `INSERT IGNORE` / `ON DUPLICATE KEY UPDATE`: rieseguire il seed non crea duplicati né errori.
- **Comando standard:** `php backend/bin/seed.php` (vedi `coding-standards.md` Sezione 10).

---

## 12. Backup, Ripristino e Alta Disponibilità

- **Frequenza backup e Point-in-Time Recovery (PITR):** Dump giornaliero cifrato (`mysqldump --single-transaction --routines --triggers | gzip | gpg/openssl`) schedulato via cron sul VPS con retention 14–30 giorni; copia opzionale off-site.
- **Obiettivi RPO / RTO:** `RPO <= 24h`, `RTO <= 2h` (coerente con SLA *Best effort* in `request.md`).
- **Replica / High Availability:** Single primary MariaDB sul VPS condiviso.

---

## 13. Questioni Aperte

Nessuna questione aperta bloccante.
