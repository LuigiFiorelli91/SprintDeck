# SprintDeck — Planning Poker Online

Web App SPA multilingua (`IT`, `EN`, `ES`, `FR`) per sessioni live di **Planning Poker** (modalità **Semplificata** o **Completa multi-turno**), senza registrazione per i partecipanti, con carte illustrate `.webp` + valore CSS, statistiche automatiche, consigli discreti, guida metodologica integrata, export CSV/JSON, pagina Contatti e Dashboard Amministrativa.

## Stack Tecnologico

- **Backend:** PHP 8.3+ · Slim Framework 4 · PDO (`ext-pdo_mysql`) · PHPMailer 7 · Monolog · PHPStan liv. 8 · PHPUnit 11
- **Database:** MariaDB 10.11+ (PK intere `BIGINT UNSIGNED`, `created_at`/`updated_at` automatici UTC, migrazioni SQL manuali `up`/`down`)
- **Frontend:** React 19 · TypeScript strict · Vite 6 · Tailwind CSS v4 · TanStack Query · React Hook Form + Zod · i18next · Recharts (lazy-loaded)
- **Deploy:** Pacchetto auto-installante `dist/` non invasivo per VPS Linux condiviso (Nginx + PHP-FPM + MariaDB)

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
./install.sh --target /var/www/sprintdeck
```
- **Prima installazione:** crea `backend/config/config.json` dal template, genera automaticamente una password Admin casuale (salvando solo l'hash Argon2id) e la stampa una sola volta su terminale.
- **Aggiornamenti successivi:** lascia **inalterato** `backend/config/config.json`, crea un backup della release precedente in `.releases-backup/`, applica le eventuali migrazioni SQL idempotenti e non modifica mai `/etc/nginx/*` né `/etc/systemd/*`.
- **Setup Nginx / Cron / Backup (manuale):** vedi i file di riferimento in [`infra/system-setup/`](./infra/system-setup/).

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
