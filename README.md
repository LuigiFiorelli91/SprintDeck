# SprintDeck — Planning Poker Online

Web App SPA multilingua (`IT`, `EN`, `ES`, `FR`) per sessioni live di **Planning Poker** (modalità **Semplificata** o **Completa multi-turno**), senza registrazione per i partecipanti, con carte illustrate `.webp` + valore CSS, statistiche automatiche, consigli discreti, guida metodologica integrata, export CSV/JSON, pagina Contatti e Dashboard Amministrativa.

## Stack Tecnologico

- **Backend:** PHP 8.3+ · Slim Framework 4 · PDO (`ext-pdo_mysql`) · PHPMailer 7 · Monolog · PHPStan liv. 8 · PHPUnit 11
- **Database:** MariaDB 10.11+ (PK intere `BIGINT UNSIGNED`, `created_at`/`updated_at` automatici UTC, migrazioni SQL manuali `up`/`down`)
- **Frontend:** React 19 · TypeScript strict · Vite 6 · Tailwind CSS v4 · TanStack Query · Centrifuge (WebSocket/SSE push + polling fallback) · React Hook Form + Zod · i18next · Recharts (lazy-loaded)
- **Real-Time Push (opzionale, self-hosted):** Centrifugo v6 (singolo binario Go su `127.0.0.1:8000`, multi-app isolato per namespace) con pattern *Push-to-Invalidate* e fallback automatico al polling HTTP
- **Deploy:** Pacchetto auto-installante `dist/` non invasivo per VPS Linux condiviso (Nginx + PHP-FPM + MariaDB + Centrifugo condizionale)

---

## Avvio Locale (Quick Start)

### Prerequisiti
- PHP 8.3+ (`pdo_mysql`, `mbstring`, `openssl`, `json`) & Composer 2.x
- Node.js 22 LTS & npm 10+
- MariaDB 10.11+

### Setup
1. Copia il template di configurazione (non versionato in Git):
   ```bash
   cp backend/config/config.template.json backend/config/config.json
   ```
   Modifica `database.*`, `mail.*` e genera l'hash Argon2id della password admin:
   ```bash
   php backend/bin/hash-password.php
   ```
2. Installa le dipendenze:
   ```bash
   composer --working-dir=backend install
   npm --prefix frontend ci
   ```
3. Esegui migrazioni e seed demo (idempotente):
   ```bash
   php backend/bin/migrate.php up
   php backend/bin/seed.php
   ```
4. Avvia backend (`http://127.0.0.1:8080`) e frontend (`http://localhost:5173`):
   ```bash
   php -S 127.0.0.1:8080 -t backend/public
   npm --prefix frontend run dev
   ```

---

## Build & Deploy sul VPS (`dist/` Auto-Installante)

### 1. Genera il pacchetto di deploy
- **Linux / macOS / CI:**
  - Produzione (default): `./build.sh`
  - Test: `./build.sh --env test`
- **Windows PowerShell:**
  - Produzione (default): `.\build.ps1`
  - Test: `.\build.ps1 -Env test`

Lo script pulisce `dist/`, compila FE e BE, crea `dist/sprintdeck-<env>-v<version>.tar.gz` rimuovendo tutti i file sciolti e copia `dist/install.sh`.

### 2. Installazione non invasiva sul VPS
Trasferisci `dist/sprintdeck-*.tar.gz` e `dist/install.sh` sul VPS ed esegui:
```bash
chmod +x install.sh
sudo bash install.sh --target /var/www/luigifiorelli.it/app/sprintdeck
```
Opzioni disponibili: `--target <dir>`, `--base-path <path>`, `--skip-centrifugo`, `--centrifugo-version <ver>`, `--skip-reload`.

- **Installazione condizionale di Centrifugo (Real-Time Push):**
  - `install.sh` verifica se **Centrifugo** è già installato sul server (binario `/usr/local/bin/centrifugo`, servizio `centrifugo.service` o `/etc/centrifugo/config.json`).
  - **Se è già presente:** non reinstalla nulla, lascia intatto `/etc/centrifugo/config.json` e non interrompe gli altri applicativi del VPS.
  - **Se non è presente** (e non è stato passato `--skip-centrifugo`): scarica il binario ufficiale con verifica SHA256, crea l'utente di sistema `centrifugo`, genera `/etc/centrifugo/config.json` con segreti casuali CSPRNG e namespace `sprintdeck`, e avvia `centrifugo.service` su `127.0.0.1:8000`.
  - **Se Centrifugo non può essere installato o non è attivo** (es. `--skip-centrifugo`, server offline, mancati permessi root o servizio fermo): l'installazione **non si interrompe**, stampa un **`[WARNING]`** esplicito e lascia SprintDeck in **fallback automatico al polling HTTP** (`realtime.driver = "none"`).
