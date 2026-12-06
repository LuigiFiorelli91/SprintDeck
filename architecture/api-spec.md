# API SPEC — Contratti di Interfaccia, Eventi e Integrazioni

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO | NON APPLICABILE]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `functional-spec.md`, `database-schema.md`, `security.md`

> **Scopo:** definire in modo univoco tutti i contratti di comunicazione
> dell'applicazione: API HTTP (REST/GraphQL/RPC), eventi real-time
> (WebSocket/SSE), webhook, comandi CLI (se applicazione da terminale) o IPC
> (se applicazione desktop). È il contratto vincolante tra backend, frontend e
> client esterni.
>
> **Istruzioni per l'AI:**
> - Assicurati che **ogni requisito MVP (`FR-XXX`)** di `functional-spec.md`
>   abbia i relativi endpoint/operazioni/comandi definiti qui.
> - Ogni nome di campo deve essere coerente con `database-schema.md` e
>   `architecture-frontend.md`.
> - Ogni operazione deve dichiarare esplicitamente autenticazione e ruoli
>   ammessi in coerenza con `security.md`.
> - Per applicazioni CLI, usa la Sezione 6 per documentare tutti i comandi,
>   argomenti, flag, formati output ed exit code, marcando `Non applicabile` le
>   sezioni HTTP.

---

## 1. Panoramica e Protocolli

- **Stile / Protocolli adottati:** `[REST JSON | GraphQL | tRPC | gRPC | WebSocket | SSE | CLI | IPC]`
- **Base URL (per ambiente):**
  - Locale: `[es. http://localhost:8000/api/v1]`
  - Staging: `[...]`
  - Produzione: `[...]`
- **Strategia di versioning:** `[es. URI path /api/v1 | header | schema evolution]`
- **Content-Type & Encoding:** `[es. application/json; charset=utf-8, multipart/form-data per upload]`
- **Formato identificativi, date, orari e valute:**
  - Identificativi risorse: `[intero coerente con PK intere in database-schema.md; eventuale publicId/slug dove si vuole evitare enumerazione pubblica]`
  - Date/Timestamp: `[es. ISO 8601 UTC: 2026-11-27T14:30:00Z]`
  - Valute/Importi: `[es. intero in centesimi + codice ISO 4217, es. amountCents: 1990, currency: "EUR"]`
- **Naming payload JSON:** `[camelCase | snake_case]` (deve essere unico e coerente ovunque)
- **Documentazione generata automaticamente:** `[es. OpenAPI 3.1 / Swagger UI su /docs in dev/staging, disabilitata in prod]`

---

## 2. Convenzioni Trasversali

### 2.1 Header standard
| Header | Direzione | Obbligatorio | Descrizione |
|---|---|---|---|
| `Authorization` | Request | Condizionale | `[es. Bearer <JWT> oppure Cookie HttpOnly — coerente con security.md]` |
| `X-Request-Id` | Request/Response | Sì (generato se assente) | UUID per correlazione log e tracing |
| `Idempotency-Key` | Request | Su POST/pagamenti critici | Prevenzione doppie esecuzioni su retry |
| `[X-Tenant-Id / ...]` | `[...]` | `[...]` | `[...]` |

### 2.2 Formato risposta standard (Successo)
```json
{
  "data": {},
  "meta": {
    "requestId": "uuid"
  }
}
```

### 2.3 Paginazione, filtri e ordinamento
- **Strategia di paginazione:** `[cursor-based | offset/page-based]` — motivazione: [...]
- **Parametri standard:** `[es. ?page=1&pageSize=20&sort=-createdAt&filter[status]=active&q=search]`
- **Limite massimo `pageSize`:** `[es. default 20, max 100]`
- **Struttura risposta paginata:**
```json
{
  "data": [],
  "meta": {
    "page": 1,
    "pageSize": 20,
    "totalItems": 142,
    "totalPages": 8,
    "hasNext": true
  }
}
```

