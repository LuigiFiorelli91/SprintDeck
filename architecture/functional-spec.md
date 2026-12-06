# FUNCTIONAL SPEC — Specifica Funzionale e di Dominio

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `request.md`

> **Scopo:** tradurre la richiesta in linguaggio naturale (`request.md`) in
> requisiti funzionali formali, non ambigui e verificabili. Definisce il
> linguaggio di dominio (glossario), gli attori, le user stories con criteri di
> accettazione, i flussi critici, le macchine a stati, le regole di business e
> i requisiti non funzionali quantificati.
>
> **Istruzioni per l'AI:** compila questo documento **per primo** dopo
> l'intervista con l'utente. Ogni termine di dominio usato qui deve essere
> mantenuto identico in `database-schema.md`, `api-spec.md`, backend e frontend.
> Sostituisci tutti i `[...]` e rimuovi gli esempi. Per sezioni non pertinenti,
> scrivi `Non applicabile — [motivo]`.

---

## 1. Sintesi del prodotto e perimetro

- **Nome progetto:** [...]
- **Visione e obiettivo primario:** [...]
- **Metriche di successo (KPI):** [...]

### 1.1 Perimetro MVP (In Scope — v1)
Elenco puntuale di ciò che DEVE essere rilasciato nella prima versione:
- [...]

### 1.2 Fuori perimetro (Out of Scope — esplicitamente escluso dalla v1)
Elenco di funzionalità escluse per evitare ambiguità e scope creep:
- [...]

### 1.3 Evoluzioni future pianificate (Post-MVP)
Funzionalità non implementate subito ma da tenere in considerazione nell'architettura:
- [...]

---

## 2. Glossario di dominio (Ubiquitous Language)

Definire i termini chiave del dominio e il corrispondente nome tecnico usato in
codice, database e API per evitare sinonimi ambigui.

| Termine di business | Definizione precisa | Identificatore tecnico (DB/API/Codice) |
|---|---|---|
| `[es. Prenotazione]` | `[Appuntamento confermato tra un paziente e un medico in uno slot]` | `[appointment]` |
| `[...]` | `[...]` | `[...]` |

---

## 3. Attori, Personas e Ruoli

Elenco completo dei ruoli (coerente con la matrice autorizzazioni di `security.md`):

| ID Ruolo | Nome ruolo | Descrizione e contesto d'uso | Autenticazione | Scope dati (es. propri / tenant / globale) |
|---|---|---|---|---|
| `ROLE_...` | `[...]` | `[...]` | `[Sì / No]` | `[...]` |

---

## 4. Catalogo Requisiti Funzionali e User Stories

Organizzare per modulo/epica. Ogni requisito ha un ID univoco (`FR-001`,
`FR-002`, ...) usato come riferimento in `api-spec.md`, `implementation-plan.md`
e nei test.

### 4.1 Modulo: `[Nome Modulo, es. Gestione Utenti / Catalogo / Ordini]`

#### `FR-001` — `[Titolo requisito]`
- **Priorità:** `[MVP | P1 | P2]`
- **Attore/i:** `[Ruolo]`
- **User Story:** Come `[ruolo]`, voglio `[azione]` in modo da `[valore/obiettivo]`.
- **Precondizioni:** [...]
- **Criteri di accettazione (verificabili):**
  - **Dato** `[stato iniziale]` **Quando** `[azione utente/sistema]` **Allora** `[risultato atteso]`.
  - **Dato** `[caso errore/limite]` **Quando** `[azione]` **Allora** `[comportamento errore atteso]`.
- **Regole di validazione e limiti:** [...]
- **Edge case noti:** [...]

*(Replicare la struttura `FR-XXX` per ogni funzionalità MVP e P1.)*

---

## 5. Flussi Critici End-to-End

Documentare i 2–5 flussi principali con diagrammi Mermaid (sequence o
flowchart) includendo i rami di errore e le interazioni tra attori, sistema e
servizi esterni.

### 5.1 Flusso: `[Nome flusso critico]`

```mermaid
sequenceDiagram
    actor Utente
    participant Client
    participant Backend
    participant DB
    Utente->>Client: [...]
    Client->>Backend: [...]
    Backend->>DB: [...]
    DB-->>Backend: [...]
    Backend-->>Client: [...]
    Client-->>Utente: [...]
```

- **Percorso principale (Happy Path):** [...]
- **Percorsi alternativi e gestione errori (Failure Modes):** [...]

---

## 6. Regole di Business e Macchine a Stati

### 6.1 Regole di business vincolanti
Elenco numerato di invarianti, formule di calcolo, scadenze, vincoli di dominio
che il sistema deve garantire sempre (lato server/core).

| ID | Regola | Entità coinvolte | Eccezioni / Comportamento in violazione |
|---|---|---|---|
| `BR-001` | `[es. Un ordine pagato non può essere modificato, solo rimborsato]` | `[orders]` | `[Restituisce 409 CONFLICT — ORDER_ALREADY_PAID]` |
| `BR-002` | `[...]` | `[...]` | `[...]` |

### 6.2 Macchine a stati delle entità critiche
Per ogni entità con ciclo di vita (es. `Order`, `Booking`, `Subscription`,
`Document`), esplicitare stati e transizioni consentite.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Submitted : submit()
    Submitted --> Approved : approve()
    Submitted --> Rejected : reject()
    Approved --> [*]
```

| Entità | Stato iniziale | Stato destinazione | Evento / Trigger | Chi può eseguirla | Effetti collaterali (notifiche, audit, job) |
|---|---|---|---|---|---|
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 7. Notifiche, Comunicazioni ed Eventi di Dominio

Censire tutte le comunicazioni inviate agli utenti o ad altri sistemi.

| Evento trigger | Destinatario | Canale (Email / In-App / Push / SMS / Webhook) | Contenuto chiave / Template | Sincrono o Asincrono |
|---|---|---|---|---|
| `[es. Utente registrato]` | `[Nuovo utente]` | `[Email]` | `[Link verifica email valido 24h]` | `[Asincrono]` |
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

---

## 8. Requisiti Non Funzionali Quantificati (NFR)

Tradurre le indicazioni di `request.md` in obiettivi concreti e misurabili:

| Categoria | Requisito / Target misurabile | Note / Impatto architetturale |
|---|---|---|
| **Scala & Volumi** | `[es. 500 utenti attivi/mese, max 30 req/s di picco, 100k record/anno]` | `[...]` |
| **Performance** | `[es. API p95 < 300ms, LCP web < 2.5s]` | `[...]` |
| **Disponibilità (SLA)** | `[es. 99.5% — max ~3.6h downtime/mese]` | `[...]` |
| **Integrità / Consistenza** | `[es. consistenza forte su pagamenti/prenotazioni; eventual su analytics]` | `[...]` |
| **Localizzazione (i18n/l10n)** | `[es. IT default, timezone Europe/Rome in UI, UTC nel DB, valuta EUR]` | `[...]` |
| **Accessibilità** | `[es. WCAG 2.1 AA]` | `[...]` |
| **Compatibilità** | `[es. ultimi 2 major Chrome/Safari/Firefox/Edge, iOS 16+, Android 12+]` | `[...]` |
| **Retention dati** | `[es. log 90gg, account eliminati anonimizzati dopo 30gg]` | `[...]` |

---

## 9. Questioni Aperte

> Elencare eventuali dubbi residui da chiarire con l'utente. Prima dello stato
> `APPROVATO` questa sezione deve essere vuota o contenere solo temi differiti
> post-MVP.

- [ ] [...]