- **Prima installazione SprintDeck:** crea `backend/config/config.json` dal template, genera automaticamente una password Admin casuale (salvando solo l'hash Argon2id) e la stampa una sola volta su terminale; se `/etc/centrifugo/config.json` è leggibile, precompila automaticamente anche la sezione `realtime` (`driver: "centrifugo"`).
- **Aggiornamenti successivi:** lascia **inalterato** `backend/config/config.json`, crea un backup della release precedente in `.releases-backup/`, applica le eventuali migrazioni SQL idempotenti e non modifica mai `/etc/nginx/*`, `/etc/php/*` o `/etc/cron*`.
- **Setup Nginx / Centrifugo / Cron / Backup (manuale una tantum):** vedi i file di riferimento in [`infra/system-setup/`](./infra/system-setup/):
  - `nginx-sprintdeck.conf.example` — routing `/app/sprintdeck/`
  - `nginx-centrifugo.conf.example` — singola `location /realtime/` condivisa per tutti gli applicativi del VPS (da aggiungere **una sola volta**)
  - `centrifugo-config.json.example` e `centrifugo.service.example` — configurazione multi-app e unità `systemd`

---

## Real-Time Push con Centrifugo (Multi-App sul VPS)

SprintDeck supporta aggiornamenti istantanei della stanza tramite **Centrifugo** (`realtime.driver = "centrifugo"` in `backend/config/config.json`) con **fallback automatico al polling HTTP**:

- **Zero dati sensibili o voti su Centrifugo (Push-to-Invalidate):** ad ogni mutazione (voto, reveal, reset, join, cambio turno, ban), PHP pubblica solo un segnale anonimo `state_changed`; il frontend invalida immediatamente `['roomState', sessionToken]` su TanStack Query.
- **Zero polling continuo a connessione attiva:** quando WebSocket/SSE è connesso, il polling ogni 3s viene sospeso (resta solo un heartbeat leggero `POST /api/v1/sessions/{token}/heartbeat` ogni 10s per la presenza online). Se Centrifugo è spento o la connessione cade, il client torna automaticamente al polling a 3s senza errori.
- **Convivenza di più applicativi sullo stesso server:**
  - Tutti gli applicativi condividono lo stesso servizio Centrifugo (`127.0.0.1:8000`) e la stessa `location /realtime/` di Nginx.
  - Ogni applicativo è isolato nel proprio **namespace** (`sprintdeck:room_<sha256>`, `altra_app:...`) e protetto da JWT HS256 vincolati al singolo canale (`allow_subscribe_for_client: false`).
  - Per aggiungere una nuova app al VPS: aggiungi il suo namespace in `/etc/centrifugo/config.json` (vedi `infra/system-setup/centrifugo-config.json.example`) ed esegui `sudo systemctl reload centrifugo` (ricarica a caldo senza disconnettere le altre app).
- **Sviluppo locale:** in `config.template.json` il default è `realtime.driver = "none"` (polling classico), quindi in locale non serve avviare Centrifugo. Se vuoi testare anche il push in locale, avvia `centrifugo --config=infra/system-setup/centrifugo-config.json.example` e imposta `realtime.driver = "centrifugo"` in `backend/config/config.json`.

### 3. Rollback
Ripristina l'archivio precedente da `/var/www/sprintdeck/.releases-backup/` ed esegui eventualmente `php backend/bin/migrate.php down`.

---

## Comandi Principali

| Azione | Comando |
|---|---|
| Validazione Harness | `python harness/scripts/validate_harness.py --mode all --require-approved` |
| Backend Lint / Typecheck / Unit | `composer --working-dir=backend run lint` · `typecheck` · `test:unit` |
| Migrazioni DB | `php backend/bin/migrate.php up \| down \| status \| verify` |
| Pulizia Sessioni Scadute | `php backend/bin/cleanup-sessions.php [--dry-run]` |
| Frontend Lint / Format / Typecheck / Unit / Build | `npm --prefix frontend run lint` · `format:check` · `typecheck` · `test:unit` · `build` |
| Packaging `dist/` | `./build.sh [--env test]` / `.\build.ps1 [-Env test]` |

## Documentazione Architetturale
Tutte le specifiche SSOT vivono in [`architecture/`](./architecture/).

## Licenza
MIT License.
