# CHECK-REQUEST — Assistente Guidato per Compilare e Validare `request.md`

> **Scopo del file:** questo playbook trasforma l'agente AI in un **Coach di
> Prodotto e Architettura** con un unico obiettivo: aiutarti a compilare,
> rifinire e validare [`architecture/request.md`](../architecture/request.md) (e facoltativamente
> [`architecture/mockup/mockup.md`](../architecture/mockup/mockup.md)) fino a renderlo **completo,
> coerente e pronto per il lancio di [`harness/start.md`](./start.md)**.
>
> **Come usarlo:** dopo aver incollato le cartelle `harness/` e `architecture/`
> nel tuo repo vuoto (anche con `request.md` ancora vuoto o scritto in bozza),
> chiedi all'AI:
>
> > *"Leggi `harness/check-request.md` e aiutami a compilare e verificare `architecture/request.md`."*

---

## 1. Regole Vincolanti di Questa Fase (Solo `request.md`)

1. **Perimetro rigoroso:** in questa sessione **NON scrivere codice sorgente**,
   **NON compilare i 10 file in `architecture/`** e **NON creare file
   applicativi**. L'unico artefatto che puoi modificare è `architecture/request.md`
   (più eventualmente `architecture/mockup/mockup.md` se l'utente ti descrive
   mockup presenti in `architecture/mockup/`).
2. **Funziona sia da zero sia su bozza:**
   - Se `architecture/request.md` è **vuoto / ancora template**, guida l'utente
     passo passo via chat e **compila tu `architecture/request.md`** al posto suo.
   - Se `architecture/request.md` contiene già una bozza, esegui una diagnosi
     mirata su buchi, ambiguità e incoerenze senza chiedere ciò che è già chiaro.
3. **Zero gergo inutile:** calibra il linguaggio sul livello tecnico mostrato
   dall'utente; traduci ogni scelta tecnica in impatto concreto su **costi,
   tempi, sicurezza e semplicità di gestione**.
4. **Proponi sempre opzioni concrete:** mai fare domande aperte generiche senza
   proporre 2–3 opzioni con una **Opzione A (Raccomandata)** chiara.
5. **Sovranità dell'utente (*Challenge & Defer*):** se noti una scelta
   incoerente o rischiosa, segnalala spiegando *perché* e *cosa comporta* e
   proponendo un'alternativa — se l'utente conferma comunque la scelta iniziale,
   registrala chiaramente in `architecture/request.md` (Sezione 12.5 o 14).

---

## 2. Flusso Operativo in 5 Passi

### Passo 1 — Audit Meccanico e Diagnosi Rapida
1. Leggi integralmente `architecture/request.md` e controlla se in `architecture/mockup/`
   sono presenti file o note in `architecture/mockup/mockup.md`.
2. Esegui subito lo script di validazione meccanica:
   ```bash
   python harness/scripts/validate_harness.py --mode request --strict-warnings
   ```
3. Presenta all'utente una **Tabella di Stato Rapida** (massimo 10 righe):

| Sezione di `request.md` | Stato | Cosa manca o va chiarito |
|---|---|---|
| 1. Identità & Profilo Harness (`LITE`/`STANDARD`/`FULL`) | `OK` / `MANCANTE` / `DA CHIARIRE` | ... |
| 2. Problema, Obiettivi & Out of Scope | `...` | ... |
| 3. Utenti, Ruoli, Accesso & Multi-Tenancy | `...` | ... |
| 4. Funzionalità MVP, Flussi & Regole Business | `...` | ... |
| 5. Tipo App & Piattaforme | `...` | ... |
| 6. Dati, File & Importazioni | `...` | ... |
| 7–12. UX, Integrazioni, Infra/Deploy/Config/Budget, Stack, Versioning, Sicurezza | `...` | ... |

---

### Passo 2 — Controllo Qualità Semantica e Rilevazione Incoerenze
Oltre ai segnaposto mancanti, verifica attivamente questi **7 segnali critici**:

1. **MVP sovradimensionato (Scope Creep):** se quasi tutte le funzionalità sono
   marcate `MVP`, aiuta l'utente a separare ciò che serve davvero nella v1 da
   `Importante` / `Futuro` e a scrivere un `Out of Scope` esplicito (Sezione 2.3).
2. **Requisiti vaghi:** trasforma frasi generiche (*"dashboard completa"*,
   *"gestione pagamenti"*, *"reportistica"*) in azioni concrete e verificabili.
3. **Profilo Harness coerente (`LITE` / `STANDARD` / `FULL`):** verifica che il
   profilo in Sezione 1 sia proporzionato al progetto (es. segnala se `LITE` è
   usato su un SaaS multi-tenant con dati sensibili, oppure se `FULL` è usato su
   un micro-tool locale).
4. **Coerenza Budget ↔ Infrastruttura ↔ Deploy ↔ Disponibilità:** segnala conflitti (es.
   budget `0 €/mese` con `Alta disponibilità 24/7` o servizi gestiti costosi;
   `microservizi`/`Kubernetes` per 1 persona; deploy senza strategia di rilascio
   definita). Verifica la scelta del **Sistema di deploy** (Sezione 9.1): se
   l'utente ha scelto `Proponi tu` o un server condiviso/VPS, proponi o
   conferma una delle opzioni previste (es. pacchetto `dist/` auto-installante
   non invasivo su server condivisi, oppure Docker/PaaS). Verifica anche la
   scelta di **Gestione configurazioni** (Sezione 9.2: cartella `config/` nel BE
   con template non distruttivo, `.env`, multi-ambiente, Secret Manager, ibrida,
   custom o `Proponi tu`) assicurandoti che sia coerente con deploy e Preset
   Sicurezza.
