# CR-001 — Deploy in Sottopercorso `/app/sprintdeck` su `luigifiorelli.it`

- **Stato:** `COMPLETATA`
- **Data:** `2026-12-07`
- **Track:** `COMPLEX`
- **Versione target:** `1.1.0`

## 1. Contesto e Analisi di `LuigiFiorelli`
Dalla lettura di `C:\Users\luigi\Documents\Lavoro\Progetti\LuigiFiorelli\infra\nginx\production.conf` e `install.sh`:
- Il dominio `https://luigifiorelli.it` ospita già la SPA del portfolio sulla root (`/`) e le relative API su `/api/`.
- Esiste già un blocco `location ^~ /app/` puntato su `/var/www/luigifiorelli.it` per le app secondarie.
- La CSP globale di `luigifiorelli.it` imposta `script-src 'self'` (senza `'unsafe-inline'`).
- SprintDeck sarà installato in **`/var/www/luigifiorelli.it/app/sprintdeck`** ed esposto all'URL pubblico **`https://luigifiorelli.it/app/sprintdeck/`** (con API su `/app/sprintdeck/api/v1/*`, senza alcuna collisione con `/api/*` di `luigifiorelli.it`).

## 2. Obiettivi
1. Supportare nativamente il prefisso configurabile (`basePath = /app/sprintdeck` in produzione, `/` in sviluppo locale):
   - **Frontend:** `vite.config.ts` (`base` da `VITE_BASE_PATH`, default `/app/sprintdeck/` in produzione e `/` in dev), `BrowserRouter basename`, `apiClient.ts` basato su `import.meta.env.BASE_URL`, `PokerCard.tsx` con path relativi a `import.meta.env.BASE_URL` per le carte `.webp`, rimozione dello `<script>` inline in `index.html` per piena conformità alla CSP `script-src 'self'` di `luigifiorelli.it`.
   - **Backend:** nuovo parametro opzionale `app.base_path` (default `""`, in prod `"/app/sprintdeck"`) in `backend/config/config.template.json` e `AppConfig.php`; configurazione automatica `$app->setBasePath($config->basePath)` in Slim 4 e `Path=<basePath>/api/v1/admin` sul cookie `sprintdeck_admin_sid`.
   - **Build & Installer:** `build.sh` / `build.ps1` passano `VITE_BASE_PATH=/app/sprintdeck/` in produzione (configurabile); `scripts/install.sh` imposta come target default `/var/www/luigifiorelli.it/app/sprintdeck` (o la directory in cui si trova lo script) e imposta `app.base_path: "/app/sprintdeck"` alla prima installazione, restando al 100% non invasivo su Nginx.
   - **Template Nginx:** aggiornare `infra/system-setup/nginx-sprintdeck.conf.example` con il blocco esatto `location ^~ /app/sprintdeck/` da inserire nel virtual host di `luigifiorelli.it` **prima** di `location ^~ /app/`.

## 3. Fuori Perimetro (Out of Scope)
- Modifiche automatiche ai file di sistema Nginx (`/etc/nginx/*`) o ai file del repository `LuigiFiorelli`.
- Modifiche allo schema database MariaDB.

## 4. Impact Analysis (`architecture/`)
- `architecture/infrastructure.md` (Sezioni 4.2, 6, 8.1): aggiunta `app.base_path` e `VITE_BASE_PATH`, aggiornamento topologia sottopercorso `/app/sprintdeck`.
- `architecture/architecture-frontend.md`: `base` Vite, `BrowserRouter basename`, rimozione inline script per CSP `script-src 'self'`.
- `architecture/api-spec.md`: nota sul prefisso opzionale `/app/sprintdeck/api/v1` in produzione.

## 5. Criteri di Accettazione (Given/When/Then)
- **Dato** la build di produzione `.\build.ps1` **Quando** viene generato `dist/sprintdeck-production-v1.1.0.tar.gz` **Allora** tutti gli asset JS/CSS/font/`.webp` puntano a `/app/sprintdeck/assets/...`, le API chiamano `/app/sprintdeck/api/v1/...`, e non esiste alcun `<script>` inline in `index.html`.
- **Dato** una richiesta a `/app/sprintdeck/api/v1/health/live` con `app.base_path = "/app/sprintdeck"` **Quando** Slim 4 gestisce la richiesta **Allora** risponde `200 OK` e il cookie Admin usa `Path=/app/sprintdeck/api/v1/admin`.
- **Dato** lo sviluppo locale (`npm run dev` su `http://127.0.0.1:5173/`) **Quando** `VITE_BASE_PATH` non è impostato **Allora** tutto continua a funzionare su `/` senza regressioni.

## 6. Task Ordinati
- [x] Aggiornare `architecture/infrastructure.md`, `architecture/architecture-frontend.md` e `architecture/api-spec.md`
- [x] Aggiornare Backend (`config.template.json`, `AppConfig.php`, `AppFactory.php`, `AdminAuthController.php`) + unit test `basePath`
- [x] Aggiornare Frontend (`vite.config.ts`, `index.html`, `main.tsx`, `App.tsx`, `apiClient.ts`, `PokerCard.tsx`) + test Vitest
- [x] Aggiornare `build.sh`, `build.ps1`, `scripts/install.sh` e `infra/system-setup/nginx-sprintdeck.conf.example` (blocco integrabile in `luigifiorelli.it`)
- [x] Eseguire lint, typecheck, test BE+FE, `validate_harness.py`, rigenerare la build di produzione `v1.1.0` in `dist/` e aggiornare `changelog.json`, `HISTORY.md` e `progress.md`
