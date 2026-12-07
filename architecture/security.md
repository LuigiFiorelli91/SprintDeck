# SECURITY — Specifica di Sicurezza e Compliance

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `api-spec.md`

---

## 1. Profilo / Preset di Sicurezza e Check Consapevoli

### 1.1 Preset di sicurezza selezionato
- **Preset attivo:** `Preset B — Standard Produzione`
- **Coerente con sensibilità dati e contesto (`request.md`)?** `Sì` (dati personali comuni limitati al form Contatti + accesso Admin protetto; nessun dato sanitario/finanziario).
- **Motivazione della scelta (riferimento ADR):** Vedi `ADR-006` e `ADR-007` in `implementation-plan.md`.

### 1.2 Matrice di riferimento dei Preset

| Controllo di sicurezza | Preset A (Base / Locale) | Preset B (Standard Produzione) | Preset C (Elevato / Sensibili) | Stato nel progetto |
|---|---|---|---|---|
| Validazione input & query parametrizzate | Obbligatorio | Obbligatorio | Obbligatorio | `Attivo` (PDO prepared statements + sanitizzazione universale `BR-011`) |
| Zero segreti nel codice & config esclusi da Git | Obbligatorio | Obbligatorio | Obbligatorio (+ secret scan bloccante) | `Attivo` (`backend/config/config.json` in `.gitignore`, solo template versionato) |
| HTTPS / TLS 1.2+ | Se in rete | Obbligatorio + HSTS | Obbligatorio + HSTS preload | `Attivo` (terminazione TLS su Nginx VPS + header HSTS) |
| Password hashing Argon2id & sessioni sicure | Se auth presente | Obbligatorio | Obbligatorio + timeout brevi | `Attivo` (Argon2id + cookie `HttpOnly; Secure; SameSite=Strict` + CSRF) |
| RBAC default-deny + protezione IDOR | Base | Obbligatorio + test negativi | Obbligatorio + RLS/isolamento DB | `Attivo` (default-deny + scoping per `session_token` + `user_token`) |
| Rate limiting, Security Headers (CSP), CORS stretto | Base | Obbligatorio | Obbligatorio + WAF/throttling fine | `Attivo` (rate limiting su MariaDB + CSP + CORS allowlist) |
| MFA / 2FA | Non richiesto | Raccomandato per admin | Obbligatorio (admin e/o utenti) | `Derogato in v1` (vedi `SEC-DER-001`) |
| Audit trail sicurezza | Minimo | Eventi auth e admin | Immutabile su tutte le mutazioni critiche | `Attivo` (`audit_logs` su login, ban, cleanup, contatti, sessioni) |
| Cifratura a riposo & backup cifrati | Consigliato | Obbligatorio | Obbligatorio + cifratura campi critici | `Attivo` (backup DB cifrati sul VPS) |
| SCA / SAST / Secret scanning in CI | Consigliato | SCA + Secret scan | SCA + SAST + Secret scan bloccanti | `Attivo` (`composer audit`, `npm audit`, `phpstan`, `gitleaks` in CI) |

### 1.3 Checklist decisioni consapevoli confermate con l'utente

- [x] **Pagamenti delegati a PSP certificato (no carte nel DB):** `Non applicabile — nessun pagamento previsto`
- [x] **Verifica email / identità prima delle azioni sensibili:** `Non applicabile — nessuna registrazione utente per Moderatori/Partecipanti`
- [x] **2FA/MFA attiva almeno per account amministrativi:** `No — rischio accettato in v1 (vedi SEC-DER-001)`
- [x] **Audit log su accessi e modifiche critiche:** `Sì — attivo su tabella audit_logs e consultabile in Dashboard Admin`
- [x] **Validazione rigorosa e isolamento upload file:** `Non applicabile — nessun upload file utente`
- [x] **Flussi GDPR (informativa privacy e cancellazione messaggi contatti):** `Sì — informativa in /contact e hard delete in Dashboard Admin`
- [x] **Nessun dato sensibile/PII inviato in chiaro a servizi AI/LLM esterni:** `Non applicabile — nessuna integrazione AI/LLM a runtime`

### 1.4 Deroghe di sicurezza confermate dall'utente (Rischi accettati)

