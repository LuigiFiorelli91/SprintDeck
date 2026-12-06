# INFRASTRUCTURE — Infrastruttura, Ambienti, DevOps e Osservabilità

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `database-schema.md`, `architecture-backend.md`, `architecture-frontend.md`, `security.md`

> **Scopo:** definire in modo concreto e riproducibile tutto ciò che serve
> per costruire una **infrastruttura solida**: topologia di rete e servizi,
> ambiente locale, catalogo completo delle variabili d'ambiente (`.env`),
> containerizzazione, hosting/cloud/IaC, pipeline CI/CD, deploy/rollback,
> backup/DR, osservabilità e controllo costi.
>
> **Istruzioni per l'AI:**
> - Dimensiona l'infrastruttura in modo proporzionato a scala, budget e team
>   indicati in `request.md` (evita complessità ingiustificata).
> - La **Tabella Variabili d'Ambiente (Sezione 4)** è la Single Source of Truth
>   per `.env.example`: ogni env var usata da backend, frontend, DB o
>   integrazioni DEVE comparire qui.
> - Se l'applicazione è puramente locale/CLI/desktop senza server cloud, compila
>   setup locale, CI/CD, packaging e rilascio, marcando `Non applicabile` le
>   sezioni cloud/hosting.

---

## 1. Topologia Infrastrutturale

### 1.1 Diagramma architetturale dell'infrastruttura

```mermaid
flowchart LR
    User["Utenti / Browser / Mobile"] --> DNS["DNS / CDN / WAF (TLS)"]
    DNS --> Proxy["Reverse Proxy / Load Balancer"]
    Proxy --> FE["Frontend App / Static Hosting"]
    Proxy --> BE["Backend API Container"]
    BE --> DB[("Primary Database")]
    BE --> Cache[("Cache / Queue")]
    BE --> Storage[("Object Storage S3/R2")]
    Worker["Async Worker"] --> DB
    Worker --> Cache
    BE --> Obs["Logs / Metrics / Alerts"]
    Worker --> Obs
```

- **Provider / Piattaforma scelta:** `[es. Railway / Fly.io / Render / Vercel + Supabase / Hetzner VPS + Docker / AWS / GCP / Locale]`
- **Regione geografica primaria:** `[es. EU (Frankfurt / Milan) per residenza dati GDPR]`
- **Motivazione (riferimento ADR):** `[es. Vedi ADR-XXX in implementation-plan.md]`

---

## 2. Ambienti e Parità

| Ambiente | Scopo | Infrastruttura | Dati | URL / Accesso |
|---|---|---|---|---|
| `local` | Sviluppo su macchina dev | Docker Compose | Seed demo locale | `http://localhost:...` |
| `test` / `ci` | Test automatici in pipeline | Container effimeri CI | Database effimero per run | Solo CI |
| `staging` | Pre-produzione e QA (se previsto) | `[Replica ridotta di prod]` | `[Dati sintetici/anonimizzati]` | `[Protetto da auth/IP]` |
| `production` | Utenti reali | `[...]` | `[Dati reali + backup PITR]` | `[https://...]` |

---

## 3. Ambiente di Sviluppo Locale (One-Command Setup)

- **Prerequisiti macchina locale:** `[es. Docker + Docker Compose v2, Node.js 22 / Python 3.12, pnpm]`
- **Servizi in `docker-compose.yml`:**

| Servizio | Immagine (versione pinnata) | Porta locale | Volume persistente | Scopo |
|---|---|---|---|---|
| `db` | `[es. postgres:16-alpine]` | `5432` | `pg_data` | Database primario locale |
| `redis` | `[es. redis:7-alpine]` | `6379` | — | Cache/code (se applicabile) |
| `mailpit` | `[es. axllent/mailpit:v1.21]` | `1025 / 8025` | — | Cattura email in locale |
| `minio` | `[es. minio/minio:...]` | `9000 / 9001` | `minio_data` | Emulazione S3 locale (se applicabile) |