### 2.4 Formato risposta standard (Errore — RFC 9457 / Problem Details o envelope uniforme)
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Uno o più campi non sono validi.",
    "details": [
      { "field": "email", "reason": "Formato email non valido" }
    ],
    "requestId": "uuid"
  }
}
```

### 2.5 Catalogo codici errore applicativi
| HTTP Status | Error Code | Significato | Azione attesa lato client |
|---|---|---|---|
| `400` | `BAD_REQUEST` | Richiesta malformata | Mostra errore generico / log client |
| `401` | `UNAUTHORIZED` | Token assente, invalido o scaduto | Tenta refresh o reindirizza a login |
| `403` | `FORBIDDEN` | Utente autenticato senza permessi | Mostra messaggio accesso negato |
| `404` | `RESOURCE_NOT_FOUND` | Risorsa inesistente (o non visibile al tenant) | Mostra stato "non trovato" |
| `409` | `CONFLICT` | Violazione unicità o transizione di stato non valida | Mostra messaggio contestuale |
| `422` | `VALIDATION_ERROR` | Errore di validazione campi | Evidenzia errori nei campi form |
| `429` | `RATE_LIMIT_EXCEEDED` | Troppe richieste (header `Retry-After`) | Attende e informa l'utente |
| `500` | `INTERNAL_ERROR` | Errore server inatteso (mai esporre stacktrace) | Mostra errore con `requestId` per supporto |
| `[...]` | `[DOMAIN_SPECIFIC_CODE]` | `[...]` | `[...]` |

---

## 3. Catalogo Endpoint / Operazioni

> Raggruppare per risorsa/dominio. Ogni endpoint deve essere tracciato al
> requisito `FR-XXX` di `functional-spec.md`.

### 3.1 Risorsa: `[es. Auth & Sessione / Users / Orders]`

#### Riepilogo rapido
| Metodo | Path | Sommario | Auth / Ruoli | Requisito | Rate Limit |
|---|---|---|---|---|---|
| `GET` | `/api/v1/...` | `[...]` | `[Public / ROLE_...]` | `FR-001` | `[es. 60/min]` |
| `POST` | `/api/v1/...` | `[...]` | `[ROLE_...]` | `FR-002` | `[es. 20/min]` |

#### Dettaglio contratti chiave

##### `[POST /api/v1/<risorsa>]` — `[Titolo operazione]`
- **Auth & Permessi:** `[es. Autenticato; ruoli: ROLE_USER, ROLE_ADMIN; ownership check]`
- **Path / Query Params:** `[...]`
- **Request Body (con regole di validazione):**
```json
{
  "campo": "valore"
}
```
  - `campo`: `[tipo, obbligatorio/opzionale, min/max, regex/enum]`
- **Response `201 Created`:**
```json
{
  "data": {
    "id": 1042,
    "campo": "valore",
    "createdAt": "2026-11-27T14:30:00Z",
    "updatedAt": "2026-11-27T14:30:00Z"
  }
}
```
- **Errori specifici:** `400`, `401`, `403`, `409 (DUPLICATE_...)`, `422`.
- **Effetti collaterali:** `[es. emette evento, invia email asincrona, registra audit log]`

*(Replicare per ogni risorsa e operazione critica dell'applicazione.)*

---

## 4. Health Check e Endpoint Operativi

| Metodo | Path | Auth | Scopo | Risposta attesa |
|---|---|---|---|---|
| `GET` | `/health/live` | Pubblico (interno) | Liveness probe + versione app corrente | `200 {"status":"ok","version":"0.1.0"}` |
| `GET` | `/health/ready` | Pubblico (interno) | Readiness probe (DB/cache raggiungibili) | `200 {"status":"ready","version":"0.1.0","checks":{...}}` o `503` |
| `GET` | `/api/v1/changelog` | `[Pubblico / Autenticato / Non applicabile]` | Espone il changelog strutturato (solo se scelto dall'utente) | `200 {"data":[{"version":"...","date":"...","title":"...","changes":[...]}]}` |
| `GET` | `/metrics` | Solo rete interna / token | Metriche Prometheus/OpenTelemetry (se applicabile) | `[...]` |

---

## 5. Eventi Real-Time e Webhook

> Se non previsti, indicare `Non applicabile — [motivo]`.

### 5.1 Canali Real-Time (WebSocket / SSE)
- **Endpoint connessione e autenticazione:** [...]
- **Heartbeat / Reconnection policy:** [...]

| Direzione (Client→Server / Server→Client) | Nome Evento | Payload JSON | Autorizzazione canale |
|---|---|---|---|
| `[...]` | `[...]` | `[...]` | `[...]` |

### 5.2 Webhook in ingresso (da servizi terzi, es. Stripe, GitHub)
| Provider | Endpoint locale | Verifica firma crittografica | Eventi gestiti | Idempotenza |
|---|---|---|---|---|
| `[...]` | `[POST /api/v1/webhooks/...]` | `[es. HMAC-SHA256 header ...]` | `[...]` | `[tabella webhook_events per event_id]` |

### 5.3 Webhook in uscita (verso sistemi esterni)
- **Eventi emessi, firma payload, politica di retry con backoff esponenziale e DLQ:** [...]

---

## 6. Interfaccia CLI / Bot / IPC (se applicabile)

> Compilare se l'applicazione espone comandi da terminale, comandi bot o IPC
> desktop. Altrimenti scrivere `Non applicabile — applicazione esclusivamente HTTP/Web`.

| Comando | Argomenti e Flag | Input / Output (stdout, JSON, file) | Exit Codes | Requisito |
|---|---|---|---|---|
| `[es. myapp sync]` | `[--dry-run, --config <path>]` | `[...]` | `[0 ok, 1 errore generico, 2 uso errato]` | `[FR-XXX]` |

---

## 7. Contratti con Servizi Esterni (Outbound APIs)

| Servizio esterno | Scopo | Tipo integrazione (SDK / REST) | Timeout & Retry | Fallback in caso di indisponibilità |
|---|---|---|---|---|
| `[es. Resend]` | `[Invio email transazionali]` | `[SDK ufficiale]` | `[5s, 3 retry via coda]` | `[Accodamento + alert]` |
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 8. Questioni Aperte

- [ ] [...]
