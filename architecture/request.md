# REQUEST — Richiesta applicazione (Input Utente)

> **Benvenuto!** Compila questo file descrivendo l'applicazione che vuoi realizzare.
>
> **Come compilarlo al meglio:**
> - **Non serve essere tecnici:** scrivi in italiano semplice cosa deve fare l'app, chi la userà e quali risultati vuoi ottenere.
> - **Legenda dei tag:**
>   - `[OBBLIGATORIO]` → Compila sempre queste sezioni: senza questi dettagli l'AI non può partire.
>   - `[CONSIGLIATO]` → Più dettagli fornisci, meno domande dovrà farti l'AI. Se non sai cosa scrivere, scrivi `proponi tu`.
>   - `[FACOLTATIVO]` → Compila solo se hai già vincoli, riferimenti o preferenze; altrimenti lascia `proponi tu` o `nessuno`.
> - **Sostituisci i segnaposto `[...]`** con il tuo testo reale e seleziona le caselle pertinenti mettendo una `x` tra parentesi (es. `- [x] Web`).
> - **Scelte guidate e coerenza:** nei riquadri `> Consiglio:` trovi indicazioni pratiche per evitare scelte incoerenti o troppo costose. Se durante l'intervista l'AI rileva una possibile incoerenza tra le tue risposte, ti spiegherà **perché** e **cosa comporta** proponendoti un'alternativa — **la decisione finale resta sempre tua**.
> - Gli esempi nei riquadri `> Esempio:` servono solo come guida: puoi lasciarli o rimuoverli.
>
> **Suggerimento rapido:** non serve compilarlo perfettamente al primo colpo!
> Scrivi anche solo una bozza (oppure lascialo vuoto) e poi avvia l'assistente
> guidato: *"Leggi `harness/check-request.md` e aiutami a completare
> `architecture/request.md`."* Quando il check è verde, lancia `harness/start.md`.
>
> **Nota per l'AI:** questo file è la fonte di verità iniziale (vedi `harness/check-request.md` e `harness/start.md`). Prima di procedere, verifica con `python harness/scripts/validate_harness.py --mode request` che tutte le sezioni `[OBBLIGATORIO]` siano compilate con contenuto reale. Per le sezioni marcate `proponi tu` o incomplete, formula proposte sensate con pro/contro durante la fase di intervista. Se rilevi scelte incoerenti o rischiose, segnala chiaramente motivazioni e conseguenze e chiedi conferma prima di applicarle.

---

## 1. Identità del progetto `[OBBLIGATORIO]`

- **Nome del progetto (anche provvisorio):** `SprintDeck` (con sottotitolo sempre presente che includa **"Planning Poker"**, es. *SprintDeck — Planning Poker Online*, per coerenza SEO e immediata comprensione)
- **Riassunto in una frase (elevator pitch):** Web app SPA multilingua per gestire sessioni live di Planning Poker (in modalità semplificata o multi-turno completa) senza registrazione per i partecipanti, completa di statistiche automatiche, guida integrata, export risultati, pagina contatti e dashboard amministrativa.
- **Tipo di iniziativa:**
  - [x] Nuovo progetto da zero (greenfield)
  - [ ] Evoluzione / riscrittura di un sistema esistente *(attiva la Fase 0 — Discovery Brownfield in `harness/start.md`; specifica eventuali dettagli sotto)*
  - [ ] Prototipo / Proof of Concept (PoC)
  - [x] Prodotto destinato alla produzione (MVP → evoluzione continua)
- **Profilo Harness desiderato** *(livello di profondità delle specifiche e dei gate di verifica)*:
  - [ ] **LITE** — PoC, script, CLI o micro-tool locale (compila solo `functional-spec`, `coding-standards` e `implementation-plan`, 1–3 milestone)
  - [x] **STANDARD** *(Raccomandato per MVP, Web App, Mobile, API, SaaS)* — set completo dei documenti applicabili, Preset Sicurezza B, review pre-rilascio
  - [ ] **FULL** — Progetti Enterprise, dati sensibili o mission-critical (specifiche complete, Preset Sicurezza C, Review indipendente obbligatoria su ogni milestone)
  - [ ] **Proponi tu** in base al progetto descritto

> *Consiglio:* scegli **LITE** per piccoli strumenti interni o esperimenti rapidi; **STANDARD** nella maggior parte dei prodotti reali; **FULL** quando tratti dati sanitari/finanziari, multi-tenancy complesso o requisiti di compliance severi.

> *Esempio:* Nome: `BookFlow` — *"Una web app per piccoli studi medici che permette ai pazienti di prenotare visite online e allo staff di gestire calendario, promemoria e referti."* — Prodotto destinato alla produzione.

---

## 2. Problema, scopo e obiettivi `[OBBLIGATORIO]`

### 2.1 Quale problema risolve e perché serve?
Descrivi la situazione attuale, cosa oggi non funziona o fa perdere tempo, e quale valore porta questa applicazione.

