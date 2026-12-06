# DATABASE SCHEMA — Specifica del Modello Dati

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO | NON APPLICABILE]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `functional-spec.md`

> **Scopo:** definire in modo completo e non ambiguo la persistenza
> dell'applicazione: motori dati, diagramma ER, entità/collezioni, vincoli,
> relazioni, multi-tenancy, indici, file storage, privacy dati, migrazioni e
> seed. È la Single Source of Truth per lo strato dati.
>
> **Istruzioni per l'AI:**
> - Assicurati che ogni entità e stato del glossario in `functional-spec.md`
>   sia modellato qui con nomi e tipi coerenti.
> - **Standard obbligatori del template (salvo deroga esplicita confermata dall'utente):**
>   1. **Chiavi primarie sempre intere (`BIGINT` / `INTEGER` auto-increment/identity)** su tutte le tabelle e relative chiavi esterne (`BIGINT`). Se occorre evitare l'enumerazione di ID in URL/API pubbliche, affianca una colonna secondaria opzionale `public_id` (es. UUID/ULID/slug) mantenendo comunque la PK/FK intera nel DB.
>   2. **Colonne di creazione e modifica automatiche a livello DB** (`created_at` e `updated_at`) presenti su **ogni** tabella, valorizzate e aggiornate automaticamente dal DBMS (default + trigger `BEFORE UPDATE` su PostgreSQL/SQLite oppure `ON UPDATE CURRENT_TIMESTAMP` su MySQL), così restano affidabili anche in caso di query SQL dirette o migrazioni.
>   3. **Sistema di migrazioni idempotente con `up` e `down` retrocompatibili (anche scritte a mano):** ogni modifica allo schema crea sempre una **nuova** migrazione con script `up` e `down` idempotenti e retrocompatibili (Sezione 10).
> - Se l'applicazione usa un database NoSQL (es. MongoDB, DynamoDB), adatta la
>   Sezione 4 documentando collezioni, struttura JSON dei documenti, embedding
>   vs referencing e chiavi di partizione/sort (mantenendo comunque timestamp
>   automatici e migrazioni versionate idempotenti).
> - Evita sempre tipi floating-point (`FLOAT`/`DOUBLE`) per importi monetari:
>   usa `NUMERIC`/`DECIMAL` o interi in centesimi (`BIGINT`/`INTEGER`).
> - Usa sempre timestamp con timezone in UTC (`TIMESTAMPTZ` / ISO-8601 UTC).
> - Per sezioni non applicabili scrivi `Non applicabile — [motivo]`.

---

## 1. Motore e Infrastruttura Dati

- **DBMS primario:** `[es. PostgreSQL 16 | SQLite 3 | MySQL 8 | MongoDB 7 | ...]`
- **Driver / Client / ORM:** `[es. Prisma 6 / Drizzle / SQLAlchemy 2 + asyncpg / ...]`
- **Hosting / Ambiente:** `[es. Container Docker locale; Managed PostgreSQL in prod — vedi infrastructure.md]`
- **Altri datastore (se presenti):**
  - **Cache / Sessioni:** `[es. Redis 7 | Non applicabile]`
  - **Ricerca Full-Text / Vettoriale:** `[es. PostgreSQL tsvector / pgvector / Meilisearch | Non applicabile]`
  - **Code / Event Streaming:** `[es. Redis BullMQ / RabbitMQ / Kafka | Non applicabile]`
  - **File / Object Storage:** `[es. S3 / Cloudflare R2 / MinIO locale / Filesystem | Non applicabile]`
- **Motivazione delle scelte (riferimento ADR):** `[es. Vedi ADR-002 in implementation-plan.md]`

---

## 2. Convenzioni e Pattern Trasversali

### 2.1 Convenzioni di denominazione e tipi standard
- **Tabelle / Collezioni:** `[es. snake_case plurale, es. user_accounts]`
- **Colonne / Campi:** `[es. snake_case]`
- **Chiavi primarie (SEMPRE intere):** `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY` (PostgreSQL) / `BIGINT AUTO_INCREMENT PRIMARY KEY` (MySQL) / `INTEGER PRIMARY KEY AUTOINCREMENT` (SQLite). *(Opzionale: colonna `public_id UUID/TEXT UNIQUE` solo sulle risorse esposte pubblicamente dove si vuole evitare enumerazione.)*
- **Chiavi esterne (SEMPRE intere):** `<entità_singolare>_id BIGINT` referenziante `<tabella>(id)`.
- **Indici e vincoli:** `[es. idx_<tabella>_<colonne>, uq_<tabella>_<colonne>, chk_<tabella>_<regola>]`
- **Colonne automatiche di creazione e modifica (OBBLIGATORIE su ogni tabella):**
  - `created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP` — impostata automaticamente dal DB alla `INSERT` (immutabile).
  - `updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP` — aggiornata **automaticamente a livello DB** ad ogni `UPDATE` tramite meccanismo nativo:
    - **PostgreSQL:** funzione riutilizzabile `set_updated_at()` + trigger `BEFORE UPDATE ON <tabella> FOR EACH ROW EXECUTE FUNCTION set_updated_at()`.
    - **MySQL / MariaDB:** `DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)`.
    - **SQLite:** trigger `AFTER UPDATE ON <tabella>` che aggiorna `updated_at = CURRENT_TIMESTAMP`.
- **Valute / Importi:** `[es. BIGINT amount_cents + CHAR(3) currency ISO 4217 | NUMERIC(12,2)]`

### 2.2 Strategia Multi-Tenancy
- **Modello:** `[Single-tenant | Shared DB + tenant_id (+ PostgreSQL RLS) | Schema-per-tenant | DB-per-tenant]`
- **Garanzie di isolamento dati:** `[es. ogni tabella tenant-scoped ha colonna tenant_id NOT NULL indicizzata e filtro obbligatorio a livello query/RLS]`

### 2.3 Cancellazione (Soft Delete vs Hard Delete), Audit e Concorrenza
- **Strategia eliminazione:** `[es. Soft delete con deleted_at su entità business critiche; hard delete su token/sessioni scadute]`
- **Campi di audit:** `[es. created_at, updated_at, created_by, updated_by + tabella audit_logs per azioni critiche]`
- **Concorrenza / Locking:** `[es. colonna version INTEGER per optimistic locking su entità contese; SELECT FOR UPDATE su prenotazioni/stock]`

---

## 3. Diagramma Entità-Relazioni (ER)

> Rappresentare tutte le entità principali e le loro relazioni.

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS {
        bigint id PK
        string email UK
        timestamptz created_at
        timestamptz updated_at
    }
    ORDERS {
        bigint id PK
        bigint user_id FK
        string status
        bigint total_cents
        timestamptz created_at
        timestamptz updated_at
    }
```

---

## 4. Entità e Schema Dettagliato

> Replicare la sottosezione per ogni entità reale dell'applicazione e
> rimuovere questo segnaposto. Ogni tabella DEVE includere `id` intero (PK) e
> le colonne automatiche `created_at` e `updated_at`.

### 4.1 `<nome_tabella_o_collezione>`
- **Descrizione:** [...]
- **Ambito / Modulo (`functional-spec.md`):** [...]
- **Multi-tenant:** `[Sì (tenant_id BIGINT FK) | No (globale)]`
- **Strategia cancellazione:** `[Soft delete | Hard delete]`

| Campo | Tipo | Null | Default | Vincoli | PII / Sensibilità | Note |
|---|---|---|---|---|---|---|
| `id` | `BIGINT` | no | `IDENTITY / AUTO_INCREMENT` | `PK` | No | Chiave primaria intera |
| `[...]` | `[...]` | `[sì/no]` | `[...]` | `[FK/UK/CHECK]` | `[No / PII / Sensibile]` | `[...]` |
| `created_at` | `TIMESTAMPTZ` | no | `CURRENT_TIMESTAMP` | — | No | Creazione automatica UTC (DB) |
| `updated_at` | `TIMESTAMPTZ` | no | `CURRENT_TIMESTAMP` | — | No | Modifica automatica UTC (trigger/ON UPDATE DB) |

- **Indici:** `[es. idx_... (colonna_a, colonna_b) — per query X]`
- **Chiavi esterne e ON DELETE:** `[es. user_id -> users(id) ON DELETE RESTRICT]`
- **Vincoli di integrità / CHECK / Unique parziali:** `[es. UNIQUE(email) WHERE deleted_at IS NULL]`

---

## 5. Relazioni e Integrità Referenziale

| Entità A | Cardinalità | Entità B | Tabella Join (se N:M) | Comportamento `ON DELETE` | Note |
|---|---|---|---|---|---|
| `[...]` | `[1:1 / 1:N / N:M]` | `[...]` | `[— / tabella_ponte]` | `[RESTRICT / CASCADE / SET NULL]` | `[...]` |

---

## 6. Enumerazioni e Dati di Riferimento

### 6.1 Enumerazioni di dominio
*(Devono coincidere esattamente con gli stati in `functional-spec.md` e `api-spec.md`.)*

| Nome Enum | Implementazione DB (Native ENUM / VARCHAR + CHECK / Lookup) | Valori ammessi | Note |
|---|---|---|---|
| `[es. order_status]` | `[VARCHAR(32) + CHECK]` | `[DRAFT, PAID, CANCELLED, REFUNDED]` | `[...]` |

### 6.2 Tabelle di lookup / configurazione
- [...]

---

## 7. File, Media e Object Storage

> Se l'applicazione non gestisce file, scrivere `Non applicabile — solo dati strutturati`.

- **Storage backend:** `[es. S3 compatibile / Cloudflare R2 / MinIO in locale]`
- **Convenzione chiavi/percorsi (key pattern):** `[es. tenants/{tenant_id}/{entity}/{uuid}.{ext}]`
- **Metadati salvati nel DB:** `[es. tabella files: id, storage_key, mime_type, size_bytes, checksum_sha256, uploaded_by]`
- **Accesso e sicurezza:** `[es. bucket privato, download/upload tramite presigned URL con scadenza 15 min — vedi security.md]`
- **Pulizia file orfani (garbage collection):** `[es. job schedulato elimina file non collegati dopo 24h]`

---

## 8. Indicizzazione, Pattern di Query e Performance

### 8.1 Query critiche e indici dedicati
| Query / Caso d'uso frequente | Tabella | Indice previsto | Frequenza stimata |
|---|---|---|---|
| `[es. Lista ordini utente ordinati per data]` | `orders` | `idx_orders_user_created (user_id, created_at DESC)` | `[Alta]` |

- **Stima volumi (anno 1 e anno 3):** [...]
- **Partizionamento / Archiviazione (se applicabile):** [...]
- **Connection pooling:** `[es. PgBouncer / pool interno driver: min 2, max 20]`

---

## 9. Privacy, Retention e Anonimizzazione Dati (GDPR / Compliance)

> Allineato con `security.md`.

| Tabella | Campi PII / Sensibili | Periodo di retention | Strategia cancellazione / Diritto all'oblio |
|---|---|---|---|
| `[es. users]` | `[email, full_name, phone]` | `[Fino a richiesta + 30gg grace period]` | `[Anonimizzazione PII mantenendo integrità FK fiscali]` |

---

## 10. Migrazioni e Versionamento dello Schema

> **Principio cardine:** lo schema del database evolve **esclusivamente**
> tramite migrazioni versionate, immutabili, **idempotenti** e **modificabili/
> scrivibili a mano**, ciascuna dotata di script **`up`** e **`down`**
> progettati per garantire la **retrocompatibilità**.

- **Strumento di migrazione scelto:** `[es. golang-migrate | dbmate | node-pg-migrate | Knex | Alembic (upgrade/downgrade) | Flyway | Liquibase]`
  - *Nota guida per l'AI:* scegli uno strumento che supporti nativamente **migrazioni SQL (o script) scrivibili/modificabili a mano** con **coppia esplicita `up` e `down`** e tabella di tracking `schema_migrations` con lock anti-esecuzione concorrente. Evita strumenti che nascondono l'SQL o non supportano `down` senza una chiara alternativa manuale equivalente.
- **Directory migrazioni:** `[es. /db/migrations]`
- **Convenzione nomi file (coppia obbligatoria `up` + `down`):**
  - `[es. 000001_init_schema.up.sql e 000001_init_schema.down.sql | YYYYMMDDHHMMSS_descrizione.up.sql e .down.sql]`
- **Regole obbligatorie di migrazione:**
  1. **Nuova migrazione per ogni modifica (Append-Only):** è **vietato** modificare una migrazione già applicata o committata in un ramo condiviso/rilasciato. Ogni cambiamento allo schema (anche una singola colonna o indice) genera una **nuova** migrazione con `up` e `down`.
  2. **Idempotenza garantita:** ogni script `up` e `down` deve poter essere rieseguito senza errori su uno stato parziale o già migrato:
     - Usare costrutti idempotenti (`CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, `CREATE INDEX IF NOT EXISTS`, `DROP ... IF EXISTS`, `CREATE OR REPLACE FUNCTION`, oppure blocchi condizionali `DO $$ BEGIN ... END $$;` per vincoli/trigger dove il DBMS non supporta `IF NOT EXISTS`).
     - Eseguire ogni migrazione in transazione (dove il DBMS supporta DDL transazionale) con lock sulla tabella `schema_migrations`.
  3. **Script `up` e `down` sempre presenti e verificati:** ogni migrazione include sia `up` (applicazione modifica) sia `down` (ripristino sicuro allo stato precedente). In sviluppo e CI viene testato automaticamente il ciclo **`migrate up` → `migrate down` → `migrate up`** su database pulito per verificare idempotenza e reversibilità.
  4. **Retrocompatibilità obbligatoria (Expand-and-Contract):**
     - **Consentito in una singola migrazione (retrocompatibile):** aggiunta nuove tabelle, aggiunta colonne nullable o con `DEFAULT`, aggiunta indici (`CONCURRENTLY` su tabelle grandi), allargamento tipi compatibili.
     - **Modifiche potenzialmente breaking (rinomina/rimozione colonne, cambio tipo, aggiunta `NOT NULL` su dati esistenti):** vanno obbligatoriamente spezzate in **migrazioni separate** (Fase 1 *Expand*: aggiungi nuova colonna + backfill + doppia lettura/scrittura; Fase 2 *Switch*: rilascia il codice sulla nuova colonna; Fase 3 *Contract*: rimuovi la vecchia colonna in una migrazione successiva dopo il periodo di stabilizzazione). In questo modo sia la vecchia release applicativa sia lo script `down` continuano a funzionare senza downtime né perdita di dati.
  5. **Migrazione di bootstrap (`000001`):** include la creazione della funzione/trigger riutilizzabile per l'aggiornamento automatico di `updated_at` (es. `set_updated_at()`).
- **Esecuzione negli ambienti:** `[es. automatica in CI/CD prima dello switch traffico in staging/prod; comandi db:migrate:up / db:migrate:down in locale — vedi coding-standards.md e infrastructure.md]`

---

## 11. Seed e Dati Iniziali (Bootstrap)

- **Dati obbligatori di bootstrap (tutti gli ambienti):** `[es. ruoli base, categorie/lookup di sistema, configurazioni default]`
- **Dati demo/sviluppo (solo local/dev/staging):** `[es. utente admin demo, dati fittizi per test]`
- **Strategia di idempotenza:** `[es. upsert su chiave naturale/slug: rieseguire il seed non crea duplicati né errori]`
- **Comando standard:** `[rinvio alla tabella comandi in coding-standards.md]`

---

## 12. Backup, Ripristino e Alta Disponibilità

> Dettagli operativi e infrastrutturali completi in `infrastructure.md`.

- **Frequenza backup e Point-in-Time Recovery (PITR):** [...]
- **Obiettivi RPO / RTO:** `[es. RPO <= 1h, RTO <= 4h]`
- **Replica / High Availability:** `[es. Single primary in MVP | Primary + Read Replica]`

---

## 13. Questioni Aperte

- [ ] [...]
