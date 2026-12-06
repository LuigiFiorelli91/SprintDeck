# SECURITY — Specifica di Sicurezza e Compliance

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `api-spec.md`

> **Scopo:** definire modello di minaccia, classificazione dati,
> autenticazione, matrice autorizzazioni, crittografia, contromisure OWASP,
> gestione segreti, audit, sicurezza AI/upload, compliance e verifiche di
> sicurezza da applicare rigorosamente su backend, frontend e infrastruttura.
>
> **Istruzioni per l'AI:**
> - Verifica che il **Preset di Sicurezza** selezionato (Sezione 1) sia
>   coerente con la sensibilità dei dati e le normative indicate in `request.md`.
>   In caso di incoerenza (es. dati sensibili con Preset A), avvisa l'utente
>   spiegando rischi e conseguenze; se conferma comunque la scelta, documentala
>   esplicitamente nella tabella delle **Deroghe Confermate dall'Utente**.
> - Assicurati che i ruoli qui elencati coincidano 1:1 con `functional-spec.md`
>   e che ogni endpoint di `api-spec.md` sia coperto dalla **Matrice
>   Autorizzazioni (Sezione 4.2)**.
> - Non lasciare voci generiche tipo "best practice": indica meccanismi,
>   algoritmi, parametri e header concreti che l'AI sviluppatrice può
>   implementare direttamente.
> - Marca `Non applicabile — [motivo]` le sezioni non pertinenti (es. sicurezza
>   LLM se l'app non usa AI, o autenticazione per un tool locale offline).

---

## 1. Profilo / Preset di Sicurezza e Check Consapevoli

### 1.1 Preset di sicurezza selezionato
- **Preset attivo:** `[Preset A — Base | Preset B — Standard Produzione | Preset C — Elevato | Preset D — Personalizzato]`
- **Coerente con sensibilità dati e contesto (`request.md`)?** `[Sì | No — deroga confermata dall'utente]`
- **Motivazione della scelta (riferimento ADR):** `[...]`

### 1.2 Matrice di riferimento dei Preset
| Controllo di sicurezza | Preset A (Base / Locale) | Preset B (Standard Produzione) | Preset C (Elevato / Sensibili) | Stato nel progetto |
|---|---|---|---|---|
| Validazione input & query parametrizzate | Obbligatorio | Obbligatorio | Obbligatorio | `[Attivo]` |
| Zero segreti nel codice & `.env` esclusi da Git | Obbligatorio | Obbligatorio | Obbligatorio (+ secret scan bloccante) | `[Attivo]` |
| HTTPS / TLS 1.2+ | Se in rete | Obbligatorio + HSTS | Obbligatorio + HSTS preload | `[...]` |
| Password hashing Argon2id & sessioni sicure | Se auth presente | Obbligatorio | Obbligatorio + timeout brevi | `[...]` |
| RBAC default-deny + protezione IDOR | Base | Obbligatorio + test negativi | Obbligatorio + RLS/isolamento DB | `[...]` |
| Rate limiting, Security Headers (CSP), CORS stretto | Base | Obbligatorio | Obbligatorio + WAF/throttling fine | `[...]` |
| MFA / 2FA | Non richiesto | Raccomandato per admin | Obbligatorio (admin e/o utenti) | `[...]` |
| Audit trail sicurezza | Minimo | Eventi auth e admin | Immutabile su tutte le mutazioni critiche | `[...]` |
| Cifratura a riposo & backup cifrati | Consigliato | Obbligatorio | Obbligatorio + cifratura campi critici | `[...]` |
| SCA / SAST / Secret scanning in CI | Consigliato | SCA + Secret scan | SCA + SAST + Secret scan bloccanti | `[...]` |

### 1.3 Checklist decisioni consapevoli confermate con l'utente
*(Confermare ogni voce pertinente durante l'intervista; se disattivata nonostante il rischio, spiegare cosa comporta.)*

- [ ] **Pagamenti delegati a PSP certificato (no carte nel DB):** `[Sì / Non applicabile / Deroga]`
- [ ] **Verifica email / identità prima delle azioni sensibili:** `[Sì / No — motivo]`
- [ ] **2FA/MFA attiva almeno per account amministrativi:** `[Sì / No — rischio accettato]`
- [ ] **Audit log su accessi e modifiche critiche:** `[Sì / No — motivo]`
- [ ] **Validazione rigorosa e isolamento upload file:** `[Sì / Non applicabile]`
- [ ] **Flussi GDPR (export dati, cancellazione/anonimizzazione, consensi):** `[Sì / Non applicabile]`
- [ ] **Nessun dato sensibile/PII inviato in chiaro a servizi AI/LLM esterni:** `[Sì / Non applicabile]`

### 1.4 Deroghe di sicurezza confermate dall'utente (Rischi accettati)
*(Compilare solo se l'utente ha scelto consapevolmente di ridurre un controllo raccomandato dall'AI; altrimenti scrivere `Nessuna deroga attiva`.)*

| ID | Controllo derogato | Rischio e conseguenze spiegate all'utente | Mitigazione parziale adottata | Confermato dall'utente |
|---|---|---|---|---|
| `SEC-DER-001` | `[es. 2FA admin disattivata in MVP]` | `[Maggiore esposizione a credential stuffing su account privilegiati]` | `[Rate limit stretto + password >= 14 char + alert login admin]` | `[Sì — YYYY-MM-DD]` |

---

## 2. Modello di Minaccia e Classificazione Dati

- **Superfici di attacco principali:** `[es. API pubbliche internet, form upload, webhook esterni, pannello admin, dipendenze client]`
- **Attori di minaccia considerati:** `[Utente anonimo esterno, utente autenticato malevolo (escalation/IDOR), tenant compromesso, compromissione dipendenze]`

### 2.1 Classificazione dei dati
| Classe | Descrizione / Esempi nel progetto | Requisiti minimi di protezione |
|---|---|---|
| **Pubblico** | `[es. Catalogo pubblico, pagine marketing]` | Integrità, disponibilità |
| **Interno** | `[es. Configurazioni non sensibili, metriche aggregate]` | Autenticazione |
| **Confidenziale (PII)** | `[es. Email, nome, telefono, ordini utenti]` | TLS, cifratura a riposo, RBAC/ownership, masking nei log |
| **Riservato / Critico** | `[es. Password hash, token, chiavi API, dati sanitari/finanziari]` | Hashing forte/cifratura dedicata, zero esposizione in API/log, audit |

---

## 3. Autenticazione

- **Meccanismo/i supportati:** `[Email+Password | Passkey/WebAuthn | Magic Link | OAuth2/OIDC (Google/Microsoft/...) | API Key | Nessuno]`
- **Password hashing:** `[es. Argon2id (parametri minimi OWASP: memory >= 19 MiB, iterations >= 2, parallelism = 1) | bcrypt cost >= 12]`
- **Politiche password (allineate a NIST SP 800-63B):** `[es. lunghezza minima 12 caratteri, max 128, nessun requisito arbitrario di rotazione periodica, verifica contro breach list opzionale]`
- **Gestione sessioni / token:**
  - Strategia: `[Cookie HttpOnly + Secure + SameSite=Lax/Strict | Access JWT breve (15 min) + Refresh Token opaco con rotation e revoca su DB]`
  - Revoca immediata: `[Logout, cambio password, disabilitazione account invalidano sessioni/refresh token]`
- **MFA / 2FA:** `[Obbligatoria per admin / Opzionale TOTP / Non applicabile in MVP]`
- **Protezione brute-force e credential stuffing:** `[Rate limiting per IP e per account, backoff progressivo, messaggi errore generici ("Credenziali non valide") per prevenire user enumeration]`
- **Flussi di verifica email e recupero password:** `[Token monouso ad alta entropia >= 256 bit salvato hashato in DB, scadenza breve es. 30–60 min, risposta neutra su richiesta reset]`

---

## 4. Autorizzazione e Controllo Accessi

- **Modello:** `[RBAC | ABAC | ReBAC]`
- **Principio Default-Deny:** `[Ogni endpoint è protetto per default; gli endpoint pubblici devono essere dichiarati esplicitamente]`

### 4.1 Isolamento Multi-Tenant e Prevenzione IDOR (BOLA)
- **Controllo a livello oggetto (Object-Level Authorization):** `[Ogni lettura/modifica/cancellazione verifica sempre che la risorsa appartenga all'utente/tenant autenticato; restituire 404 o 403 coerente per non rivelare l'esistenza di risorse altrui]`
- **Protezione Mass Assignment:** `[Accept-list esplicita dei campi aggiornabili tramite schema di validazione; campi sensibili come role, tenantId, isAdmin non sono mai modificabili da payload utente]`

### 4.2 Matrice Ruoli e Permessi (RBAC)
*(Coerente con `functional-spec.md` e `api-spec.md`.)*

| Risorsa / Azione | `[Public]` | `[ROLE_USER]` | `[ROLE_MANAGER]` | `[ROLE_ADMIN]` | Vincolo Scope / Ownership |
|---|---|---|---|---|---|
| `[es. Auth: login/register]` | `Sì` | `—` | `—` | `—` | Pubblico con rate limit |
| `[es. Profile: read/update]` | `No` | `Proprio` | `Proprio` | `Tutti` | `user.id === ctx.userId` |
| `[es. Orders: create/read]` | `No` | `Propri` | `Tenant` | `Tutti` | `order.tenantId === ctx.tenantId` |
| `[es. Admin settings]` | `No` | `No` | `No` | `Sì` | Audit log obbligatorio |

---

## 5. Protezione dei Dati e Crittografia

- **Dati in transito:** `[HTTPS obbligatorio ovunque, TLS 1.2+ (preferito 1.3), redirect HTTP->HTTPS, HSTS attivo]`
- **Dati a riposo:** `[Crittografia dischi/DB/backup gestita dal provider (AES-256); eventuale crittografia a livello applicativo per campi ultra-sensibili con AEAD AES-256-GCM]`
- **Gestione chiavi crittografiche:** `[Chiavi caricate da Secret Manager / env sicure, mai nel codice; procedura di rotazione documentata]`
- **Mascheramento / Redaction:** `[Nessuna PII o segreto in query string URL, log applicativi o messaggi di errore client]`

---

## 6. Contromisure OWASP Top 10 (2021) e Minacce Web/API

Indicare per ogni voce la contromisura concreta implementata (o `Non applicabile — [motivo]`):

| Codice | Minaccia | Contromisura concreta nel progetto |
|---|---|---|
| **A01** | Broken Access Control (incl. IDOR / BOLA / BFLA) | `[Middleware RBAC default-deny, verifica ownership/tenant su ogni query, test negativi automatici]` |
| **A02** | Cryptographic Failures | `[TLS 1.3, Argon2id, token ad alta entropia, cifratura a riposo, nessun algoritmo obsoleto MD5/SHA1/ECB]` |
| **A03** | Injection (SQL, NoSQL, OS Command, XSS, Template) | `[Query parametrizzate/ORM, validazione schema rigorosa, auto-escaping UI, no eval/exec con input utente]` |
| **A04** | Insecure Design | `[Regole business e macchine a stati validate lato server, rate limit su flussi critici, idempotenza]` |
| **A05** | Security Misconfiguration | `[Fail-fast env validation, debug/stacktrace/Swagger disabilitati in prod, container non-root, security headers]` |
| **A06** | Vulnerable & Outdated Components | `[Lockfile committato, SCA automatico in CI (npm audit/pip-audit/Trivy), aggiornamenti periodici]` |
| **A07** | Identification & Authentication Failures | `[Rate limit login, sessioni HttpOnly/rotation, revoca token, no user enumeration]` |
| **A08** | Software & Data Integrity Failures | `[Verifica firme webhook HMAC, lockfile con hash, CI/CD protetta, nessuna deserializzazione non fidata]` |
| **A09** | Security Logging & Monitoring Failures | `[Audit log eventi sicurezza, log JSON con requestId, alerting su anomalie/picchi 401/403/5xx]` |
| **A10** | Server-Side Request Forgery (SSRF) | `[Allowlist host/domini per chiamate server-side da URL utente, blocco IP privati/metadata cloud | Non applicabile]` |
| **Web** | Cross-Site Request Forgery (CSRF) | `[SameSite=Lax/Strict + token CSRF/Origin check se cookie-based | Non applicabile se Bearer puro]` |

---

## 7. Sicurezza API, Frontend, Upload e AI

### 7.1 Security Headers HTTP e CORS
- **Headers obbligatori:**
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains`
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: DENY` (o `frame-ancestors 'none'` in CSP)
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: [...]`
  - `Content-Security-Policy`: `[Policy restrittiva specifica per l'app, senza unsafe-inline/unsafe-eval dove possibile]`
- **CORS:** `[Allowlist esplicita delle origini autorizzate per ambiente; MAI Access-Control-Allow-Origin: * combinato con credentials: true]`
- **Rate Limiting & Payload Size Limits:** `[Limite dimensione body JSON es. 1MB; rate limit globale + limiti stretti su /auth/* e endpoint costosi]`

### 7.2 Sicurezza Upload File e Contenuti Generati dagli Utenti (UGC)
> Se non presenti upload, `Non applicabile — [motivo]`.
- `[Allowlist MIME + verifica magic bytes, limite dimensione, rinomina file con UUID (mai usare filename utente su filesystem), servire con Content-Disposition: attachment o dominio/bucket isolato]`

### 7.3 Sicurezza AI / LLM (se applicabile)
> Se l'applicazione non integra modelli AI/LLM, `Non applicabile — nessuna funzionalità AI`.
- **Protezione Prompt Injection:** `[Separazione netta system prompt / dati utente non fidati, nessuna esecuzione automatica di azioni distruttive senza validazione/conferma]`
- **Autorizzazione Tool-Call e RAG:** `[I tool e le query RAG ereditano sempre il contesto permessi/tenant dell'utente corrente]`
- **PII Redaction & Cost Control:** `[Filtro dati sensibili verso provider esterni, rate limit e cap token per utente/tenant, sanitizzazione output prima del rendering]`

---

## 8. Gestione dei Segreti

> Censimento completo delle variabili e segreti in `infrastructure.md`.

- **Conservazione:** `[Locale: .env escluso da Git; Staging/Prod: Secret Manager del provider / vault cifrato]`
- **Zero segreti nel codice:** `[Secret scanning automatico in pre-commit e CI (es. gitleaks / trufflehog)]`
- **Rotazione:** `[Chiavi JWT/API/DB ruotabili senza downtime o con procedura documentata; frequenza rotazione]`

---

## 9. Logging e Audit di Sicurezza

- **Eventi da registrare obbligatoriamente (Audit Trail):**
  - Login riusciti e falliti, logout, cambio/reset password, attivazione/disattivazione MFA
  - Creazione/modifica/revoca ruoli e permessi, azioni amministrative
  - Accessi negati (401/403 ripetuti) e violazioni rate limit
  - Esportazioni massicce dati, cancellazioni account / richieste GDPR
- **Campi audit:** `[timestamp UTC, actorId, tenantId, action, targetResource, targetId, ipAddress, userAgent, outcome, requestId]`
- **Retention e integrità:** `[es. conservazione 1 anno, append-only / sola lettura applicativa]`

---

## 10. Dipendenze, Supply Chain e Security Testing

- **Analisi dipendenze (SCA):** `[es. pnpm audit / pip-audit / Dependabot / Trivy in CI — blocco build su vulnerabilità Critical/High con fix disponibile]`
- **Analisi statica sicurezza (SAST):** `[es. Semgrep / CodeQL / Bandit / ESLint security rules]`
- **Test di sicurezza automatici richiesti:** `[Test negativi per ogni endpoint protetto: nessun token -> 401, ruolo errato -> 403, risorsa altro utente/tenant -> 403/404]`

---

## 11. Conformità Normativa (Compliance)

> Se nessuna normativa specifica è applicabile, documentare comunque le buone pratiche privacy di base.

- **Normative applicabili:** `[es. GDPR | PCI-DSS (delegato a PSP Stripe) | HIPAA | Non applicabile]`
- **Requisiti tecnici implementati:**
  - `[es. GDPR: minimizzazione dati, gestione consensi tracciata, export dati utente (portabilità), flusso cancellazione/anonimizzazione (diritto all'oblio), cookie banner se presenti cookie non tecnici]`

---

## 12. Risposta agli Incidenti

- **Procedura operativa minima:** `[Rilevamento via alert -> Contenimento (revoca chiavi/token, blocco IP, disabilitazione feature) -> Analisi log -> Patch e ripristino -> Post-mortem e notifica GDPR entro 72h se data breach]`
- **Contatto responsabile sicurezza:** `[...]`

---

## 13. Questioni Aperte

- [ ] [...]