- **Procedura di avvio da zero:**
  1. `cp .env.example .env`
  2. `[comando avvio servizi Docker]`
  3. `[comando install + migrate + seed]`
  4. `[comando dev]`

---

## 4. Gestione Configurazioni e Catalogo Variabili d'Ambiente (SSOT)

### 4.1 Strategia di Gestione Configurazioni (da `request.md` Sezione 9.2)
- **Modalità scelta:** `[es. Cartella config/ nel BE con file template non distruttivo | File .env + .env.example (12-Factor) | Gerarchica multi-ambiente | Secret Manager cloud | Ibrida file + DB | Custom]`
- **Percorso e formato file configurazione:** `[es. backend/config/config.json (escluso da Git) + backend/config/config.template.json (versionato) | .env + .env.example]`
- **Regola di inizializzazione / installazione:** `[es. All'installazione verifica se il file di configurazione reale esiste già: se NON esiste copia il file template; se ESISTE già lo lascia completamente inalterato]`
- **Validazione allo startup:** `[Schema fail-fast all'avvio del BE su tutti i parametri obbligatori; nessun segreto reale committato nel repository]`

### 4.2 Catalogo Completo Parametri / Variabili d'Ambiente (`.env.example` / Template SSOT)

> Ogni parametro di configurazione o variabile d'ambiente dell'intero progetto deve essere censito qui.
> L'AI sviluppatrice genererà il file template di configurazione (es. `backend/config/config.template.*` o `.env.example`) e lo schema di validazione fail-fast esattamente da questa tabella.

| Variabile | Componente (`BE` / `FE` / `INFRA`) | Obbligatoria | Segreto? | Default / Esempio locale | Descrizione |
|---|---|---|---|---|---|
| `NODE_ENV` / `APP_ENV` | `BE` | Sì | No | `development` | Ambiente di esecuzione (`development`, `test`, `staging`, `production`) |
| `PORT` | `BE` | Sì | No | `8000` | Porta HTTP del server backend |
| `DATABASE_URL` | `BE` | Sì | Sì | `postgresql://app:app@localhost:5432/app_dev` | Connection string DB primario |
| `CORS_ALLOWED_ORIGINS` | `BE` | Sì | No | `http://localhost:3000` | Lista origini CORS consentite separate da virgola |
| `[JWT_SECRET / SESSION_SECRET]` | `BE` | Sì | Sì | `change-me-in-local-min-32-chars` | Chiave firma sessioni/token |
| `[VITE_API_URL / NEXT_PUBLIC_API_URL]` | `FE` | Sì | No | `http://localhost:8000/api/v1` | URL pubblico API (mai inserire segreti qui) |
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 5. Containerizzazione e Hardening Runtime

> Se non usa container (es. CLI o PaaS buildpack), indicare `Non applicabile — [motivo]` o descrivere il runtime packaging.

- **Strategia `Dockerfile`:**
  - Build **multi-stage** (stage builder separato da stage runtime minimale, es. `alpine` / `distroless` / `slim`).
  - Immagini base con versione pinnata (mai `:latest` in produzione).
  - Esecuzione come **utente non-root** (`USER appuser`).
  - `.dockerignore` configurato (esclude `.git`, `.env`, `node_modules`, test, artifact).
  - `HEALTHCHECK` configurato verso `/health/live`.
- **Risorse e limiti container (produzione):** `[es. Backend: 0.5–1 vCPU, 512MB–1GB RAM; limiti espliciti per evitare OOM host]`

---

## 6. Hosting, Networking e Infrastructure as Code (IaC)