| ID | Controllo derogato | Rischio e conseguenze spiegate all'utente | Mitigazione parziale adottata | Confermato dall'utente |
|---|---|---|---|---|
| `SEC-DER-001` | 2FA/MFA per l'utente Amministratore disattivata in v1 | Maggiore esposizione in caso di compromissione della password admin | Password ad alta entropia (≥ 24 caratteri casuali) autogenerata alla prima installazione, hash Argon2id, rate limit `5 tentativi / 15 min` per IP, cookie `HttpOnly; Secure; SameSite=Strict` + audit log di ogni tentativo fallito | `Sì — 2026-12-06` (`request.md` Sezione 12.3) |

---

## 2. Modello di Minaccia e Classificazione Dati

- **Superfici di attacco principali:**
  - API pubbliche esposte su internet (`/api/v1/sessions/*`, `/api/v1/contact`, `/api/v1/admin/login`).
  - Input testuali condivisi tra utenti diversi (titolo/descrizione sessione, titolo/descrizione turno, `displayName`) → rischio **Stored XSS** verso altri browser e **CSV Formula Injection** nell'export.
  - Form Contatti pubblico → rischio spam/abuse, **Email Header Injection** (`\r\n`), XSS in Dashboard Admin.
  - Endpoint di moderazione e stanze → rischio **Privilege Escalation** (Partecipante che tenta di rivelare/resettare/bannare) e **IDOR/Session Hijacking** (tentativo di indovinare `session_token` o `user_token`).
  - Pannello Amministratore → rischio brute-force, session hijacking, CSRF.
  - Configurazione sul VPS condiviso → rischio esposizione accidentale di `backend/config/config.json` via webroot Nginx.
- **Attori di minaccia considerati:** Utente anonimo esterno / bot spam, Partecipante malevolo nella stanza, attaccante brute-force su `/admin/login`, compromissione dipendenze npm/Composer.

### 2.1 Classificazione dei dati

| Classe | Descrizione / Esempi nel progetto | Requisiti minimi di protezione |
|---|---|---|
| **Pubblico** | Landing page, guida Planning Poker, `changelog.json`, configurazione pubblica (`pollingIntervalSeconds`, preset mazzi) | Integrità, disponibilità, cache headers |
| **Interno** | Titoli/descrizioni sessioni e turni, nickname (`display_name`), voti, statistiche aggregate | Isolamento via `session_token` GUID (128 bit), sanitizzazione anti-XSS, scadenza 60 gg |
| **Confidenziale (PII)** | `sender_name`, `sender_email`, `subject`, `message_body` in `contact_messages`; `ip_address` in `participants`/`audit_logs`/`admin_sessions` | TLS obbligatorio, accesso esclusivo `ROLE_ADMIN`, zero PII nei log applicativi, cancellazione GDPR (`CASCADE` 60 gg su `participants`) |
| **Riservato / Critico** | `user_token` (per stanza), hash Argon2id password admin, credenziali DB/SMTP e segreti Centrifugo (`realtime.api_key`, `realtime.token_hmac_secret`) in `config.json`, `token_hash` sessione admin | Fuori webroot pubblica, permessi file `0640`, mai loggati, mai esposti in API ad altri utenti |

---

## 3. Autenticazione

- **Meccanismi supportati:**
  1. **Stanza live (`ROLE_MODERATOR`, `ROLE_PARTICIPANT`):** accesso passwordless basato su `session_token` (UUIDv4, 122 bit di entropia) + `user_token` (UUIDv4 generato via `crypto.randomUUID()` / `random_bytes(16)`, salvato in `localStorage` con TTL `30 giorni`). Il `user_token` di un utente non viene **mai** restituito agli altri partecipanti.
  2. **Amministratore (`ROLE_ADMIN`):** login dedicato su `POST /api/v1/admin/login` con username configurato (default `admin`) e password sicura autogenerata alla prima installazione (24+ caratteri casuali).
- **Password hashing:** `PASSWORD_ARGON2ID` nativo di PHP (`memory_cost >= 65536` KiB, `time_cost >= 4`, `threads >= 1`), verifica tramite `password_verify()` a tempo costante.
- **Gestione sessioni Admin:**
  - Token opaco da 256 bit (`bin2hex(random_bytes(32))`) salvato lato DB come `SHA-256(token)` in `admin_sessions`.
  - Cookie `sprintdeck_admin_sid` con attributi `HttpOnly; Secure; SameSite=Strict; Path=/api/v1/admin`.
  - Durata sessione: `8 ore`; rotazione ID al login; revoca immediata su `POST /api/v1/admin/logout` (eliminazione riga DB + scadenza cookie).
  - Protezione CSRF su mutazioni admin: verifica combinata header `Origin`/`Referer` + token `X-CSRF-Token` emesso da `/api/v1/admin/me` e `/login`.