L'applicativo sarà una SPA per la gestione live del planning poker, l'idea è che quando un utente si collega alla pagina principale del sito veda un pulsante per creare una nuova sessione, sotto possa leggere alcune informazioni su cosa sia il planning poker, come funziona e come sia gestito dal sito. 
Quando l'utente crea una sessione viene generato un guid che sarà il token di accesso alla sessione e nella local storage verrà creato un ulteriore token che collegherà l'utente. Da questo momento ogni api inviata al backend conterrà il token della sessione e il token dell'utente.
L'utente che ha creato la sessione sarà lo "scrum master" o moderatore.
Lo scrum master condividerà il link (sarà presente un pulsante per copiare l'indirizzo) e lo potrà dare agli altri utenti, chi accederà al link otterrà un token utente automatico e avrà accesso come "Partecipante" (trova un nome adatto al ruolo).
Il moderatore/scrum master, appena generata la sessione potrà scegliere un titolo per la sessione e una descrizione, dopo potrà scegliere un sistema di voto (fibonacci (default), potenze di 2, incrementale ecc., inserisci tutto quello che ha senso per il planning poker e fai in modo che il moderatore possa anche decidere i limiti, quindi attivare o meno lo 0, dare il valore massimo inserendo un default modificabile e definire se il ? sia disponibile), dopo potrà far partire la sessione.
Salva le ultime impostazioni nel local storage in modo che ci siano di nuovo la volta successiva, metti un pulsante per resettare al default.
Una volta partita la sessione, gli utenti potranno accedere e, una volta fatto l'accesso potranno scegliere il proprio nome.
Dopo, gli utenti potranno votare (tutti possono votare).
Tutti gli utenti vedono sulla destra la lista degli utenti connessi (i loro nomi).
Quando un utente vota, tutti vedono nella lista a destra che l'utente ha votato (mettiamo una spunta o un testo), mentre al centro dello schermo vediamo la carta coperta dell'utente. Quando tutti hanno votato oppure il moderatore preme il pulsante di "gira carte" gli utenti non possono più votare e vengono mostrate tutte le carte.
Il sistema calcola e mostra a tutti in automatico la media aritmetica, il valore nel sistema più vicino, la moda ed eventualmente da dei consigli su comoe agire.
I consigli devono essere discreti, nel senso che sono solo consigli e che comunque il moderatore continua a decidere cosa fare.
In qualsiasi momento il moderatore ha dei pulsanti per: resettare il turno, girare le carte, bannare gli utenti.
Vorrei che nel sito sia sempre presente una guida completa al planning poker, possiamo farla chiusa e apribile o con modale in modo che in ogni momento sia possibile leggerla. La guida deve essere completa sul planning poker, spiegare i passaggi e enfatizzare il fatto che se ci sono valori discordanti è utile discuterne e rivotare (il voto scelto per media non è un bene).
Vorrei che il sito abbia uno stile professionale ma delle immagini carini e una grafica carina, le immagini delle carte dovrebbero essere generate in webp e adatte allo stile, aggiungiamo il valore della carta (che deve essere ben visibile) con CSS mentre l'immagine in sè deve essere una webp.
Per la sincronizzazione vorrei che per ora ci sia un polling con delle richieste da FE a BE, ogni tot secondi (3 secondi di default, configurabile da configurazioni) il FE chiede al BE lo stato e il BE manda ogni volta tutto lo stato (Titolo, descrizione, voti, utenti attivi e il loro stato ecc.0).
Quando un utente chiama il backend per l'aggiornamento viene aggiornata la riga del suo utente collegata alla sessione aggiornando l'ultima data di richiesta, se l'utente non fa la richiesta per più di 15 secondi viene considerato "offline".
La sessione scade dopo 60 giorni (configurabili, 60 è il default) dall''ultimo accesso.
I dati del token salvati in locale rimangono per 30 giorni, i dati di preferenze per 120 giorni. 
Deve essere presente una console di amministrazione con un utente amministratore cablato (password in configurazione autogenerata alla prima installazione) che deve poter vedere i dati e le statistiche del sito comprese le informazioni su tutte le sessioni, gli ingressi, l'uso e tutto quello che è utile da vedere. Il link alla dashboard deve essere presente in basso.

### 2.2 Obiettivi principali (cosa deve essere vero per considerare il progetto riuscito?)
Elenca 2–5 obiettivi concreti.

1. Permettere il planning poker
2. Far funzionare l'applicativo online e multiutente
3. Essere intuitiva e bella da vedere con un tocco professionale
4. Deve essere presente una pagina di contatti per permettere di inviare messaggi che verranno salvati nella dashboard e inviati a una mail configurata
5. Deve essere presente la Dashboard con le statistiche accessibile con utente admin
6. Ogni singolo valore inserito o inviato al backend deve essere pulito per evitare qualsiasi possibile problema di sicurezza sia per il database che per chi legge che per il backend o qualsiasi altra cosa.

### 2.3 Cosa NON deve fare l'applicazione (Fuori perimetro / Out of Scope) `[CONSIGLIATO]`
Indicare cosa **non** vuoi (almeno nella prima versione) evita complessità inutile e fraintendimenti.

- **Notifiche push** (previste per evoluzioni future, non presenti in v1).
- **WebSocket / SSE real-time** (in v1 la sincronizzazione avviene tramite polling HTTP configurabile).
- **Registrazione, login o storico personale per Moderatori e Partecipanti** (accesso solo tramite link di sessione + token locale; il login è riservato esclusivamente all'Amministratore).
- **Integrazioni con tool di project management o chat esterni** (es. Jira, Linear, Trello, Slack, Teams).
- **App mobile native** (iOS/Android negli store — in v1 è Web App desktop + mobile responsive).
- *(Nota: l'export CSV/JSON dei risultati della modalità Completa è invece **incluso in v1**).*

> *Esempio Out of Scope:* "Nella v1 non serve la fatturazione elettronica verso SDI, né un'app mobile nativa negli store."

---

## 3. Utenti target, ruoli e accesso `[OBBLIGATORIO]`

### 3.1 Chi userà l'applicazione?
Compila la tabella per ogni tipologia di utente/ruolo (aggiungi o rimuovi righe se necessario).

| Ruolo / Tipo utente | Chi è | Cosa può fare in sintesi | Deve fare login? |
|---|---|---|---|
| `Moderatore (Scrum Master)` | Creatore della sessione di Planning Poker | Configura e avvia la sessione (Semplificata o Completa), condivide il link, vota, gira le carte, resetta il turno, banna partecipanti; in modalità Completa crea/gestisce i turni, naviga avanti/indietro, accetta il voto finale ed esporta i risultati (CSV/JSON) | No (identificato da token sessione GUID + token utente in `localStorage`) |
| `Partecipante` *(EN: Participant, ES: Participante, FR: Participant)* | Giocatore che accede tramite link condiviso | Sceglie il proprio nome, visualizza la stanza e la lista partecipanti, vota con le carte del mazzo attivo, consulta risultati/statistiche, guida, changelog e pagina contatti | No (token utente generato automaticamente in `localStorage`) |
| `Amministratore` | Staff interno (utente admin unico cablato, password autogenerata alla prima installazione in configurazione) | Accede alla Dashboard Admin per consultare statistiche e dati su sessioni/ingressi/utilizzo, pulire vecchie sessioni scadute, leggere/gestire i messaggi ricevuti dalla pagina contatti e consultare l'audit log | Sì |

### 3.2 Come accedono gli utenti?
- [x] Nessun login richiesto per **Moderatore** e **Partecipante** (accesso diretto via link con GUID di sessione + token utente automatico salvato in `localStorage` per 30 giorni; ogni API invia entrambi i token)
- [ ] Registrazione autonoma aperta a tutti
- [x] Accesso riservato con login per il solo **Amministratore** (utente cablato con password sicura autogenerata alla prima installazione nel file di configurazione)
- [ ] Login aziendale / SSO (es. Google Workspace, Microsoft Entra ID, Okta)
- [ ] Social login (es. Google, Apple, GitHub)
- [ ] Altro / proponi tu: nessun altro metodo previsto

### 3.3 L'applicazione è multi-organizzazione / multi-tenant?
*(Es. più aziende/clienti usano la stessa app, ma ognuno deve vedere solo i propri dati)*
- [x] No, un'unica organizzazione / spazio condiviso
- [ ] Sì, ogni cliente/azienda/team ha il proprio spazio dati isolato (multi-tenant)
- [ ] Non so / proponi tu

---

## 4. Funzionalità principali e priorità `[OBBLIGATORIO]`

Elenca tutto ciò che l'applicazione deve fare, indicando la priorità:
- **MVP (Essenziale):** deve esserci subito nella prima versione.
- **Importante:** molto utile, da includere subito se veloce o nella fase 2.
- **Futuro:** bella idea ma non prioritaria ora.

| # | Area / Modulo | Descrizione della funzionalità | Chi la usa | Priorità |
|---|---|---|---|---|
| 1 | Home, SEO & Creazione Sessione | Landing page SEO-friendly (*SprintDeck — Planning Poker*) con pulsante "Crea nuova sessione" e spiegazione introduttiva; wizard di configurazione con scelta modalità (**Semplificata** vs **Completa**), titolo, descrizione, sistema di voto (5 mazzi: Fibonacci modificato default, Fibonacci classico, Potenze di 2, Sequenziale/Lineare, T-Shirt), toggle `0`, valore massimo modificabile, toggle `?` e carta pausa `☕`; salvataggio ultime impostazioni in `localStorage` (120 gg) e pulsante reset default | Moderatore, Tutti | MVP |
| 2 | Stanza Live & Votazione | Accesso via link condivisibile (con pulsante copia link) tramite GUID sessione + token utente (`localStorage` 30 gg); scelta nome; elenco partecipanti connessi a destra con stato online/offline (timeout 15s) e indicatore di voto; carte coperte al centro con grafica `.webp` professionale e valore sovrapposto via CSS; sincronizzazione tramite polling HTTP completo ogni 3s (configurabile) | Moderatore, Partecipante | MVP |
| 3 | Svelamento, Statistiche & Controlli Moderatore | Svelamento automatico quando tutti i partecipanti *online* hanno votato oppure manuale dal Moderatore ("Gira carte"); blocco voti a carte scoperte; calcolo automatico di media aritmetica, valore più vicino nella scala (per mazzi numerici), moda/distribuzione e consigli discreti non vincolanti in caso di dispersione; controlli Moderatore sempre disponibili: Gira carte, Resetta turno, Banna partecipante | Moderatore, Partecipante | MVP |
| 4 | Modalità Completa (Multi-turno) & Export | Pre-creazione dei turni con titolo/descrizione alla creazione e aggiunta di nuovi turni durante la sessione; navigazione avanti/indietro tra i turni (con possibilità di riaprire e rivotare un turno già chiuso); accettazione del voto finale del turno scegliendo qualsiasi carta del mazzo (pre-selezionata sul valore consigliato ma modificabile) con salvataggio di voti e risultato; export dell'intera sessione in **CSV** e **JSON** | Moderatore, Partecipante (export Moderatore) | MVP |
| 5 | Guida Planning Poker Integrata | Guida completa al Planning Poker sempre accessibile da qualsiasi schermata (modale o pannello apribile) con spiegazione dei passaggi e focus sull'importanza di discutere voti discordanti e rivotare invece di limitarsi alla media | Tutti | MVP |
| 6 | Esperienza UI, Multilingua & Changelog | Interfaccia professionale desktop + mobile responsive con tema Light/Dark selezionabile; supporto multilingua (IT, EN, ES, FR); pagina/modale Changelog integrata alimentata da `changelog.json` e indicazione della versione corrente | Tutti | MVP |
| 7 | Pagina Contatti | Form contatti pubblico con validazione/sanitizzazione rigorosa, salvataggio del messaggio nel database (visibile in Dashboard Admin) e invio automatico via email SMTP a un indirizzo configurato | Tutti | MVP |
| 8 | Dashboard Amministrazione | Accesso protetto con login dedicato (link nel footer); statistiche su sessioni, ingressi, utilizzo e trend; elenco e pulizia manuale/automatica delle sessioni scadute (default 60 gg dall'ultimo accesso, configurabile); consultazione/gestione messaggi della pagina contatti; visualizzazione Audit Log | Amministratore | MVP |
| 9 | Notifiche Push & Real-time Avanzato | Notifiche push web e passaggio/opzione WebSocket/SSE per aggiornamenti istantanei | Tutti | Futuro |

### 4.1 Flussi utente chiave (User Journeys) `[CONSIGLIATO]`
Racconta 2–4 scenari d'uso concreti passo dopo passo (dal punto di vista di chi usa l'app). Questo aiuta enormemente l'AI a capire come funzionano insieme le schermate e i dati.

- **Flusso 1 — Creazione e avvio sessione (Moderatore):**
  1. L'utente apre la home di `SprintDeck — Planning Poker`, legge eventualmente l'introduzione e clicca su **"Crea nuova sessione"**.
  2. Il sistema genera il GUID della sessione e il token utente (salvato in `localStorage` per 30 gg) associato al ruolo `Moderatore`.
  3. Il Moderatore sceglie modalità (**Semplificata** o **Completa**), inserisce titolo e descrizione, configura il mazzo (riproposto dalle preferenze salvate 120 gg in `localStorage`, con opzione *Reset default*) e — in modalità Completa — aggiunge opzionalmente i turni iniziali con le rispettive descrizioni.
  4. Avvia la sessione, copia il link tramite il pulsante dedicato e lo invia al team.
- **Flusso 2 — Partecipazione, votazione e svelamento (Partecipante + Moderatore):**
  1. Un Partecipante apre il link condiviso, riceve automaticamente un token utente (`localStorage` 30 gg) e inserisce il proprio nome.
  2. Nella stanza vede il turno attivo, la propria mano di carte `.webp` (con valore in CSS), il tavolo centrale e la lista partecipanti a destra (online/offline e spunta di chi ha votato), aggiornata via polling ogni 3s.
  3. Tutti (Moderatore incluso) scelgono una carta; al centro appaiono le carte coperte.
  4. Quando tutti i partecipanti *online* hanno votato — oppure quando il Moderatore clicca **"Gira carte"** — il voto si blocca, le carte vengono svelate e il sistema mostra media aritmetica, valore più vicino nella scala, moda e un consiglio discreto se i voti sono discordanti.
  5. Il Moderatore può resettare il turno per rivotare oppure, in modalità Completa, accettare un voto finale (pre-selezionato o scelto liberamente dal mazzo), passare al turno successivo/precedente, aggiungere nuovi turni ed esportare i risultati in CSV/JSON.
- **Flusso 3 — Contatto e gestione amministrativa (Utente + Amministratore):**
  1. Un visitatore apre la pagina Contatti dal footer, compila e invia il messaggio; il backend valida/sanitizza i dati, salva il messaggio in MariaDB e lo invia via SMTP all'indirizzo configurato.
  2. L'Amministratore accede alla Dashboard dal link in footer inserendo le credenziali configurate, consulta le statistiche di utilizzo/sessioni/ingressi, legge o elimina i messaggi ricevuti, verifica l'audit log e avvia la pulizia delle sessioni scadute.

### 4.2 Regole di business e casi particolari `[CONSIGLIATO]`
Ci sono calcoli specifici, stati/approvazioni, limiti o regole che l'app DEVE rispettare?

- **Token e persistenza client:** ogni chiamata API di stanza trasmette sia il `session_token` (GUID) sia lo `user_token`. Il `user_token` dura **30 giorni** in `localStorage`; le preferenze di creazione sessione durano **120 giorni** in `localStorage` (con pulsante *Reset default*).
- **Polling e stato online/offline:** il FE esegue polling dello stato completo ogni **3 secondi** (default configurabile in `config/`). Ogni richiesta aggiorna `last_seen_at` del partecipante; dopo **15 secondi** senza richieste l'utente passa a stato `offline`. Gli utenti `offline` restano visibili in lista ma **non bloccano** lo svelamento automatico delle carte.
- **Ban partecipante:** il Moderatore può bannare un partecipante in qualsiasi momento; il suo `user_token` viene marcato come bannato per quella sessione (non può rientrare né inviare voti) e l'eventuale voto sul turno aperto viene rimosso.
- **Mazzi di voto e statistiche:**
  - 5 mazzi predefiniti: **Fibonacci modificato (default)** (`0, 0.5, 1, 2, 3, 5, 8, 13, 20, 40, 100`), **Fibonacci classico** (`0, 1, 2, 3, 5, 8, 13, 21, 34, 55, 89`), **Potenze di 2** (`0, 1, 2, 4, 8, 16, 32, 64`), **Sequenziale/Lineare** (`0..10`), **T-Shirt** (`XS, S, M, L, XL, XXL`).
  - Configurabili: attivazione `0`, valore massimo della scala (con default modificabile), attivazione `?` e carta pausa `☕`.
  - I voti `?` e `☕` sono esclusi dal calcolo di media e valore più vicino, ma conteggiati e mostrati nel riepilogo; per le **T-Shirt** si calcolano solo moda/distribuzione e consigli (nessuna media numerica).
  - I consigli mostrati allo svelamento sono sempre **discreti e non vincolanti** (es. in caso di dispersione ≥ 2 step sulla scala, invitano a discutere gli estremi e rivotare invece di accettare passivamente la media).
- **Modalità Completa (multi-turno):** i turni possono essere creati in avvio o aggiunti in corsa; il Moderatore può navigare liberamente avanti/indietro, anche riaprendo un turno già accettato per rivotarlo; all'accettazione può confermare qualsiasi carta del mazzo come risultato finale salvato insieme ai voti del turno.
- **Scadenza sessioni:** una sessione scade dopo **60 giorni** (default configurabile) dall'ultimo accesso (`last_activity_at`).
- **Sicurezza input universale:** ogni campo inviato al BE (titoli, descrizioni, nomi utente, voti, form contatti, header/token) deve essere rigorosamente validato, normalizzato e sanitizzato lato server contro SQL injection, XSS (anche verso altri client FE), CSRF e payload malformati.

---

## 5. Tipo di applicazione, piattaforme e canali `[OBBLIGATORIO]`

Seleziona tutto ciò che l'applicazione deve includere:

- [x] **Web App desktop** (browser su PC/Mac)
- [x] **Web App responsive / mobile web** (browser su smartphone/tablet)
- [ ] **PWA** (installabile da browser, eventuale supporto offline/notifiche)
- [ ] **App Mobile nativa o cross-platform** (iOS / Android)
- [ ] **App Desktop** (Windows / macOS / Linux)
- [ ] **Solo API / Backend / Microservizio** (nessuna interfaccia grafica)
- [ ] **Strumento CLI / Script / Automazione da terminale**
- [ ] **Bot / Integrazione chat** (Telegram, Slack, WhatsApp, Discord, ecc.)
- [ ] **Estensione browser / Plugin**
- [ ] **Altro:** [...]

**Note su piattaforme o dispositivi specifici (es. uso su tablet in magazzino, funzionamento offline, browser aziendali datati):**
Desktop e mobile

---

## 6. Dati, file e contenuti gestiti `[OBBLIGATORIO]`

### 6.1 Quali informazioni principali gestisce l'app?
Elenca gli "oggetti" principali del tuo dominio e le informazioni più importanti di ciascuno.

> *Esempio:* "Pazienti (nome, codice fiscale, email, telefono), Medici (nome, specializzazione, disponibilità oraria), Prenotazioni (paziente, medico, data/ora, stato, note)."

- **Sessioni (`sessions`):** id intero, `session_token` (GUID univoco), modalità (`simplified` | `complete`), titolo, descrizione, configurazione mazzo (tipo scala, `allow_zero`, `max_value`, `allow_question`, `allow_coffee`), `active_round_id`, stato, `last_activity_at`, `created_at`, `updated_at`.
- **Turni / Storie (`rounds`):** id intero, `session_id`, ordine (`position`), titolo/descrizione del turno, stato (`voting` | `revealed` | `accepted`), voto finale accettato (`accepted_vote`), statistiche salvate al momento dell'accettazione, `created_at`, `updated_at`. *(La modalità Semplificata usa un singolo turno riciclabile/resettato; la Completa gestisce N turni ordinati.)*
- **Partecipanti (`participants`):** id intero, `session_id`, `user_token`, nome scelto, ruolo (`moderator` | `participant`), `is_banned`, `last_seen_at` (per stato online/offline a 15s), `created_at`, `updated_at`.
- **Voti (`votes`):** id intero, `round_id`, `participant_id`, valore carta votato, `created_at`, `updated_at` (univoco per coppia `round_id` + `participant_id`).
- **Messaggi di contatto (`contact_messages`):** id intero, nome mittente, email mittente, oggetto, messaggio, stato (`unread` | `read` | `archived`), esito invio SMTP, `created_at`, `updated_at`.
- **Audit Log & Metriche utilizzo (`audit_logs` / `usage_events`):** id intero, tipo evento (creazione sessione, ingresso partecipante, svelamento, accettazione turno, ban, login admin, pulizia sessioni, invio contatto), metadati sintetici non sensibili, `created_at`.
- **Amministratore:** utente unico cablato autenticato tramite password sicura autogenerata alla prima installazione (salvata come hash/configurazione dedicata in `config/`).

### 6.2 File, immagini, documenti o media
L'app deve gestire upload, download, anteprime o generazione di file?
- [x] No, nessun upload da parte degli utenti (le illustrazioni delle carte in formato `.webp` sono asset statici forniti dall'applicazione, con il valore della carta renderizzato via CSS)
- [ ] Immagini / foto (es. avatar, gallerie)
- [ ] Documenti (es. PDF, DOCX, CSV, Excel)
- [ ] Audio / Video
- [x] Generazione automatica di export **CSV / JSON** dei risultati della sessione (modalità Completa)
- **Dettagli (dimensione massima stimata, chi può vederli):** nessun file caricato dagli utenti sul server; l'export CSV/JSON è generato al volo e scaricabile dal Moderatore (e opzionalmente dai Partecipanti della sessione).

### 6.3 Importazione o migrazione di dati esistenti `[FACOLTATIVO]`
Esistono già fogli Excel, vecchi database o sistemi da cui importare dati iniziali?

No

---

## 7. Esperienza utente (UX), stile visivo e comunicazioni `[CONSIGLIATO]`

- **Stile grafico desiderato:** Stile **professionale, moderno e pulito** con illustrazioni curate e piacevoli; le carte del Planning Poker usano immagini dedicate in formato `.webp` coerenti con il design system, con il **valore della carta renderizzato via CSS** (ben leggibile su desktop e mobile).
- **Tema:**
  - [ ] Solo Light mode
  - [ ] Solo Dark mode
  - [x] Light + Dark mode selezionabile dall'utente
  - [ ] Proponi tu
- **Identità visiva e mockup già esistenti?** (logo, colori brand, font, Figma):
  - Nessun mockup caricato dall'utente: l'utente richiede che **l'AI generi proposte di wireframe/mockup** per le schermate chiave (Home, Stanza live, Dashboard Admin) in `architecture/mockup/` (censite in `architecture/mockup/mockup.md`) da approvare prima dello sviluppo.
  - Note o link aggiuntivi: Il brand `SprintDeck` deve sempre accompagnarsi a un sottotitolo che includa **"Planning Poker"** (es. *SprintDeck — Planning Poker*) per coerenza SEO e chiarezza immediata.
- **Notifiche verso gli utenti:**
  - [x] Email transazionali (invio dei messaggi della pagina Contatti all'indirizzo configurato dell'amministratore)
  - [ ] Notifiche in-app (campanella / centro notifiche)
  - [ ] Notifiche push (web o mobile) *(previste solo per evoluzioni future — Out of Scope v1)*
  - [ ] SMS / WhatsApp
  - [ ] Nessuna / proponi tu
- **Aggiornamenti in tempo reale (real-time)?** (es. chat, dashboard live, modifica collaborativa, notifiche istantanee senza ricaricare la pagina):
  - [x] Sì — tramite **polling HTTP** dal FE al BE ogni **3 secondi** (default configurabile in `config/config.json`), con ritorno dell'intero stato della sessione (titolo, descrizione, turno attivo, partecipanti online/offline, voti, stato carte). WebSocket/SSE esclusi dalla v1.
  - [ ] No, è sufficiente il normale caricamento delle pagine
  - [ ] Proponi tu

---

## 8. Integrazioni esterne e funzionalità AI `[CONSIGLIATO]`

Seleziona eventuali servizi esterni o capacità speciali richieste:

- [ ] **Pagamenti / Abbonamenti** (es. Stripe, PayPal, bonifico, fatturazione): nessuna
- [x] **Email / Newsletter / SMS:** invio email per i messaggi della pagina Contatti verso un indirizzo configurato, adottando la **stessa modalità di invio già attiva sul VPS** nel progetto di riferimento `C:\Users\luigi\Documents\Lavoro\Progetti\LuigiFiorelli` (parametri configurabili in `backend/config/config.json`).
- [ ] **Mappe / Geolocalizzazione** (es. Google Maps, Mapbox, OpenStreetMap): nessuna
- [ ] **Calendari / Produttività** (es. Google Calendar, Outlook, Slack, Notion): nessuna *(Out of Scope v1)*
- [ ] **ERP / CRM / Gestionali aziendali** (es. SAP, Salesforce, HubSpot, API custom): nessuna
- [ ] **Analytics / Tracciamento** (es. Plausible, PostHog, Google Analytics): nessuna *(statistiche gestite internamente nella Dashboard Admin)*
- [ ] **Funzionalità AI / LLM** (es. chatbot, riassunti, ricerca semantica/RAG, estrazione dati da documenti, generazione immagini): nessuna a runtime *(eventuale generazione asset statici `.webp` in fase di design/build)*
- [ ] **Altre API esterne o webhook (in ingresso o in uscita):** nessuna
- [ ] **Nessuna integrazione esterna prevista**

---

## 9. Infrastruttura, hosting e budget `[CONSIGLIATO]`

> *Se non hai preferenze tecniche, seleziona "Proponi tu": l'AI sceglierà una soluzione solida, manutenibile e commisurata al tuo budget.*
> *Consiglio:* mantieni coerenti **budget**, **team operativo** e **disponibilità** (es. alta disponibilità 24/7 con zero-downtime non è compatibile con un piano gratuito; per un team ridotto conviene un PaaS o un monolite containerizzato invece di cluster complessi).

- **Dove vorresti che girasse l'applicazione?**
  - [ ] Solo in locale sul mio computer (nessun deploy pubblico per ora)
  - [ ] PaaS gestito semplice (es. Vercel, Railway, Render, Fly.io, Supabase)
  - [ ] Cloud provider (es. AWS, Google Cloud, Azure, DigitalOcean, Hetzner)
  - [x] Server aziendale / VPS / On-premise (Linux condiviso con più applicativi, stack **Nginx + PHP-FPM + MariaDB**, senza Docker — deploy tramite pacchetto `dist/` auto-installante non invasivo)
  - [ ] Proponi tu
- **Esiste già un dominio, account cloud o infrastruttura aziendale da riutilizzare?**
  Sì, è già attivo un **server VPS Linux** dell'utente (dove girano anche altri applicativi, tra cui `C:\Users\luigi\Documents\Lavoro\Progetti\LuigiFiorelli`).
- **Budget mensile indicativo per l'infrastruttura (hosting, DB, servizi terzi):**
  - [ ] Gratis / Free tier (0 €/mese)
  - [x] Contenuto (< 30–50 €/mese — VPS già disponibile, nessun costo aggiuntivo per servizi terzi)
  - [ ] Medio (50–300 €/mese)
  - [ ] Enterprise / senza vincolo stretto
  - [ ] Proponi tu
- **Esigenze di manutenzione / team operativo:**
  - [x] Gestita da una sola persona o piccolo team (preferire semplicità operativa)
  - [ ] Team DevOps / IT dedicato

### 9.1 Sistema di deploy e rilascio `[CONSIGLIATO]`

> *Scegli come vuoi costruire e distribuire l'applicazione sugli ambienti di test e produzione, oppure seleziona **"Proponi tu"** per far scegliere all'AI la soluzione più adatta al tuo hosting e al tuo team.*

- **Come vuoi gestire build e deploy?**
  - [x] **Pacchetto `dist/` auto-installante (Script di build in root + Archivio + Installer non invasivo)**
    - *Come funziona:* nella root del progetto viene creato uno **script di build** (lanciato senza parametri esegue la build di **produzione**; con un parametro esegue la build di **test**). Lo script pulisce `dist/` nella root, compila tutto il **BE** e tutto il **FE**, copia tutti i file in `dist/`, crea un **archivio compresso** con tutto il contenuto cancellando i file sciolti e copia in `dist/` uno **script di installazione completo**.
    - *Cosa fa l'installer:* scompatta l'archivio, copia eventuali file utili, **crea le configurazioni di sistema/app solo se non esistono** (se esistono già le **lascia inalterate**), esegue eventuali **migration** e riavvia eventuali servizi utili (es. `nginx`).
    - *Sicurezza multi-app:* lo script di installazione **non modifica mai file di sistema condivisi** (es. configurazioni `nginx`, unit `systemd`); eventuali interventi di sistema si fanno a mano o con script separati dedicati da lanciare sempre manualmente e consapevolmente (perché sullo stesso server possono convivere più applicativi).
  - [ ] **Container Docker + Pipeline CI/CD** (immagini multi-stage, registry e deploy automatizzato via Compose / orchestratore / PaaS)
  - [ ] **Deploy gestito PaaS / Git-push** (es. Vercel, Railway, Render, Fly.io)
  - [ ] **Solo locale / Nessun deploy remoto** (esecuzione locale, CLI o pacchetto manuale)
  - [ ] **Altro / personalizzato:** [...]
  - [ ] **Proponi tu** *(l'AI proporrà il sistema di deploy più adatto a infrastruttura, budget e team)*
- **Note o vincoli sul deploy (es. OS server target, percorso di installazione, servizi da riavviare come `nginx` / `systemd`):**
  nginx

### 9.2 Gestione delle configurazioni applicative `[CONSIGLIATO]`

> *Scegli come vuoi strutturare e distribuire le configurazioni dell'applicazione (parametri di connessione, porte, chiavi, opzioni ambiente), seleziona uno dei preset sotto, proponi una tua soluzione oppure scegli **"Proponi tu"**.*

- **Come vuoi gestire le configurazioni?**
  - [x] **Cartella `config/` nel progetto BE con file template (non distruttivo all'installazione)**
    - *Come funziona:* le configurazioni risiedono in una cartella dedicata `config/` dentro il progetto Backend (es. `config/config.json`, `config/config.yaml` o file equivalente), accompagnate da un file **template** versionato nel repository (es. `config/config.template.*`).
    - *Comportamento all'installazione:* il sistema verifica se il file di configurazione reale esiste già: **se non esiste**, copia quello del template come nuova configurazione; **se esiste già**, lo **lascia inalterato** (senza mai sovrascriverlo).
  - [ ] **Variabili d'ambiente con file `.env` + `.env.example` (12-Factor App)** — standard per Docker, PaaS e CI/CD: configurazioni iniettate via ambiente con `.env.example` versionato e validazione fail-fast allo startup.
  - [ ] **Configurazioni gerarchiche multi-ambiente con override locale** — file base versionato (`default`) + override per ambiente (`development`, `test`, `production`) + override `local` escluso da Git (es. `appsettings.json`, `application.yml`, `node-config`).
  - [ ] **Secret Manager / Configurazione centralizzata cloud** — parametri e segreti gestiti esternamente (es. AWS Secrets Manager / Parameter Store, HashiCorp Vault, Doppler, Azure Key Vault, GCP Secret Manager), raccomandato per scenari Enterprise / Preset Sicurezza C.
  - [ ] **Ibrida: bootstrap minimo da file/`config/` + impostazioni dinamiche su Database** — credenziali DB e bootstrap in file locale/env, mentre parametri operativi e feature flag sono gestibili a runtime da backoffice/admin.
  - [ ] **Altro / personalizzato (proponi il tuo schema):** [...]
  - [ ] **Proponi tu** *(l'AI proporrà la modalità di gestione configurazioni più coerente con stack, deploy e preset di sicurezza)*
- **Formato preferito e note sulle configurazioni (es. JSON, YAML, TOML, `.env`, nomi file o vincoli specifici):**
  **JSON** — `backend/config/config.json` accompagnato dal template versionato `backend/config/config.template.json` (non distruttivo all'installazione; protetto fuori dalla webroot pubblica Nginx). Contiene credenziali MariaDB, parametri invio email, intervallo polling (default `3` secondi), timeout offline (`15` secondi), scadenza sessioni (default `60` giorni) e hash Argon2id della password admin autogenerata alla prima installazione.

---

## 10. Vincoli tecnici e preferenze `[FACOLTATIVO]`

Hai già deciso o hai vincoli obbligatori su uno di questi punti? (Se no, scrivi `proponi tu`.)

> *Consiglio sugli standard database del template:* per garantire solidità,
> performance e aggiornamenti sicuri nel tempo, l'AI progetterà il database di
> default con **chiavi primarie intere**, **colonne di creazione e modifica
> automatiche a livello DB** (`created_at`, `updated_at`) e un **sistema di
> migrazioni idempotente** (anche scrivibile/modificabile a mano) con script
> **`up` e `down` retrocompatibili** per ogni evoluzione dello schema. Indica
> sotto solo se hai preferenze sul motore DB o sullo strumento di migrazione.

- **Linguaggi / Framework preferiti o obbligatori:** php react typescript
- **Database preferito o obbligatorio:** MariaDb
- **Preferenza gestione migrazioni DB:**
  - [x] Migrazioni SQL esplicite scritte/modificabili a mano con `up` e `down` (es. `golang-migrate`, `Flyway`, `Liquibase`, `dbmate`, `node-pg-migrate`) *(Raccomandato per controllo totale e retrocompatibilità)*
  - [ ] Migrazioni generate da ORM ma **con file SQL/script modificabili a mano e coppia `up`/`down` esplicita** (es. `Alembic`, `Knex`, `TypeORM`/`Drizzle` con rollback verificato)
  - [ ] Proponi tu in base allo stack scelto (garantendo sempre idempotenza e `up`/`down` retrocompatibili)
- **Tecnologie da EVITARE assolutamente:** nessuna specifica oltre a evitare stack pesanti o invasivi sul VPS condiviso (no Docker/Kubernetes, no modifiche automatiche a file di sistema condivisi Nginx/systemd).
- **Struttura repository:** Monorepo unico (`backend/`, `frontend/`, `migrations/`, `scripts/` + script di build nella root per generare il pacchetto `dist/` auto-installante).
- **Licenza / Tipo codice:** Open Source — **MIT**.
- **Lingua in cui scrivere il codice (nomi variabili, commenti, commit):**
  - [x] Inglese (raccomandato per standard internazionali)
  - [ ] Italiano
  - [ ] Proponi tu

### 10.1 Versionamento e Changelog `[CONSIGLIATO]`

> *Nota:* per ogni applicazione sviluppata verrà sempre mantenuta una
> **versione aggiornata ad ogni modifica** (di default Semantic Versioning
> `MAJOR.MINOR.PATCH`, es. `0.1.0` → `0.1.1` → `0.2.0`). Qui puoi scegliere
> come gestire lo storico delle modifiche (changelog) e se mostrarlo agli utenti.

- **Come vuoi supportare il changelog?**
  - [ ] **File dedicato aggiornato ad ogni modifica** *(Raccomandato)* — l'AI crea e aggiorna ad ogni modifica un file (es. `CHANGELOG.md` o `changelog.json`) contenente per ogni voce: **versione**, **data**, **titolo** ed **elenco puntato delle modifiche**. Deciderai poi tu cosa farne e se/come mostrarlo.
  - [x] **File dedicato + visualizzazione integrata nell'app** — come sopra, ma l'app mostra già il changelog agli utenti (es. sezione "Novità / What's New", pagina Info o endpoint/comando dedicato).
  - [ ] **Generato automaticamente dalla cronologia Git / Release** (es. da Conventional Commits, mantenendo versione, data, titolo e lista puntata).
  - [ ] **Gestito da backoffice / database** (note di rilascio pubblicabili dagli amministratori).
  - [ ] **Nessun changelog** (mantenendo comunque la versione aggiornata ad ogni modifica).
  - [ ] **Proponi tu**
- **Se scegli il file dedicato, quale formato preferisci?**
  - [ ] Markdown (`CHANGELOG.md`, ideale per lettura umana e facile da convertire)
  - [x] Strutturato (`changelog.json` o `changelog.yaml`, ideale se prevedi di leggerlo e mostrarlo in UI/API)
  - [ ] Proponi tu
- **Mostrare il numero di versione corrente nell'app?** (es. nel footer, pagina Info, risposta `/health` o `--version` in CLI):
  - [x] Sì: nel **footer** (cliccabile per aprire la modale/pagina **"Novità / Changelog"** letta da `changelog.json`), accanto ai link *Guida*, *Contatti* e *Dashboard Admin*, oltre che esposta nell'endpoint tecnico `/api/health`.
  - [ ] Solo su endpoint tecnico / CLI / interno
  - [ ] Proponi tu

---

## 11. Requisiti non funzionali (Scala, Qualità, Lingue) `[CONSIGLIATO]`

Seleziona l'opzione più vicina al tuo scenario (o scrivi `proponi tu`):

- **Scala prevista (utenti attivi e crescita):**
  - [x] Piccola (1–100 utenti, uso interno o nicchia)
  - [ ] Media (100–10.000 utenti, crescita graduale)
  - [ ] Alta (10.000+ utenti o picchi di traffico elevati)
  - [ ] Stima specifica: [...]
- **Performance e reattività:**
  - [x] Standard (pagine fluide, risposte API < 500 ms)
  - [ ] Alta reattività / bassa latenza (specificare): [...]
- **Disponibilità e continuità operativa (uptime):**
  - [x] Best effort (qualche minuto di manutenzione pianificata è accettabile)
  - [ ] Business critical (orario lavorativo garantito, backup giornalieri)
  - [ ] Alta disponibilità 24/7 (zero-downtime deploy, failover)
- **Lingue dell'interfaccia (i18n):**
  - [ ] Solo Italiano
  - [ ] Solo Inglese
  - [x] Multilingua — elencare lingue: Italiano, Inglese, Spagnolo, Francese
- **Fusi orari e valute:**
  - [x] Un solo fuso orario e valuta (es. Europe/Rome, EUR)
  - [ ] Più fusi orari e/o più valute — specificare: [...]
- **Accessibilità:**
  - [x] Buone pratiche standard (navigazione tastiera, contrasto leggibile)
  - [ ] Conformità formale richiesta (es. WCAG 2.1 AA / Legge Stanca / EAA)

---

## 12. Sicurezza, privacy e compliance normativa `[CONSIGLIATO]`

> *Consiglio:* scegli il **Preset di sicurezza** coerente con i dati che tratti.
> Se tratti dati personali o pagamenti, seleziona almeno il **Preset B**. L'AI
> verificherà che il preset scelto sia adeguato ai tuoi dati e ti avviserà in
> caso di incongruenze.

### 12.1 Preset di sicurezza desiderato (selezionane uno)
- [ ] **Preset A — Base (Uso locale, prototipo o tool interno a basso rischio):**
  nessun dato personale sensibile; protezione base (validazione input, query sicure, nessun segreto nel codice, HTTPS se esposto in rete).
- [x] **Preset B — Standard Produzione *(Raccomandato per Web/Mobile/SaaS)*:**
  tutto il Preset A + password hashing forte (Argon2id), sessioni sicure (cookie HttpOnly o token con rotazione), ruoli/permessi default-deny, protezione IDOR, rate limiting, security headers (CSP/HSTS), backup cifrati, audit login, controllo vulnerabilità dipendenze e GDPR base.
- [ ] **Preset C — Elevato / Dati Sensibili & Multi-Tenant (Enterprise, Sanità, Fintech):**
  tutto il Preset B + 2FA/MFA obbligatoria, isolamento tenant rigoroso a livello DB, audit trail completo immutabile su tutte le modifiche critiche, cifratura applicativa campi ultra-sensibili, secret manager con rotazione, scan sicurezza bloccanti in CI e compliance avanzata.
- [ ] **Preset D — Personalizzato:** parto da uno dei preset sopra con le eccezioni indicate sotto.
- [ ] **Proponi tu** il preset più adatto in base ai dati e all'uso descritti.

### 12.2 Tipo di dati trattati
- [ ] Solo dati pubblici o non personali
- [x] Dati personali comuni *(limitatamente a nome ed email inviati volontariamente dagli utenti nel form Contatti, salvati in DB e inoltrati via email, più log tecnici/IP per sicurezza e rate limiting)*
- [ ] Dati sensibili / particolari (salute, dati finanziari, minori, documenti d'identità)
- [ ] Segreti aziendali / proprietà intellettuale riservata

### 12.3 Check di sicurezza consapevoli (seleziona ciò che vuoi attivo o chiedi all'AI)
- [ ] **Pagamenti delegati a provider certificato** (es. Stripe/PayPal — l'app NON salva mai numeri di carta) *(fortemente raccomandato se gestisci pagamenti)*
- [ ] **Verifica email obbligatoria** alla registrazione prima di accedere alle funzioni critiche
- [ ] **Autenticazione a due fattori (2FA/MFA):**
  - [ ] Obbligatoria per gli amministratori
  - [ ] Opzionale per tutti gli utenti
  - [ ] Obbligatoria per tutti gli utenti
  - [x] Non necessaria in v1 *(login Admin protetto da password forte autogenerata alla prima installazione con hash Argon2id, rate limiting e cookie HttpOnly sicuro)*
- [x] **Registro attività (Audit Log):** tracciare chi ha creato/modificato/eliminato dati critici e quando
- [ ] **Controllo rigoroso sugli upload file** (limite peso, verifica tipo reale file, archivio privato) *(nessun upload file utente previsto)*
- [x] **Privacy GDPR base integrata:** informativa privacy sintetica nel form Contatti e possibilità di cancellazione dei messaggi dalla Dashboard Admin
- [ ] **Protezione dati verso AI esterne** *(se l'app usa LLM)*: mascherare/non inviare dati sensibili a modelli di terze parti

### 12.4 Normative applicabili (seleziona se note)
- [x] GDPR (utenti in Unione Europea — livello base per form Contatti e log tecnici)
- [ ] PCI-DSS (gestione carte di pagamento — consigliato delegare a Stripe/PSP)
- [ ] HIPAA / dati sanitari
- [ ] ISO 27001 / SOC 2 / audit aziendali
- [ ] Nessuna normativa speciale nota / proponi tu

### 12.5 Altre esigenze specifiche di sicurezza (o deroghe desiderate rispetto al preset)
Tutto quello che viene passato al BE deve essere controllato per essere sicuro sia dal punto di vista del BE, del database e della renderizzazione su altri sistemi frontend, oltre che ogni altra cosa.

---

## 13. Tempistiche, fasi di rilascio e riferimenti `[FACOLTATIVO]`

- **Tempistiche o scadenze (es. demo, lancio MVP, fasi successive):**
  Nessuna scadenza rigida; rilascio MVP completo e pronto per la produzione sul VPS dell'utente.
- **Applicazioni simili, competitor o riferimenti di ispirazione:**
  - Progetto di riferimento sul VPS per la modalità di invio email (pagina Contatti): `C:\Users\luigi\Documents\Lavoro\Progetti\LuigiFiorelli`.
- **Documenti, schizzi o file allegati nel repository:**
  - Nessun mockup fornito dall'utente; l'AI proporrà wireframe/mockup delle schermate chiave in `architecture/mockup/` (vedi `architecture/mockup/mockup.md`) prima dello sviluppo.

---

## 14. Altre informazioni e note libere `[FACOLTATIVO]`

Scrivi qui qualsiasi altro dettaglio, dubbio o idea che non rientra nelle sezioni precedenti.

Vorrei che il moderatore quando inizia a creare la sessione possa scegliere tra "semplificata" e "completa", quella descritta sopra è la "semplificata", la differenza nella "completa" è che si aggiunge il pulsante per "passare al turno successivo" e vengono mostrati tutti i vari turni (permettendo anche di tornare indietro) e ad ogni turno il moderatore può scegliere di accettare il voto così che venga salvato sia i voti che il risulato di quel turno. Inoltre nella versione compelta il moderatore in fase di creazione può "creare i turni" inserendo la descrizione diversa per ognuno (poi verranno mostrati in ordine), inoltre durante il gioco può sempre creare un nuovo turno inserendo la descrizione.

---

## Checklist di controllo prima di avviare l'AI

Prima di lanciare `harness/start.md` (oppure lascia che ci pensi `harness/check-request.md` insieme a te!):
- [x] Ho compilato tutte le sezioni marcate **`[OBBLIGATORIO]`** (Sezioni 1, 2, 3, 4, 5, 6).
- [x] Ho scelto il **Profilo Harness** (`LITE` / `STANDARD` / `FULL` o `Proponi tu`).
- [x] Ho indicato quali funzionalità sono **MVP** (essenziali subito) e quali possono aspettare.
- [x] Dove non avevo una preferenza tecnica ho scritto **`proponi tu`**.
- [x] Ho elencato eventuali vincoli non negoziabili (budget, stack obbligatorio, normative, piattaforme).
- [x] *(Facoltativo ma consigliato)* Ho eseguito `harness/check-request.md` o `python harness/scripts/validate_harness.py --mode request --strict-warnings` con esito verde.

- **Check-Request completato:** `SÌ — 2026-12-06` (Profilo: `STANDARD`)