- **Approccio IaC / Configurazione dichiarativa:** `[es. Terraform / OpenTofu / Pulumi / Docker Compose prod + Caddy / PaaS config file (fly.toml, railway.json, vercel.json)]`
- **Directory infrastruttura nel repository:** `[es. /infra]`
- **Gestione stato IaC (se Terraform/Pulumi):** `[es. Remote state cifrato con lock | Non applicabile]`
- **Networking e Perimetro:**
  - **DNS & TLS:** `[Certificati HTTPS automatici gestiti da Let's Encrypt / Cloudflare / PaaS con rinnovo automatico]`
  - **Reverse Proxy / Load Balancer:** `[es. Caddy / Nginx / Traefik / Cloud ALB]`
  - **Isolamento servizi interni:** `[Database, Redis e Worker non esposti su internet pubblico, raggiungibili solo su rete privata/VPC]`
  - **Firewall / WAF / DDoS:** `[...]`

---

## 7. Pipeline CI/CD

- **Piattaforma CI/CD:** `[es. GitHub Actions | GitLab CI | Bitbucket Pipelines]`
- **File di workflow:** `[es. .github/workflows/ci.yml, .github/workflows/deploy.yml]`

### 7.1 Stage della pipeline CI (su ogni Push / Pull Request)
1. **Checkout, Validazione Harness & Cache dipendenze** (`python harness/scripts/validate_harness.py --mode all` + install deterministico da lockfile: `--frozen-lockfile`)
2. **Lint & Format check** (fail su errori)
3. **Typecheck / Compilazione** (fail su errori)
4. **Verifica Migrazioni DB (`up -> down -> up`):** su DB effimero in CI verifica che tutte le migrazioni siano idempotenti, retrocompatibili e reversibili tramite `up` e `down`
5. **Unit & Integration Tests** (con DB di servizio effimero in CI)
6. **Security Checks:** secret scanning + dependency vulnerability audit (SCA) + SAST (coerenti con il Preset di sicurezza in `security.md`)
7. **Build Artefatti / Immagine Docker** (verifica build produzione)

### 7.2 Stage della pipeline CD (su merge in `main` / tag release)
1. Legge la **versione corrente dell'applicazione** (vedi `coding-standards.md`), costruisce e pubblica l'immagine/artefatto immutabile taggato con `v<version>` e `<git-sha>`
2. Deploy su `staging` → esecuzione migrazioni DB → smoke test (`/health/ready` con verifica versione attesa + check E2E critico)
3. Approvazione (automatica o manuale) → Deploy su `production` → migrazioni DB → smoke test post-deploy (verifica versione esposta)

---

## 8. Strategia di Deploy, Migrazioni e Rollback

### 8.1 Sistema di Deploy e Packaging (da `request.md` Sezione 9.1)
- **Modalità scelta:** `[es. Pacchetto dist/ auto-installante (script build in root + archivio + installer non invasivo) | Container Docker + CI/CD | PaaS Git-push | Solo locale]`
- **Script di build in root (se pacchetto `dist/`):**
  - Comando default (produzione): `[es. ./build.sh | .\build.ps1]`
  - Comando ambiente `test`: `[es. ./build.sh --env test | .\build.ps1 -Env test]`
  - Flusso obbligatorio: pulizia `dist/` in root → build completa BE + FE → copia artefatti in `dist/` → creazione archivio compresso ed eliminazione dei file sciolti → copia dello script di installazione completo dentro `dist/`.
- **Script di installazione in `dist/` (se pacchetto `dist/`):**
  - Comando: `[es. ./install.sh | .\install.ps1]`
  - Azioni: scompatta l'archivio, copia i file utili nella directory target, **crea le configurazioni di sistema/app solo se non esistono** (lasciando **inalterate** quelle già presenti), esegue le eventuali migrazioni DB e riavvia/ricarica i servizi applicativi/proxy utili (`[es. servizio app, nginx]`).
  - **Confine rigoroso sui file di sistema:** l'installer **non modifica mai file di sistema condivisi** (es. configurazioni `nginx`, unit `systemd`, firewall) per garantire la convivenza di più applicativi sullo stesso server. Eventuali configurazioni o modifiche ai file di sistema vanno eseguite **a mano** oppure tramite **script dedicati separati** (`[es. infra/system-setup/ | Non applicabile]`) lanciati sempre manualmente e consapevolmente dall'operatore.

