# SprintDeck — Planning Poker Online

Web App SPA multilingua (`IT`, `EN`, `ES`, `FR`) per sessioni live di **Planning Poker** (modalità **Semplificata** o **Completa multi-turno**), senza registrazione per i partecipanti, con statistiche automatiche, consigli discreti, guida metodologica integrata, export CSV/JSON, pagina Contatti e Dashboard Amministrativa.

## Stack Tecnologico

- **Backend:** PHP 8.3+ · Slim Framework 4 · PDO (`ext-pdo_mysql`) · PHPMailer · Monolog · PHPStan liv. 8 · PHPUnit 11
- **Database:** MariaDB 10.11+ (PK intere `BIGINT UNSIGNED`, `created_at`/`updated_at` automatici UTC, migrazioni SQL manuali `up`/`down`)
- **Frontend:** React 19 · TypeScript strict · Vite 6 · Tailwind CSS v4 · TanStack Query · React Hook Form + Zod · i18next
- **Deploy:** Pacchetto auto-installante `dist/` non invasivo per VPS Linux condiviso (Nginx + PHP-FPM + MariaDB)

## Avvio Locale (Quick Start)

### Prerequisiti
- PHP 8.3+ (`pdo_mysql`, `mbstring`, `openssl`, `json`) & Composer 2.x
- Node.js 22 LTS & npm 10+
- MariaDB 10.11+

### Setup
1. Copia il template di configurazione (se `backend/config/config.json` non esiste ancora):
   ```bash
   cp backend/config/config.template.json backend/config/config.json
   ```
2. Installa le dipendenze:
   ```bash
   composer --working-dir=backend install
   npm --prefix frontend ci
   ```
3. Avvia il backend API locale (`http://127.0.0.1:8080`) e il frontend Vite (`http://localhost:5173`):
   ```bash
   php -S 127.0.0.1:8080 -t backend/public
   npm --prefix frontend run dev
   ```

## Comandi Principali

| Azione | Comando |
|---|---|
| Validazione Harness | `python harness/scripts/validate_harness.py --mode all --require-approved` |
| Backend Lint / Typecheck / Unit | `composer --working-dir=backend run lint` · `typecheck` · `test:unit` |
| Frontend Lint / Format / Typecheck / Unit / Build | `npm --prefix frontend run lint` · `format:check` · `typecheck` · `test:unit` · `build` |

## Documentazione Architetturale
Tutte le specifiche SSOT vivono in [`architecture/`](./architecture/).

## Licenza
MIT License.