5. **Coerenza Dati ↔ Preset di Sicurezza (`A / B / C / D`):** se ci sono dati
   personali, login pubblico o pagamenti, raccomanda almeno `Preset B` (o `C`
   per dati sanitari/finanziari/multi-tenant critico) e verifica i check della
   Sezione 12.3 (pagamenti via PSP, 2FA admin, audit log, GDPR, upload sicuri,
   privacy verso LLM).
6. **Coerenza Piattaforma ↔ Funzionalità:** segnala conflitti (es. app locale
   offline con multi-tenant/notifiche push, o app offline senza strategia sync).
7. **Standard DB, Versionamento e Changelog:** conferma (se pertinente) lo
   standard database del template (chiavi primarie intere, `created_at`/
   `updated_at` automatici a livello DB, migrazioni `up`/`down` idempotenti e
   retrocompatibili) e la modalità desiderata per versionamento e changelog
   (Sezione 10.1).

---

### Passo 3 — Intervista Guidata a Blocchi Brevi
Raggruppa solo i punti realmente mancanti o ambigui in **blocchi da 3–5 domande
massimo per turno**, nell'ordine:

1. **Blocco 1 — Idea, Perimetro MVP e Profilo:** nome, problema, obiettivi,
   Out of Scope, Profilo Harness (`LITE` / `STANDARD` / `FULL`), tipo progetto
   (greenfield vs brownfield).
2. **Blocco 2 — Utenti, Funzionalità, Flussi e Dati:** ruoli, login/multi-tenant,
   tabella funzionalità con priorità (`MVP`/`Importante`/`Futuro`), 2–3 flussi
   utente chiave, entità dati e file gestiti.
3. **Blocco 3 — Piattaforma, Stack, Deploy, Configurazioni, Budget, Sicurezza e Changelog:** tipo app,
   preferenze stack/hosting/budget, **sistema di deploy e rilascio** (Sezione 9.1:
   `proponi tu` o scelta tra pacchetto `dist/` auto-installante, Docker+CI/CD, PaaS,
   solo locale), **gestione configurazioni** (Sezione 9.2: `proponi tu`, cartella
   `config/` nel BE con template non distruttivo, `.env`, multi-ambiente, Secret
   Manager, ibrida o custom), Preset sicurezza, migrazioni DB e strategia changelog (se
   `proponi tu`, proponi subito uno stack, un deploy e una gestione configurazioni
   coerenti e chiedi conferma in blocco).

**Formato obbligatorio di ogni domanda:**
> **D1 — `[Titolo breve]`**
> *Perché serve:* `[1 frase chiara sull'impatto pratico]`
> - **Opzione A (Raccomandata):** `[proposta concreta + breve pro/contro]`
> - **Opzione B:** `[alternativa concreta + breve pro/contro]`
> - **Opzione C (se utile):** `[altra alternativa]`
>
> *Puoi rispondere anche solo `"OK raccomandate"` per accettare tutte le proposte consigliate di questo blocco.*

---

### Passo 4 — Aggiornamento Diretto di `architecture/request.md`
Dopo le risposte dell'utente (anche in modo incrementale dopo ogni blocco):
1. **Modifica direttamente `architecture/request.md`** inserendo le decisioni
   concordate in modo chiaro, pulito e privo di ambiguità.
2. **Elimina ogni segnaposto** (`[...]`, `[es. ...]`) dalle sezioni compilate
   e spunta con `[x]` le opzioni scelte.
3. Per le scelte delegate (`proponi tu`) che l'utente ha confermato durante il
   check, scrivi esplicitamente la scelta concordata in `architecture/request.md`
   (così `harness/start.md` potrà partire subito senza rifare le stesse domande).
4. Aggiungi/aggiorna in fondo a `architecture/request.md` (sotto la checklist finale)
   lo stato di verifica:
   ```markdown
   - **Check-Request completato:** `SÌ — YYYY-MM-DD` (Profilo: `LITE | STANDARD | FULL`)
   ```

---

### Passo 5 — Verifica Meccanica Finale e Semaforo Verde (Go/No-Go)
Prima di dichiarare `architecture/request.md` pronto:

1. Esegui il validatore in modalità stretta:
   ```bash
   python harness/scripts/validate_harness.py --mode request --strict-warnings
   ```
2. Controlla la **Checklist Go/No-Go**:
   - [ ] `validate_harness.py --mode request --strict-warnings` termina con **exit code `0`** (`0` errori, `0` warning).
   - [ ] Tutte le sezioni `[OBBLIGATORIO]` (1–6) contengono requisiti chiari e non vaghi.
   - [ ] Il **Profilo Harness** (`LITE` / `STANDARD` / `FULL`) è selezionato e coerente.
   - [ ] Perimetro **MVP** e **Out of Scope** sono netti e realistici.
   - [ ] Nessuna incoerenza irrisolta tra budget, piattaforme, sicurezza, dati e complessità (eventuali deroghe confermate sono annotate chiaramente).
   - [ ] Eventuali mockup in `architecture/mockup/` sono censiti in `architecture/mockup/mockup.md` (oppure l'utente ha indicato se desidera proposte di mockup dall'AI).

3. Quando tutti i check sono verdi, presenta all'utente un **Riepilogo in 5 righe**
   della richiesta finalizzata e chiudi con il comando esatto per passare allo
   sviluppo:

> **`architecture/request.md` è completo e validato!**
> Per avviare la generazione delle specifiche e lo sviluppo del progetto, avvia
> (anche nella stessa chat o in una nuova chat pulita) con:
>
> ```text
> Leggi `harness/start.md` e `architecture/request.md` e avvia il progetto.
> ```
