# INFRASTRUCTURE — Infrastruttura, Ambienti, DevOps e Osservabilità

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `database-schema.md`, `architecture-backend.md`, `architecture-frontend.md`, `security.md`

---

## 1. Topologia Infrastrutturale

### 1.1 Diagramma architetturale dell'infrastruttura

```mermaid
flowchart LR
    User["Browser Desktop / Mobile"] --> TLS["Nginx Reverse Proxy (TLS / Let's Encrypt)"]
    TLS -->|"/* (SPA + .webp)"| Static["Frontend Static Files (/var/www/sprintdeck/frontend)"]
    TLS -->|"/api/v1/*"| FPM["PHP-FPM 8.3+ (/var/www/sprintdeck/backend/public/index.php)"]
    FPM --> Config["backend/config/config.json (fuori webroot, 0640)"]
    FPM --> DB[("MariaDB 10.11+ (localhost)")]
    FPM --> SMTP["Server Email / SMTP VPS"]
    FPM -->|"HTTP POST localhost:8000 (Push-to-Invalidate)"| Centrifugo["Centrifugo Hub Condiviso Multi-App (127.0.0.1:8000)"]
    TLS -->|"/realtime/* (WebSocket / SSE)"| Centrifugo
    FPM --> Logs["backend/logs/app.log (JSON)"]
```