### 8.2 Rilascio, Migrazioni DB e Rollback
- **Strategia di rilascio:** `[es. Rolling update | Blue-Green | Atomic deploy PaaS | Pacchetto dist/ su VPS]`
- **Migrazioni DB in sicurezza:** `[Migrazioni idempotenti e retrocompatibili (pattern expand-and-contract) con script up/down espliciti (vedi database-schema.md); backup snapshot automatico pre-migrazione in produzione]`
- **Procedura di Rollback:**
  - Applicazione: `[Ri-deploy istantaneo del tag immagine precedente <prev-git-sha>, garantito compatibile grazie alle migrazioni retrocompatibili]`
  - Database: `[Esecuzione dello script down della migrazione se strettamente necessario e senza perdita dati, oppure forward-fix / ripristino PITR]`
  - **Tempo massimo target di rollback:** `[es. < 5 minuti]`

---

## 9. Scalabilità, Resilienza, Backup e Disaster Recovery

- **Strategia di scaling:** `[es. Scaling verticale iniziale + applicazione stateless pronta a scaling orizzontale (N repliche dietro LB)]`
- **Backup automatici:**
  - Database: `[Frequenza giornaliera + WAL/PITR, retention 14–30 giorni, copia cifrata off-site/altra region]`
  - Object Storage: `[Versioning abilitato + lifecycle policy]`
  - **Test periodico di ripristino:** `[Verifica ripristino backup almeno trimestrale in ambiente isolato]`
- **Obiettivi RPO / RTO:** `[Coerenti con database-schema.md: es. RPO <= 1h, RTO <= 4h]`

---

## 10. Osservabilità (Logging, Metriche, Tracing e Alerting)

- **Log centralizzati:** `[es. stdout JSON raccolto da provider / Grafana Loki / Better Stack / CloudWatch; retention 30–90gg]`
- **Metriche chiave (RED / USE):**
  - Applicazione: Request rate, Error rate (5xx), Latency p50/p95/p99, Queue depth & job failure rate
  - Infrastruttura: CPU, RAM, Disk usage, DB connections/slow queries
- **Error Tracking & APM:** `[es. Sentry / OpenTelemetry]`
- **Uptime Monitoring esterno:** `[es. Better Stack / UptimeRobot su /health/ready ogni 1–5 min]`
- **Regole di Alerting minime:**

| Condizione di Alert | Soglia | Severità | Canale notifica |
|---|---|---|---|
| Endpoint `/health/ready` down | `> 2 check consecutivi falliti` | Critica | `[Email / Slack / Telegram]` |
| Tasso errori `5xx` | `> 2% per 5 min` | Alta | `[...]` |
| Latenza API `p95` | `> 1000ms per 10 min` | Media | `[...]` |
| Spazio disco DB / Host | `> 80%` | Alta | `[...]` |
| Fallimento backup automatico | `Qualsiasi fallimento` | Critica | `[...]` |

---

## 11. Stima Costi e FinOps

- **Budget target (da `request.md`):** [...]
- **Stima costi mensili previsti:**

| Componente | Servizio / Piano | Costo stimato/mese | Note |
|---|---|---|---|
| Compute (Backend/FE) | `[...]` | `[...]` | `[...]` |
| Database / Cache / Storage | `[...]` | `[...]` | `[...]` |
| Servizi esterni (Email, AI, Monitoring) | `[...]` | `[...]` | `[...]` |
| **Totale stimato** | — | **`[...]`** | `[Allineato al budget? Sì/No]` |

- **Budget Alerts:** `[Avvisi automatici al 50%, 80%, 100% della soglia mensile su cloud provider e provider AI/esterni]`

---

## 12. Questioni Aperte

- [ ] [...]