- **MFA / 2FA:** Non attiva in v1 (`SEC-DER-001`).
- **Protezione brute-force:** Rate limiting su `POST /api/v1/admin/login`: massimo `5 tentativi` ogni `15 minuti` per IP (tabella `rate_limits`), messaggio di errore generico `Credenziali non valide` e ritardo minimo uniforme per prevenire timing/enumeration.

---

## 4. Autorizzazione e Controllo Accessi

- **Modello:** `RBAC` con controllo di appartenenza alla sessione (`session_id` + `user_token`).
- **Principio Default-Deny:** Ogni rotta è protetta per default dal middleware corrispondente (`SessionAuthMiddleware`, `ModeratorGuardMiddleware`, `AdminAuthMiddleware`); solo gli endpoint esplicitamente marcati `ROLE_PUBLIC` in `api-spec.md` sono accessibili senza credenziali.

### 4.1 Prevenzione IDOR (BOLA) e Mass Assignment
- **Object-Level Authorization:**
  - Ogni azione su `roundId` o `participantId` verifica sempre `WHERE id = :id AND session_id = :resolvedSessionId` per impedire che un Moderatore di una sessione A manipoli turni o partecipanti di una sessione B.
  - Il `user_token` determina il ruolo dal DB (`participants.role`): il client non può mai auto-dichiararsi `moderator`.
- **Protezione Mass Assignment:** Ogni DTO in ingresso legge solo i campi esplicitamente whitelisted dallo schema validatore; campi sensibili (`role`, `is_banned`, `status`, `session_id`) non sono mai accettati dal payload.

### 4.2 Matrice Ruoli e Permessi (RBAC)

| Risorsa / Azione | `ROLE_PUBLIC` | `ROLE_PARTICIPANT` | `ROLE_MODERATOR` | `ROLE_ADMIN` | Vincolo Scope / Ownership |
|---|---|---|---|---|---|
| Config pubblica, Changelog, Health | `Sì` | `Sì` | `Sì` | `Sì` | Pubblico con rate limit |
| Invio messaggio Contatti (`POST /contact`) | `Sì` | `Sì` | `Sì` | `Sì` | Rate limit `5/15min` + honeypot |
| Creazione sessione (`POST /sessions`) | `Sì` | `Sì` | `Sì` | `Sì` | Crea nuova sessione e assegna `ROLE_MODERATOR` |
| Ingresso, polling, heartbeat e token real-time (`join`, `state`, `heartbeat`, `realtime-token`) | `No` | `Sì` (non bannato) | `Sì` | `No` (usa API admin) | `session_token` + `user_token` nella stessa sessione; JWT Centrifugo vincolato al solo canale `sprintdeck:room_<hash>` |
| Voto sul turno attivo (`PUT .../vote`) | `No` | `Proprio` | `Proprio` | `No` | Turno `voting`, non bannato, carta nel mazzo |
| Export sessione `complete` (`GET .../export`) | `No` | `Sì` (sola lettura) | `Sì` | `No` | Solo `mode = complete`, `session_token` valido |
| Moderazione (`reveal`, `reset`, `ban`, gestione/accettazione turni) | `No` | `No` (`403`) | `Propria sessione` | `No` | `participants.role = 'moderator'` sulla sessione |
| Login Admin (`POST /admin/login`) | `Sì` | `Sì` | `Sì` | `Sì` | Rate limit `5/15min` |
| Dashboard, Sessioni, Cleanup, Contatti, Audit (`/admin/*`) | `No` (`401`) | `No` (`401`) | `No` (`401`) | `Tutti` | Cookie `HttpOnly` valido + `X-CSRF-Token` su mutazioni |

---

## 5. Protezione dei Dati e Crittografia