- **Provider / Piattaforma scelta:** Server VPS Linux condiviso già di proprietà dell'utente, con stack nativo **Nginx + PHP-FPM + MariaDB** (senza Docker, convivente con altri applicativi tra cui `LuigiFiorelli`).
- **Regione geografica primaria:** UE (VPS dell'utente).
- **Motivazione (riferimento ADR):** Vedi `ADR-007` e `ADR-008` in `implementation-plan.md`.

---

## 2. Ambienti e Parità

| Ambiente | Scopo | Infrastruttura | Dati | URL / Accesso |
|---|---|---|---|---|
| `local` | Sviluppo su macchina dev (Windows/Linux/macOS) | PHP 8.3 built-in server + Vite dev server + MariaDB locale | Seed demo (`php backend/bin/seed.php`) | FE `http://localhost:5173`, BE `http://localhost:8080` |
| `test` / `ci` | Test automatici e build di test | GitHub Actions con service container `mariadb:10.11` | Database effimero per run | Solo CI / ambiente test VPS |
| `production` | Utenti reali sul VPS | Nginx + PHP-FPM + MariaDB nativi | Dati reali + backup giornalieri cifrati | Dominio pubblico HTTPS su VPS |

---

## 3. Ambiente di Sviluppo Locale (One-Command Setup)

- **Prerequisiti macchina locale:** `PHP 8.3+` (estensioni `pdo_mysql`, `mbstring`, `json`, `openssl`), `Composer 2.x`, `Node.js 22 LTS` + `npm 10+`, `MariaDB 10.11+` (o MySQL 8 compatibile).
- **Servizi locali:** Nessun Docker obbligatorio sul VPS; in locale lo sviluppatore usa la propria istanza MariaDB (oppure un container `mariadb:10.11` opzionale).
- **Procedura di avvio da zero:**
  1. Copiare `backend/config/config.template.json` → `backend/config/config.json` (se assente) e impostare credenziali DB locali.
  2. Installare dipendenze: `composer --working-dir=backend install` e `npm --prefix frontend ci`.
  3. Eseguire migrazioni e seed: `php backend/bin/migrate.php up` e `php backend/bin/seed.php`.
  4. Avviare BE (`php -S 127.0.0.1:8080 -t backend/public`) e FE (`npm --prefix frontend run dev`).

---

## 4. Gestione Configurazioni e Catalogo Variabili d'Ambiente (SSOT)

### 4.1 Strategia di Gestione Configurazioni (da `request.md` Sezione 9.2)
- **Modalità scelta:** **Cartella `config/` nel progetto BE con file template JSON (non distruttivo all'installazione)** (`ADR-007`).
- **Percorso e formato file configurazione:**
  - Template versionato in Git: `backend/config/config.template.json`
  - Configurazione reale (esclusa da Git via `.gitignore`, fuori dalla webroot Nginx, permessi `0640`): `backend/config/config.json`
- **Regola di inizializzazione / installazione:** Lo script `dist/install.sh` verifica se `<target>/backend/config/config.json` esiste già:
  - **Se NON esiste:** copia `config.template.json` in `config.json`, genera automaticamente una password Admin casuale da 24 caratteri, salva solo il relativo hash Argon2id dentro `config.json` e stampa la password una sola volta su terminale per l'operatore.
  - **Se ESISTE già:** lo lascia **completamente inalterato** (nessuna sovrascrittura).
- **Validazione allo startup:** `AppConfig::fromFile()` esegue validazione fail-fast ad ogni bootstrap.

### 4.2 Catalogo Completo Parametri di Configurazione (`config.template.json` & Build FE)

| Parametro / Chiave JSON | Componente (`BE` / `FE` / `INFRA`) | Obbligatoria | Segreto? | Default / Esempio locale | Descrizione |
|---|---|---|---|---|---|
| `app.env` | `BE` | Sì | No | `development` | Ambiente (`development`, `test`, `production`) |
| `app.base_path` | `BE` | No | No | `""` (`"/app/sprintdeck"` in prod) | Prefisso sottopercorso HTTP per coabitazione su `luigifiorelli.it` |
| `app.base_url` | `BE` | Sì | No | `http://localhost:5173` | URL pubblico dell'app (es. `https://luigifiorelli.it/app/sprintdeck`) |
| `app.timezone` | `BE` | Sì | No | `Europe/Rome` | Timezone display di riferimento (DB sempre UTC) |
| `database.host` | `BE` | Sì | No | `127.0.0.1` | Host MariaDB |
| `database.port` | `BE` | Sì | No | `3306` | Porta MariaDB |
| `database.name` | `BE` | Sì | No | `sprintdeck_dev` | Nome schema MariaDB |
| `database.user` | `BE` | Sì | Sì | `sprintdeck` | Utente MariaDB |
| `database.password` | `BE` | Sì | Sì | `change-me-local` | Password MariaDB |
| `poker.polling_interval_seconds` | `BE` | Sì | No | `3` | Intervallo polling FE in secondi (`1..30`) |
| `poker.offline_timeout_seconds` | `BE` | Sì | No | `15` | Soglia offline partecipante in secondi (`5..120`) |
| `poker.session_expiration_days` | `BE` | Sì | No | `60` | Scadenza sessioni dall'ultimo accesso in giorni (`1..365`) |
| `admin.username` | `BE` | Sì | No | `admin` | Username amministratore unico |
| `admin.password_hash` | `BE` | Sì | Sì | `$argon2id$...` | Hash Argon2id autogenerato alla prima installazione |
| `admin.session_ttl_hours` | `BE` | Sì | No | `8` | Durata sessione cookie admin in ore |
| `security.cors_allowed_origins` | `BE` | Sì | No | `["http://localhost:5173"]` | Allowlist origini CORS |
| `security.cookie_secure` | `BE` | Sì | No | `false` (`true` in prod) | Flag `Secure` sul cookie admin |
| `mail.driver` | `BE` | Sì | No | `smtp` (`smtp` \| `mail` \| `null`) | Driver invio email Contatti (allineato a `LuigiFiorelli`) |
| `mail.smtp_host` | `BE` | Cond. | No | `localhost` | Host server SMTP |
| `mail.smtp_port` | `BE` | Cond. | No | `587` | Porta SMTP (`25`/`465`/`587`) |
| `mail.smtp_encryption` | `BE` | Cond. | No | `tls` (`tls` \| `ssl` \| `none`) | Cifratura SMTP |
| `mail.smtp_username` | `BE` | Cond. | Sì | `""` | Username SMTP (se autenticato) |
| `mail.smtp_password` | `BE` | Cond. | Sì | `""` | Password SMTP (se autenticato) |
| `mail.from_address` | `BE` | Sì | No | `noreply@example.com` | Indirizzo mittente email |
| `mail.from_name` | `BE` | Sì | No | `SprintDeck` | Nome mittente email |
| `mail.contact_recipient` | `BE` | Sì | No | `admin@example.com` | Destinatario messaggi pagina Contatti |
| `realtime.driver` | `BE` | No | No | `none` (`none` \| `centrifugo`) | Driver push real-time (`none` = solo polling, retrocompatibile) |
| `realtime.api_url` | `BE` | Cond. | No | `http://127.0.0.1:8000/api` | Endpoint HTTP API locale di Centrifugo (solo localhost) |
| `realtime.api_key` | `BE` | Cond. | Sì | `""` | API key Centrifugo per pubblicazione eventi server-side |
| `realtime.token_hmac_secret` | `BE` | Cond. | Sì | `""` | Chiave HS256 condivisa con Centrifugo per firmare i JWT client |
| `realtime.public_ws_url` | `BE` | Cond. | No | `/realtime/connection/websocket` | URL pubblico (relativo o `wss://...`) esposto al FE per connettersi a Centrifugo |
| `realtime.channel_namespace` | `BE` | No | No | `sprintdeck` | Namespace Centrifugo dedicato a SprintDeck per isolamento multi-app |
| `realtime.timeout_seconds` | `BE` | No | No | `1.5` | Timeout chiamata HTTP best-effort verso Centrifugo |
| `VITE_API_BASE_URL` | `FE` | No | No | `/api/v1` | Base URL API opzionale lato build Vite (default `<BASE_URL>api/v1`) |
| `VITE_BASE_PATH` | `FE` | No | No | `/` (`"/app/sprintdeck/"` in prod) | Base path Vite per deploy in sottopercorso su `luigifiorelli.it` |

---

## 5. Containerizzazione e Hardening Runtime

Non applicabile — l'applicazione gira nativamente su VPS Linux condiviso con Nginx + PHP-FPM + MariaDB senza Docker (`request.md` Sezione 9 e 10).
Hardening runtime sul VPS:
- Webroot Nginx puntata solo su `<target>/frontend/` e alias PHP-FPM solo su `<target>/backend/public/index.php` (le cartelle `backend/config/`, `backend/src/`, `backend/logs/`, `migrations/` restano completamente inaccessibili via HTTP).
- Permessi file `backend/config/config.json`: `0640`; `backend/logs/`: `0750`.

---

## 6. Hosting, Networking e Infrastructure as Code (IaC)

- **Approccio configurazione infrastruttura:** File di esempio/riferimento **manuali** in `infra/system-setup/` (es. `nginx-sprintdeck.conf.example`, `cron-cleanup.example`) — **mai** applicati automaticamente dall'installer per proteggere gli altri applicativi del VPS.
- **Networking e Perimetro:**
  - **DNS & TLS:** Certificato HTTPS Let's Encrypt gestito da Certbot/Nginx sul VPS.
  - **Reverse Proxy:** Nginx serve gli asset statici della SPA (con cache immutabile su `/assets/*` e fallback `/index.html`), inoltra `/api/v1/*` a `php8.3-fpm.sock`, e impone `client_max_body_size 128k` + security headers.
  - **Isolamento DB:** MariaDB in ascolto esclusivamente su `127.0.0.1` / socket Unix locale (non esposto su internet).

---

## 7. Pipeline CI/CD

- **Piattaforma CI/CD:** `GitHub Actions`
- **File di workflow:** `.github/workflows/ci.yml`

### 7.1 Stage della pipeline CI (su ogni Push / Pull Request)
1. **Validazione Harness:** `python harness/scripts/validate_harness.py --mode all --require-approved`
2. **Backend Quality & Security:** `composer install --no-interaction`, `php-cs-fixer --dry-run`, `phpstan analyse`, `composer audit`.
3. **Database Migrations Verify (`up -> down -> up`):** contro service container `mariadb:10.11`, esecuzione `php backend/bin/migrate.php verify`.
4. **Backend Tests:** `vendor/bin/phpunit` (Unit + Integration + Security 401/403/IDOR/XSS/SQLi).
5. **Frontend Quality & Security:** `npm ci`, `npm run lint`, `npm run format:check`, `npm run typecheck`, `npm audit --audit-level=high`, `npm run test:unit`.
6. **Build & Packaging Verification:** esecuzione `./build.sh --env test` e verifica contenuto `dist/` (solo archivio `.tar.gz` + `install.sh`, nessun file sciolto residuo).

### 7.2 Stage CD / Rilascio
Il rilascio sul VPS è manuale e controllato dall'operatore trasferendo il contenuto di `dist/` (`sprintdeck-<env>-v<version>.tar.gz` + `install.sh`) e lanciando `./install.sh` (vedi Sezione 8.1).

---

## 8. Strategia di Deploy, Migrazioni e Rollback

### 8.1 Sistema di Deploy e Packaging (da `request.md` Sezione 9.1 — `ADR-008`)
- **Modalità scelta:** **Pacchetto `dist/` auto-installante** (Script di build in root + Archivio compresso + Installer non invasivo).
- **Script di build in root:**
  - Linux/macOS/CI: `./build.sh` (default `production`) | `./build.sh --env test` (build `test`)
  - Windows PowerShell: `.\build.ps1` (default `production`) | `.\build.ps1 -Env test` (build `test`)
  - **Flusso obbligatorio dello script di build:**
    1. Legge `VERSION` e determina ambiente (`production` default, oppure `test`).
    2. Pulisce completamente la cartella `dist/` nella root del progetto.
    3. Compila il Frontend (`npm --prefix frontend ci && npm --prefix frontend run build`) e prepara il Backend (`composer --working-dir=backend install --no-dev --optimize-autoloader`, escludendo `config/config.json`, `tests/`, `logs/`).
    4. Copia artefatti BE, FE, `migrations/`, `VERSION`, `changelog.json` in una staging dir dentro `dist/`.
    5. Crea l'archivio compresso `dist/sprintdeck-<env>-v<version>.tar.gz` e **cancella tutti i file sciolti** da `dist/`.
    6. Copia lo script di installazione completo `scripts/install.sh` in `dist/install.sh`.
- **Script di installazione in `dist/`:**
  - Comando sul VPS: `./install.sh [--target /var/www/sprintdeck] [--skip-centrifugo] [--skip-reload]`
  - Azioni:
    1. Verifica prerequisiti (`php`, `tar`, estensione `pdo_mysql`).
    2. **Installazione condizionale Centrifugo (se non già presente e senza `--skip-centrifugo`):** verifica se `centrifugo` è già presente sul sistema (binario / `centrifugo.service` / `/etc/centrifugo/config.json`). Se **già presente**, lo lascia completamente inalterato (proteggendo eventuali altri applicativi del VPS); se **assente**, scarica il binario ufficiale pinnato con verifica SHA256, crea utente dedicato `centrifugo`, genera `/etc/centrifugo/config.json` con chiavi CSPRNG + namespace `sprintdeck` e avvia `centrifugo.service` su `127.0.0.1:8000`.
    3. Scompatta l'archivio `sprintdeck-*.tar.gz` nella directory target (creando un backup automatico della release precedente per rollback rapido).
    4. **Configurazione non distruttiva:** verifica se `<target>/backend/config/config.json` esiste già: se **non esiste**, lo crea da `config.template.json` generando una password admin casuale (hash Argon2id salvato in `config.json`, password stampata 1 sola volta) e precompila `realtime.*` leggendo le chiavi da `/etc/centrifugo/config.json` (se leggibile); se **esiste già**, lo lascia **inalterato**.
    5. Esegue `php <target>/backend/bin/migrate.php up` (solo se il DB è già raggiungibile/configurato, altrimenti informa l'operatore di completare le credenziali DB in `config.json` e rilanciare `migrate.php up`).
    6. Esegue eventuale `reload` leggero di `nginx` / `php-fpm` solo se richiesto/consentito (`systemctl reload`), senza toccare alcun file di configurazione Nginx esistente.
  - **Confine rigoroso sui file Nginx/PHP/Cron:** `install.sh` **non modifica mai** `/etc/nginx/*`, `/etc/php/*` o `/etc/cron*` (e non sovrascrive mai `/etc/centrifugo/config.json` se già esistente). I template manuali Nginx (`nginx-sprintdeck.conf.example`, `nginx-centrifugo.conf.example`), Centrifugo (`centrifugo-config.json.example`, `centrifugo.service.example`) e cron sono forniti in `infra/system-setup/`.

### 8.2 Rilascio, Migrazioni DB e Rollback
- **Strategia di rilascio:** Estrazione atomica del pacchetto `dist/` sul VPS con conservazione del backup della release precedente in `<target>/.releases-backup/`.
- **Migrazioni DB in sicurezza:** Migrazioni SQL idempotenti e retrocompatibili (`up`/`down` in `migrations/`); backup `mysqldump` raccomandato prima di ogni upgrade maggiore.
- **Procedura di Rollback:** Ripristino directory release precedente da backup + eventuale `php backend/bin/migrate.php down` se necessario; tempo target `< 5 minuti`.

---

## 9. Scalabilità, Resilienza, Backup e Disaster Recovery

- **Strategia di scaling:** Applicazione backend stateless (stato in MariaDB), dimensionata per 1–100 utenti su singolo VPS.
- **Backup automatici:** Script cron `mysqldump` giornaliero cifrato (template in `infra/system-setup/backup-db.sh.example`), retention 14–30 giorni.
- **Obiettivi RPO / RTO:** `RPO <= 24h`, `RTO <= 2h`.

---

## 10. Osservabilità (Logging, Metriche, Tracing e Alerting)

- **Log applicativi:** `backend/logs/app.log` in JSON strutturato (rotazione giornaliera Monolog `RotatingFileHandler`, retention 30 giorni) + access/error log Nginx.
- **Metriche di prodotto e utilizzo:** Consultabili direttamente nella Dashboard Admin (`/admin`) alimentata da `sessions`, `participants`, `votes`, `contact_messages` e `audit_logs`.
- **Uptime Monitoring:** Check esterno opzionale (es. UptimeRobot gratuito) su `GET /api/v1/health/ready` ogni 5 minuti.

| Condizione di Alert | Soglia | Severità | Canale notifica |
|---|---|---|---|
| Endpoint `/api/v1/health/ready` down | `> 2 check consecutivi falliti` | Critica | Email amministratore |
| Fallimento invio email Contatti | `email_sent = 0` | Media | Evidenziato in Dashboard Admin + log JSON |
| Spazio disco VPS | `> 85%` | Alta | Monitoring standard VPS |

---

## 11. Stima Costi e FinOps

- **Budget target (da `request.md`):** `< 30–50 €/mese` (VPS già disponibile, zero costi aggiuntivi per servizi terzi).

| Componente | Servizio / Piano | Costo stimato/mese | Note |
|---|---|---|---|
| Compute + DB + Email | VPS Linux esistente (Nginx + PHP-FPM + MariaDB) | `0 €` aggiuntivi | Infrastruttura già attiva |
| CI/CD | GitHub Actions (free tier) | `0 €` | Inclusa nel repository |
| **Totale stimato** | — | **`0 €` aggiuntivi** | Allineato al budget: **Sì** |

---

## 12. Questioni Aperte

Nessuna questione aperta bloccante.