- **Dati in transito:** HTTPS obbligatorio in produzione (TLS 1.2/1.3 gestito da Nginx + Let's Encrypt sul VPS) con `Strict-Transport-Security`.
- **Dati a riposo:** Password admin salvata esclusivamente come hash Argon2id; token sessioni admin salvati come hash SHA-256; backup DB cifrati sul VPS; `backend/config/config.json` posizionato fuori dalla webroot pubblica con permessi `0640` (`root:www-data` o utente PHP-FPM dedicato).
- **Gestione chiavi crittografiche:** Nessuna chiave o credenziale nel codice sorgente; tutte le credenziali vivono in `backend/config/config.json` (generato non distruttivamente all'installazione).
- **Mascheramento / Redaction:** Nessun `user_token`, password, cookie, `sender_email` o corpo messaggio viene mai scritto nei log applicativi o nelle risposte di errore; `session_token` nei log viene troncato (es. primi 8 char).

---

## 6. Contromisure OWASP Top 10 (2021) e Minacce Web/API

| Codice | Minaccia | Contromisura concreta nel progetto |
|---|---|---|
| **A01** | Broken Access Control (IDOR / BOLA / BFLA) | Middleware default-deny, query sempre filtrate per `session_id`, verifica `role = moderator` lato server, test negativi `401`/`403`/`IDOR` automatici |
| **A02** | Cryptographic Failures | TLS 1.2/1.3, Argon2id, token UUIDv4/256-bit da CSPRNG (`random_bytes`), hash SHA-256 per `admin_sessions`, nessun MD5/SHA1 |
| **A03** | Injection (SQL, XSS, Email Header, CSV Formula) | PDO prepared statements con `ATTR_EMULATE_PREPARES = false`; sanitizzazione rigorosa lato server (`strip_tags`, rimozione caratteri controllo `\x00-\x1F`, normalizzazione UTF-8); auto-escaping React (divieto `dangerouslySetInnerHTML`); blocco `\r`/`\n` in email headers; prefisso `'` anti-formula nell'export CSV (`BR-012`) |
| **A04** | Insecure Design | Macchina a stati `Round` e calcoli statistici eseguiti esclusivamente lato server in transazione con `SELECT ... FOR UPDATE`; voti nascosti fino a `revealed`; rate limiting |
| **A05** | Security Misconfiguration | `display_errors = Off` in produzione, validazione fail-fast di `config.json`, `config.json` fuori dalla webroot Nginx, OpenAPI disabilitato in prod, security headers attivi |
| **A06** | Vulnerable & Outdated Components | Lockfile committati (`composer.lock`, `package-lock.json`), `composer audit` e `npm audit --audit-level=high` in CI |
| **A07** | Identification & Authentication Failures | Rate limit `5/15min` su `/admin/login`, Argon2id, cookie `HttpOnly; Secure; SameSite=Strict`, revoca DB al logout, nessuna user enumeration |
| **A08** | Software & Data Integrity Failures | Nessuna `unserialize()` PHP; parsing JSON rigoroso con `JSON_THROW_ON_ERROR` e profondità limitata; lockfile verificati in build |
| **A09** | Security Logging & Monitoring Failures | Tabella `audit_logs` + log strutturati JSON con `X-Request-Id` e redaction automatica |
| **A10** | Server-Side Request Forgery (SSRF) | Non applicabile — il backend non effettua chiamate HTTP verso URL forniti dagli utenti |
| **Web** | Cross-Site Request Forgery (CSRF) | Cookie `SameSite=Strict` + validazione `Origin` + header `X-CSRF-Token` su tutte le mutazioni `/api/v1/admin/*` |

---

## 7. Sicurezza API, Frontend, Upload e AI

### 7.1 Security Headers HTTP e CORS
- **Headers obbligatori** (impostati dal middleware BE sulle risposte API e documentati nel template Nginx per il FE):
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains` (in produzione HTTPS)
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: DENY`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
  - `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self' wss:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'` *(in `development` è consentito anche `ws:` per Centrifugo locale)*
- **CORS:** Allowlist esplicita configurata in `backend/config/config.json` (`security.cors_allowed_origins`); in produzione FE e API sono serviti sullo stesso origin dietro Nginx (nessun `*` con `credentials: true`).
- **Rate Limiting & Payload Size Limits:** Limite massimo body JSON `64 KB` su tutte le API (rifiuto `413 Payload Too Large`); rate limiting applicativo su MariaDB (`rate_limits`) per login admin, contatti, creazione sessioni e polling anomalo.

### 7.2 Sicurezza Upload File e Contenuti Generati dagli Utenti (UGC)
- **Upload file:** Non applicabile — nessun upload di file previsto.
- **Sanitizzazione universale input (requisito esplicito `request.md` Sezione 2.2 / 12.5):**
  - Ogni stringa ricevuta passa attraverso `InputSanitizer`: validazione UTF-8 stretta (`mb_check_encoding`), rimozione null-byte e caratteri di controllo non stampabili (mantenendo `\n` solo nei campi multi-linea come `description` e `message`), rimozione tag HTML (`strip_tags`), normalizzazione spazi e verifica lunghezza massima in caratteri multibyte (`mb_strlen`).
  - L'output verso il FE è sempre JSON con header `Content-Type: application/json; charset=utf-8` e flag `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` dove opportuno; React esegue auto-escaping su ogni nodo testo.

### 7.3 Sicurezza AI / LLM
Non applicabile — nessuna funzionalità AI/LLM a runtime.

---

## 8. Gestione dei Segreti

- **Conservazione:** `backend/config/config.json` escluso da Git (`.gitignore`), posizionato fuori dalla webroot pubblica Nginx con permessi restrittivi `0640`. Il repository contiene solo `backend/config/config.template.json` con segnaposto neutri.
- **Zero segreti nel codice:** Controllo automatico `gitleaks` in CI e verifica manuale in review.
- **Rotazione:** La password admin e le credenziali DB/SMTP sono aggiornabili in `backend/config/config.json` (con script CLI helper `php backend/bin/hash-password.php` per rigenerare l'hash Argon2id) senza toccare il codice né reinstallare.

---

## 9. Logging e Audit di Sicurezza

- **Eventi registrati obbligatoriamente in `audit_logs`:**
  - `admin.login_success`, `admin.login_failed`, `admin.logout`
  - `admin.sessions_cleanup`, `admin.contact_deleted`
  - `session.created`, `participant.joined`, `participant.banned`
  - `round.revealed`, `round.reset`, `round.accepted`
  - `contact.submitted`, `security.rate_limit_exceeded`
- **Campi audit:** `event_type`, `actor_role`, `actor_ref`, `session_id`, `ip_address`, `metadata_json`, `created_at` (UTC).
- **Retention e integrità:** Conservazione `365 giorni`, sola append da applicazione, consultazione in sola lettura dalla Dashboard Admin.

---

## 10. Dipendenze, Supply Chain e Security Testing

- **Analisi dipendenze (SCA):** `composer audit` (BE) e `npm audit --audit-level=high` (FE) in CI.
- **Analisi statica sicurezza (SAST):** `phpstan` livello 8 (BE) + `eslint` con regole sicurezza/TypeScript strict (FE).
- **Test di sicurezza automatici richiesti:**
  - Test negativi `401` su tutti gli endpoint `/api/v1/admin/*` senza cookie.
  - Test negativi `403` su tutti gli endpoint di moderazione chiamati da `ROLE_PARTICIPANT` e su accesso da partecipante bannato.
  - Test cross-session IDOR (Moderatore sessione A che tenta di agire su `roundId`/`participantId` di sessione B → `404`).
  - Test payload XSS (`<script>alert(1)</script>`, `javascript:...`), SQLi (`' OR 1=1 --`), Email Header Injection (`\r\nBcc:`) e CSV Formula Injection (`=CMD|...`).

---

## 11. Conformità Normativa (Compliance)

- **Normative applicabili:** `GDPR` (livello base, utenti UE).
- **Requisiti tecnici implementati:**
  - **Minimizzazione dati:** Moderatori e Partecipanti non forniscono email o dati anagrafici; solo il form Contatti raccoglie nome ed email volontari.
  - **Informativa e consenso:** Nota informativa chiara e checkbox obbligatoria nel form `/contact`.
  - **Retention limitata:** Sessioni scadute eliminabili dopo `60 gg` (default); `user_token` locale scade dopo `30 gg`.
  - **Diritto alla cancellazione:** Hard delete dei messaggi di contatto dalla Dashboard Admin.
  - **Cookie:** Nessun cookie di profilazione o analytics di terze parti; solo cookie tecnico `HttpOnly` per la sessione dell'Amministratore (nessun cookie banner invasivo richiesto per i visitatori).

---

## 12. Risposta agli Incidenti

- **Procedura operativa minima:** Rilevamento via Dashboard Admin / audit log / uptime check → Contenimento (rotazione password admin in `config.json`, svuotamento `admin_sessions`, blocco IP su Nginx/firewall VPS) → Analisi log JSON e `audit_logs` → Patch e rebuild `dist/` → Notifica GDPR entro 72h qualora coinvolga PII in `contact_messages`.
- **Contatto responsabile sicurezza:** Amministratore dell'istanza VPS (indirizzo configurato in `backend/config/config.json`).

---

## 13. Questioni Aperte

Nessuna questione aperta bloccante.
