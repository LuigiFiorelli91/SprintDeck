# FUNCTIONAL SPEC — Specifica Funzionale e di Dominio

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-06`
- **Dipendenze:** `request.md`

---

## 1. Sintesi del prodotto e perimetro

- **Nome progetto:** `SprintDeck` *(con sottotitolo sempre presente che includa **"Planning Poker"**, es. `SprintDeck — Planning Poker Online`)*
- **Visione e obiettivo primario:** Fornire una Web App SPA professionale, multilingua e priva di attrito (nessuna registrazione per i team) per condurre sessioni live di Planning Poker in modalità **Semplificata** o **Completa (multi-turno)**, con calcolo automatico delle statistiche, consigli discreti sulla convergenza, guida metodologica integrata, export dei risultati, pagina contatti e dashboard amministrativa.
- **Metriche di successo (KPI):**
  - Tempo creazione e condivisione di una nuova sessione: `< 30 secondi`.
  - Latenza API `p95` sulle chiamate di polling e votazione: `< 500 ms`.
  - Zero vulnerabilità XSS / SQLi / IDOR nei test automatici di sicurezza.
  - Utilizzabilità completa su Desktop (`≥ 1280px`) e Mobile (`375px`) in 4 lingue (IT, EN, ES, FR) e 2 temi (Light/Dark).

### 1.1 Perimetro MVP (In Scope — v1)
- Landing page SEO-friendly (`SprintDeck — Planning Poker`) con introduzione al Planning Poker e avvio rapido sessione.
- Wizard di creazione sessione con scelta modalità (**Semplificata** o **Completa**), titolo, descrizione, 5 mazzi predefiniti configurabili (`0`, valore massimo, `?`, `☕`), salvataggio preferenze in `localStorage` (120 gg) e pulsante *Reset default*.
- Accesso alla stanza tramite link condivisibile con `session_token` (GUID) e `user_token` generato automaticamente in `localStorage` (30 gg), senza login.
- Stanza live con sincronizzazione via polling HTTP (default `3s`, configurabile), elenco partecipanti a destra con stato `online`/`offline` (timeout `15s`) e indicatore di voto, tavolo centrale con carte coperte `.webp` + valore renderizzato via CSS.
- Svelamento automatico al voto di tutti i partecipanti `online` oppure manuale dal Moderatore; blocco voti a carte scoperte; calcolo di media aritmetica, valore più vicino nella scala (per mazzi numerici), moda/distribuzione e consigli discreti non vincolanti.
- Controlli Moderatore sempre accessibili: *Gira carte*, *Resetta turno*, *Banna partecipante*.
- Modalità **Completa (multi-turno)**: pre-creazione turni con titolo/descrizione, aggiunta nuovi turni in corsa, navigazione avanti/indietro, riapertura turni già accettati, accettazione voto finale scegliendo qualsiasi carta del mazzo (pre-selezionata sul valore consigliato), export sessione in **CSV** e **JSON**.
- Guida completa al Planning Poker sempre accessibile (modale/drawer), con enfasi sulla discussione dei voti discordanti e nuova votazione.
- UI responsive Desktop/Mobile, multilingua (`IT`, `EN`, `ES`, `FR`), tema `Light` / `Dark`, versione corrente nel footer e modale Changelog alimentata da `changelog.json`.
- Pagina Contatti con validazione/sanitizzazione rigorosa, persistenza su MariaDB e invio email SMTP all'indirizzo configurato.
- Dashboard Amministratore protetta da login dedicato (link nel footer) con statistiche su sessioni/ingressi/utilizzo, pulizia manuale/automatica sessioni scadute (default `60 gg` configurabile), gestione messaggi contatti e visualizzazione Audit Log.

### 1.2 Fuori perimetro (Out of Scope — esplicitamente escluso dalla v1)
- Notifiche push web/mobile.
- Trasporto real-time via WebSocket o Server-Sent Events (SSE).
- Registrazione, account o storico personale per Moderatori e Partecipanti.
- Integrazioni con strumenti esterni di project management o chat (Jira, Linear, Trello, Slack, Microsoft Teams).
- App mobile native iOS/Android negli store.
- Upload di file o avatar personalizzati da parte degli utenti.

### 1.3 Evoluzioni future pianificate (Post-MVP)
- `FR-015`: Notifiche push web e supporto opzionale WebSocket/SSE per aggiornamenti istantanei a latenza sub-secondo.
- Eventuale export PDF e integrazioni opzionali con issue tracker esterni.

---

## 2. Glossario di dominio (Ubiquitous Language)

| Termine di business | Definizione precisa | Identificatore tecnico (DB/API/Codice) |
|---|---|---|
| **Sessione** | Stanza live di Planning Poker creata da un Moderatore, identificata pubblicamente da un GUID (`session_token`). | `session` / `sessions` |
| **Modalità Sessione** | Tipologia operativa della stanza: `Semplificata` (singolo turno riciclabile) o `Completa` (N turni ordinati con accettazione ed export). | `mode` (`simplified` \| `complete`) |
| **Turno (Storia)** | Singola unità di stima all'interno di una Sessione; ha titolo, descrizione, stato e (se accettato) voto finale salvato. | `round` / `rounds` |
| **Mazzo (Scala di voto)** | Insieme ordinato di carte selezionabili per votare, derivato dal preset di scala e dalle opzioni (`allow_zero`, `max_value`, `allow_question`, `allow_coffee`). | `deck_config` / `deckType` |
| **Moderatore (Scrum Master)** | Creatore della Sessione; può configurare, votare, girare carte, resettare, bannare e (in modalità Completa) gestire turni ed export. | `ROLE_MODERATOR` (`role = 'moderator'`) |
| **Partecipante** | Utente che entra in una Sessione tramite link condiviso; sceglie il proprio nome, vota e visualizza risultati e statistiche. | `ROLE_PARTICIPANT` (`role = 'participant'`) |
| **Voto** | Carta selezionata da un Partecipante (o Moderatore) per uno specifico Turno. | `vote` / `votes` |
| **Svelamento (Reveal)** | Passaggio del Turno da `voting` a `revealed` che mostra tutte le carte, blocca nuovi voti e calcola statistiche e consigli. | `reveal` (`status = 'revealed'`) |
| **Accettazione Turno** | Conferma da parte del Moderatore (in modalità Completa) della stima finale scelta dal mazzo, salvando voti e risultato (`accepted_vote`). | `accept` (`status = 'accepted'`) |
| **Presenza (Online/Offline)** | Stato calcolato dinamicamente dal server in base a `last_seen_at` rispetto alla soglia configurabile (default `15s`). | `isOnline` / `last_seen_at` |
| **Ban** | Esclusione permanente di un `user_token` da una specifica Sessione, con rimozione dell'eventuale voto sul turno aperto. | `is_banned` |
| **Messaggio Contatti** | Richiesta inviata dal form pubblico Contatti, salvata in DB e inoltrata via SMTP. | `contact_message` / `contact_messages` |
| **Amministratore** | Utente staff unico cablato che accede alla Dashboard amministrativa tramite login dedicato. | `ROLE_ADMIN` |
| **Audit Log** | Registro append-only degli eventi operativi e di sicurezza principali. | `audit_log` / `audit_logs` |

---

## 3. Attori, Personas e Ruoli

| ID Ruolo | Nome ruolo | Descrizione e contesto d'uso | Autenticazione | Scope dati |
|---|---|---|---|---|
| `ROLE_PUBLIC` | Visitatore | Utente anonimo che visita Home, Guida, Changelog, Contatti o crea una nuova sessione. | Nessuna | Solo pagine pubbliche e creazione sessione |
| `ROLE_MODERATOR` | Moderatore (Scrum Master) | Creatore della sessione; facilita la stima e controlla il ciclo dei turni. | `session_token` (GUID) + `user_token` (`localStorage`, 30 gg) | Singola sessione di cui è creatore |
| `ROLE_PARTICIPANT` | Partecipante | Membro del team che accede tramite link condiviso per votare. | `session_token` (GUID) + `user_token` (`localStorage`, 30 gg) | Singola sessione a cui partecipa (solo propri voti in scrittura) |
| `ROLE_ADMIN` | Amministratore | Operatore/proprietario dell'istanza VPS; monitora utilizzo, pulisce sessioni scadute, legge messaggi contatti e audit log. | Login dedicato (username + password Argon2id, cookie `HttpOnly`) | Globale (tutte le sessioni, statistiche, messaggi, audit) |

---

## 4. Catalogo Requisiti Funzionali e User Stories

### 4.1 Modulo: Home, Creazione e Configurazione Sessione

#### `FR-001` — Landing page SEO-friendly e avvio creazione sessione
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_PUBLIC`
- **User Story:** Come visitatore, voglio atterrare su una home chiara e professionale intitolata *SprintDeck — Planning Poker* con una CTA immediata per creare una sessione e una spiegazione introduttiva, in modo da iniziare subito a stimare o capire come funziona il sito.
- **Precondizioni:** Applicazione raggiungibile via browser desktop o mobile.
- **Criteri di accettazione (verificabili):**
  - **Dato** un visitatore che apre `/` **Quando** la pagina carica **Allora** visualizza il brand `SprintDeck` accompagnato dal sottotitolo con "Planning Poker", il pulsante primario **"Crea nuova sessione"** e la sezione esplicativa sotto la hero.
  - **Dato** un visitatore nella home **Quando** ispeziona i metadati HTML **Allora** `<title>`, meta description, OpenGraph e `<h1>` includono "SprintDeck" e "Planning Poker" nella lingua attiva.
- **Regole di validazione e limiti:** Nessun input utente richiesto sulla landing.
- **Edge case noti:** Connessione assente al backend → la landing rimane comunque renderizzabile, mentre la CTA mostra un errore gestito se la creazione fallisce.

#### `FR-002` — Wizard creazione sessione, configurazione mazzo e preferenze locali
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_PUBLIC` → diventa `ROLE_MODERATOR`
- **User Story:** Come Moderatore, voglio configurare modalità (`Semplificata` o `Completa`), titolo, descrizione, sistema di voto, opzioni del mazzo ed eventuali turni iniziali, ritrovando le mie ultime impostazioni salvate in locale, in modo da avviare la sessione in pochi secondi.
- **Precondizioni:** Il visitatore ha avviato la creazione di una sessione.
- **Criteri di accettazione (verificabili):**
  - **Dato** il wizard di creazione **Quando** il Moderatore compila titolo, descrizione (opzionale), modalità e configurazione mazzo (5 preset: Fibonacci modificato default, Fibonacci classico, Potenze di 2, Sequenziale/Lineare, T-Shirt; toggle `0`, valore massimo modificabile, toggle `?`, toggle `☕`) e clicca "Avvia sessione" **Allora** il backend crea la sessione con GUID univoco (`session_token`), registra il creatore come `ROLE_MODERATOR` con `user_token` (salvato in `localStorage` per 30 gg) e apre la stanza live.
  - **Dato** un Moderatore che torna a creare una sessione entro 120 giorni **Quando** apre il wizard **Allora** le ultime impostazioni (modalità, scala, toggle e valore massimo) sono precompilate da `localStorage`; cliccando **"Ripristina default"** tornano ai valori predefiniti (modalità Semplificata, Fibonacci classico, `0` attivo, max `21`, `?` attivo, `☕` attivo).
  - **Dato** un input non valido (titolo vuoto o > 120 char, valore massimo fuori scala, tag HTML/script) **Quando** invia il form **Allora** il sistema blocca l'invio o restituisce `422 VALIDATION_ERROR` e sanitizza ogni stringa lato server.
- **Regole di validazione e limiti:** `title` 1–120 char; `description` 0–1000 char; mazzo risultante deve contenere almeno 2 carte votabili; in modalità Completa fino a 100 turni pre-creabili.
- **Edge case noti:** `localStorage` disabilitato o pieno → fallback silenzioso sui default senza bloccare la creazione.

### 4.2 Modulo: Stanza Live, Presenza e Votazione

#### `FR-003` — Accesso via link condivisibile, gestione token e scelta nome
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come Partecipante, voglio aprire il link condiviso dal Moderatore, ottenere automaticamente un token locale e scegliere il mio nome visualizzato, in modo da entrare nella stanza senza registrazione.
- **Precondizioni:** Esiste una sessione attiva e non scaduta identificata da `session_token`.
- **Criteri di accettazione (verificabili):**
  - **Dato** il Moderatore nella stanza **Quando** clicca **"Copia link"** **Allora** l'URL `/room/{session_token}` viene copiato negli appunti con conferma visiva (toast).
  - **Dato** un Partecipante che apre `/room/{session_token}` per la prima volta **Quando** entra nella stanza **Allora** il client genera un `user_token` UUIDv4 (TTL 30 gg in `localStorage`) e richiede la scelta del nome (1–40 char) prima di abilitare la votazione.
  - **Dato** un `session_token` inesistente o scaduto **Quando** un utente apre il link **Allora** il backend risponde `404 RESOURCE_NOT_FOUND` (o `410 SESSION_EXPIRED`) e il FE mostra una schermata chiara con link per creare una nuova sessione.
  - **Dato** un Partecipante bannato che ricarica la pagina **Quando** tenta l'accesso con lo stesso `user_token` **Allora** il backend risponde `403 PARTICIPANT_BANNED` e il FE mostra lo stato di esclusione.
- **Regole di validazione e limiti:** `displayName` obbligatorio, 1–40 caratteri, normalizzato (trim, collapse spazi multipli, rimozione caratteri di controllo e tag HTML).
- **Edge case noti:** Più partecipanti scelgono lo stesso nome → consentito (identificati univocamente da `participant.id` / `user_token`), nessuna collisione di stato.

#### `FR-004` — Sincronizzazione live via polling HTTP e stato presenza online/offline
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come utente nella stanza, voglio che lo stato della sessione (partecipanti online/offline, chi ha votato, turno attivo, carte) si aggiorni automaticamente ogni pochi secondi, in modo da lavorare in sincronia col team.
- **Precondizioni:** Utente entrato nella stanza con `session_token` e `user_token` validi.
- **Criteri di accettazione (verificabili):**
  - **Dato** un utente nella stanza **Quando** trascorrono `N` secondi (default `3s`, letto da configurazione pubblica BE) **Allora** il FE chiama `GET /api/v1/sessions/{sessionToken}/state`, il BE aggiorna `last_seen_at` del partecipante e `last_activity_at` della sessione e restituisce lo stato completo.
  - **Dato** un partecipante che non invia richieste per `> 15` secondi (configurabile) **Quando** gli altri client eseguono il polling **Allora** quel partecipante appare nella lista a destra con badge `Offline` e non blocca lo svelamento automatico.
  - **Dato** un partecipante che ha votato nel turno corrente **Quando** il turno è in stato `voting` **Allora** nella lista a destra appare l'indicatore "Ha votato" (spunta) senza rivelare il valore della carta.
- **Regole di validazione e limiti:** Intervallo polling configurabile tra `1s` e `30s` (default `3s`); timeout offline configurabile tra `5s` e `120s` (default `15s`).
- **Edge case noti:** Scheda browser in background o temporanea perdita di rete → banner discreto "Riconnessione in corso…" e ripresa automatica al ripristino della rete.

#### `FR-005` — Votazione con carte `.webp` + CSS, tavolo coperto e svelamento
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come utente nella stanza (Partecipante o Moderatore), voglio scegliere una carta dalla mia mano (grafica `.webp` con valore ben leggibile via CSS), vedere le carte coperte al centro e visualizzarle scoperte quando tutti gli online hanno votato o quando il Moderatore gira le carte.
- **Precondizioni:** Turno attivo in stato `voting`; utente non bannato con nome impostato.
- **Criteri di accettazione (verificabili):**
  - **Dato** un turno in stato `voting` **Quando** un utente clicca una carta valida del mazzo **Allora** il voto è salvato (o aggiornato se cambia idea prima dello svelamento), la carta è evidenziata nella mano e al centro compare la sua carta coperta.
  - **Dato** che tutti i partecipanti attualmente `online` (e non bannati) hanno espresso un voto **Quando** arriva l'ultimo voto **Allora** il backend passa automaticamente il turno a `revealed`, blocca ulteriori voti e restituisce tutti i valori al polling successivo (e nella risposta del voto).
  - **Dato** un turno in stato `revealed` o `accepted` **Quando** un utente tenta di inviare o modificare un voto **Allora** il backend rifiuta con `409 ROUND_NOT_VOTING`.
- **Regole di validazione e limiti:** Il valore votato DEVE appartenere esattamente al set di carte abilitate per quella sessione (validazione server-side contro `deck_config`).
- **Edge case noti:** Un partecipante va `offline` mentre gli altri hanno già votato → al polling successivo il server verifica se tutti gli `online` rimanenti hanno votato e, se almeno 1 voto è presente, esegue lo svelamento automatico.

#### `FR-006` — Calcolo automatico statistiche e consigli discreti
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come team, voglio vedere automaticamente media, valore più vicino nella scala, moda e un consiglio discreto allo svelamento delle carte, in modo da decidere consapevolmente se confermare la stima o discutere e rivotare.
- **Precondizioni:** Turno in stato `revealed` o `accepted`.
- **Criteri di accettazione (verificabili):**
  - **Dato** un mazzo numerico svelato con voti `[3, 5, 5, 8, ?]` **Quando** il backend calcola le statistiche **Allora** esclude `?` e `☕` dal calcolo numerico, restituisce `average = 5.25`, `nearestDeckValue = "5"`, `mode = ["5"]`, distribuzione completa (inclusi `?`/`☕`) e `spreadSteps = 2`.
  - **Dato** un mazzo `tshirt` svelato **Quando** il backend calcola le statistiche **Allora** restituisce `average = null`, `nearestDeckValue = null`, `mode`, distribuzione e `spreadSteps` calcolato sugli indici ordinati delle taglie votate.
  - **Dato** una dispersione `spreadSteps >= 2` **Quando** le carte sono scoperte **Allora** il sistema mostra un consiglio discreto e non vincolante che suggerisce di far parlare chi ha votato gli estremi (min e max) e rivotare invece di accettare passivamente la media.
- **Regole di validazione e limiti:** Se tutti i voti sono `?` o `☕` (o zero voti), `average = null`, `nearestDeckValue = null`, consiglio dedicato a chiarire i requisiti o fare una pausa.
- **Edge case noti:** Parità di distanza tra due carte del mazzo rispetto alla media → si sceglie convenzionalmente la carta superiore (stima prudenziale, documentata in `BR-005`).

#### `FR-007` — Controlli del Moderatore (Gira carte, Resetta turno, Banna partecipante)
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`
- **User Story:** Come Moderatore, voglio poter girare le carte in qualsiasi momento, resettare il turno corrente per rivotare e bannare eventuali partecipanti di disturbo, mantenendo sempre il controllo della sessione.
- **Precondizioni:** L'utente chiamante ha `ROLE_MODERATOR` nella sessione.
- **Criteri di accettazione (verificabili):**
  - **Dato** un turno `voting` **Quando** il Moderatore clicca **"Gira carte"** **Allora** il turno passa a `revealed` immediatamente (anche se non tutti hanno votato).
  - **Dato** un turno `voting`, `revealed` o `accepted` **Quando** il Moderatore clicca **"Resetta turno"** **Allora**:
    - in modalità `complete`, tutti i voti del turno corrente vengono eliminati, `accepted_vote` azzerato e lo stato torna a `voting`;
    - in modalità `simplified`, se il turno è `revealed` con almeno 1 voto, il turno viene **archiviato** preservando voti e snapshot statistiche e viene creato automaticamente il turno successivo (`Round N+1`) impostato come attivo; se invece è ancora `voting` o senza voti, viene resettato sul posto senza creare turni vuoti nello storico.
  - **Dato** un partecipante nella lista **Quando** il Moderatore clicca **"Banna"** e conferma nel dialog **Allora** `is_banned = 1`, l'eventuale voto sul turno aperto viene eliminato, il partecipante è espulso e non può rientrare con lo stesso `user_token`.
  - **Dato** un `ROLE_PARTICIPANT` che tenta di invocare gli endpoint di moderazione **Allora** il backend risponde `403 FORBIDDEN`.
- **Regole di validazione e limiti:** Il Moderatore non può bannare sé stesso (`422 CANNOT_BAN_SELF`).
- **Edge case noti:** Ban di un partecipante che era l'unico mancante al voto → può innescare lo svelamento automatico se tutti gli online rimasti hanno già votato.

### 4.3 Modulo: Modalità Completa (Multi-turno) ed Export

#### `FR-008` — Gestione turni multipli, navigazione e accettazione voto finale
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come Moderatore in modalità Completa, voglio creare turni con titolo e descrizione (sia all'avvio sia durante la sessione), navigare avanti e indietro tra i turni, accettare qualsiasi carta del mazzo come voto finale salvato e poter riaprire un turno già accettato per rivotarlo.
- **Precondizioni:** Sessione con `mode = 'complete'`.
- **Criteri di accettazione (verificabili):**
  - **Dato** una sessione `complete` **Quando** il Moderatore aggiunge un nuovo turno (titolo + descrizione opzionale) **Allora** il turno viene aggiunto in coda con `position` incrementale e reso visibile nella barra/lista turni.
  - **Dato** più turni presenti **Quando** il Moderatore clicca "Turno successivo", "Turno precedente" o seleziona un turno specifico **Allora** `active_round_id` si aggiorna e tutti i client si sincronizzano sul turno selezionato.
  - **Dato** un turno in stato `revealed` **Quando** il Moderatore sceglie una carta dal mazzo (pre-selezionata su `nearestDeckValue` o moda, ma liberamente modificabile) e clicca **"Accetta voto"** **Allora** il turno passa a `accepted` salvando `accepted_vote`, i voti individuali e lo snapshot delle statistiche.
  - **Dato** un turno `accepted` **Quando** il Moderatore torna su quel turno e clicca **"Resetta turno"** **Allora** il turno torna in stato `voting` per una nuova stima.
- **Regole di validazione e limiti:** Titolo turno 1–160 char, descrizione 0–2000 char; massimo 200 turni per sessione; `accepted_vote` deve appartenere al mazzo della sessione.
- **Edge case noti:** Tentativo di creare/navigare turni su una sessione `simplified` → `409 MODE_NOT_COMPLETE`.

#### `FR-009` — Export risultati sessione in CSV e JSON
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_MODERATOR` *(opzionalmente consultabile anche da `ROLE_PARTICIPANT` in sola lettura)*
- **User Story:** Come Moderatore in modalità Completa, voglio esportare tutti i turni, i voti dei partecipanti, le statistiche e il voto finale accettato in formato CSV o JSON, in modo da archiviare o importare le stime nei nostri strumenti di lavoro.
- **Precondizioni:** Sessione con `mode = 'complete'`.
- **Criteri di accettazione (verificabili):**
  - **Dato** una sessione `complete` **Quando** il Moderatore richiede l'export `csv` **Allora** il backend restituisce un file `.csv` UTF-8 (con BOM per compatibilità Excel e protezione CSV Formula Injection sui campi testo) contenente ordine, titolo, stato, voto accettato, media, moda e dettaglio voti per turno.
  - **Dato** una sessione `complete` **Quando** il Moderatore richiede l'export `json` **Allora** il backend restituisce un file `.json` strutturato con metadati sessione, configurazione mazzo ed elenco ordinato dei turni con voti e statistiche.
- **Regole di validazione e limiti:** Protezione CSV Formula Injection obbligatoria: valori testuali che iniziano con `=`, `+`, `-`, `@`, `\t`, `\r` vengono preceduti da apice singolo (`'`).
- **Edge case noti:** Turni ancora in stato `voting` al momento dell'export → inclusi con `acceptedVote: null` e voti omessi (per non violare la segretezza del turno aperto).

### 4.4 Modulo: Guida, Esperienza UI, Multilingua, Changelog e Contatti

#### `FR-010` — Guida completa al Planning Poker sempre accessibile
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_PUBLIC`, `ROLE_MODERATOR`, `ROLE_PARTICIPANT`, `ROLE_ADMIN`
- **User Story:** Come utente, voglio poter aprire in qualsiasi momento una guida chiara e completa al Planning Poker senza perdere lo stato della mia sessione, in modo da seguire correttamente la metodologia Agile.
- **Precondizioni:** Qualsiasi schermata dell'applicazione.
- **Criteri di accettazione (verificabili):**
  - **Dato** qualsiasi pagina dell'app **Quando** l'utente clicca "Guida" nell'header o nel footer **Allora** si apre una modale/drawer accessibile (focus trap, chiusura con `Esc`) localizzata nella lingua attiva (`IT`/`EN`/`ES`/`FR`) che illustra: cos'è il Planning Poker, i passaggi passo-passo, i significati delle carte speciali (`0`, `?`, `☕`), il ruolo del Moderatore e l'importanza di discutere i voti discordanti e rivotare anziché accettare la media aritmetica.
- **Regole di validazione e limiti:** Contenuto statico versionato nei bundle i18n, nessuna chiamata bloccante al DB.
- **Edge case noti:** Apertura guida durante una votazione → il polling della stanza continua regolarmente in background.

#### `FR-011` — Multilingua (IT, EN, ES, FR), Tema Light/Dark e Changelog integrato
- **Priorità:** `MVP`
- **Attore/i:** Tutti
- **User Story:** Come utente, voglio scegliere la lingua dell'interfaccia (IT, EN, ES, FR), alternare tra tema chiaro e scuro e consultare il changelog dalla versione mostrata nel footer.
- **Precondizioni:** Applicazione caricata nel browser.
- **Criteri di accettazione (verificabili):**
  - **Dato** il selettore lingua nell'header **Quando** l'utente seleziona `IT`, `EN`, `ES` o `FR` **Allora** tutta l'interfaccia (inclusa Guida e messaggi di validazione client) si aggiorna immediatamente e la scelta è salvata in `localStorage`.
  - **Dato** il selettore tema nell'header **Quando** l'utente alterna Light/Dark **Allora** il tema cambia senza flicker (`data-theme` su `<html>`) e persiste in `localStorage`.
  - **Dato** il footer dell'app **Quando** l'utente clicca sul badge versione (es. `v0.1.0`) **Allora** si apre la modale "Novità / Changelog" popolata da `GET /api/v1/changelog` (versione, data, titolo, elenco puntato modifiche).
- **Regole di validazione e limiti:** Fallback lingua: lingua browser se tra `it/en/es/fr`, altrimenti `en`.
- **Edge case noti:** Errore caricamento `/api/v1/changelog` → error state con pulsante "Riprova".

#### `FR-012` — Pagina Contatti con salvataggio DB e invio email SMTP
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_PUBLIC`, `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come utente, voglio inviare un messaggio tramite la pagina Contatti ricevendo conferma, sapendo che il messaggio è salvato nella Dashboard Admin e inoltrato via email al gestore.
- **Precondizioni:** Utente su `/contact` (raggiungibile dal footer).
- **Criteri di accettazione (verificabili):**
  - **Dato** il form Contatti compilato con nome, email valida, oggetto, messaggio e presa visione informativa privacy **Quando** l'utente clicca "Invia messaggio" **Allora** il backend valida e sanitizza rigorosamente ogni campo, salva il record in `contact_messages`, tenta l'invio SMTP all'indirizzo configurato registrandone l'esito (`email_sent`, `email_error`) e risponde `201 Created`.
  - **Dato** un invio con honeypot compilato o oltre il rate limit **Quando** raggiunge il backend **Allora** viene bloccato con `429 RATE_LIMIT_EXCEEDED` o scartato silenziosamente se bot honeypot.
  - **Dato** un temporaneo errore del server SMTP **Quando** l'utente invia il messaggio **Allora** il messaggio è comunque salvato in sicurezza su DB (`email_sent = 0`), loggato per l'admin e l'utente riceve conferma di ricezione (nessun crash 500).
- **Regole di validazione e limiti:** `senderName` 2–100 char; `senderEmail` formato RFC valido max 190 char (anti-header-injection: nessun `\r`/`\n`); `subject` 3–150 char; `message` 10–4000 char; checkbox privacy obbligatoria; rate limit stretto (`5 req / 15 min` per IP).
- **Edge case noti:** Caratteri HTML/JS nel messaggio → sanitizzati e mai renderizzati come HTML grezzo né in Dashboard Admin né nell'email (email inviata come `text/plain` o HTML rigorosamente escapato).

### 4.5 Modulo: Amministrazione e Osservabilità

#### `FR-013` — Autenticazione Amministratore dedicata
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_ADMIN`
- **User Story:** Come Amministratore, voglio accedere alla Dashboard dal link nel footer usando le credenziali protette in configurazione, con protezione contro tentativi brute-force.
- **Precondizioni:** File `backend/config/config.json` inizializzato con hash Argon2id della password admin autogenerata alla prima installazione.
- **Criteri di accettazione (verificabili):**
  - **Dato** la pagina `/admin/login` **Quando** l'admin inserisce username e password corretti **Allora** il backend verifica l'hash Argon2id, crea una sessione admin su DB, imposta un cookie `HttpOnly; Secure; SameSite=Strict`, registra l'evento in `audit_logs` e restituisce `200 OK`.
  - **Dato** credenziali errate **Quando** inviate **Allora** il backend risponde `401 UNAUTHORIZED` con messaggio generico ("Credenziali non valide"), registra il tentativo fallito in `audit_logs` e applica rate limiting (`5 tentativi / 15 min` per IP).
  - **Dato** una richiesta a `/api/v1/admin/*` senza cookie valido **Allora** il backend risponde `401 UNAUTHORIZED`.
- **Regole di validazione e limiti:** Durata sessione admin `8 ore` (sliding/rinnovabile fino a max 24h), invalidata immediatamente al logout.
- **Edge case noti:** Password admin non configurata in `config.json` → il backend fallisce allo startup (fail-fast) o blocca ogni login admin.

#### `FR-014` — Dashboard Amministratore: statistiche, pulizia sessioni, messaggi contatti e audit log
- **Priorità:** `MVP`
- **Attore/i:** `ROLE_ADMIN`
- **User Story:** Come Amministratore, voglio consultare statistiche su sessioni, ingressi e utilizzo, ispezionare e pulire le sessioni scadute, leggere/gestire/eliminare i messaggi dei contatti e consultare l'audit log.
- **Precondizioni:** Amministratore autenticato (`ROLE_ADMIN`).
- **Criteri di accettazione (verificabili):**
  - **Dato** l'admin su `/admin` **Quando** apre la dashboard **Allora** vede KPI aggregati (sessioni totali, attive, scadute, partecipanti totali e online live, turni totali/accettati, voti espressi, medie per sessione, attività ultimi 7 giorni, messaggi non letti e stato consegne SMTP), grafico trend ultimi 30 giorni, distribuzione modalità/mazzi, sessioni recenti, tabella sessioni paginata con filtri (stato/modalità/ricerca) e pulsante **"Pulisci sessioni scadute"**.
  - **Dato** una sessione nella tabella o nell'elenco recenti **Quando** l'admin clicca **"Dettagli"** **Allora** apre una modale con descrizione completa, configurazione mazzo, date di creazione/attività/scadenza, elenco partecipanti (nome scelto, ruolo, indirizzo IP, numero voti espressi, stato online/offline/bannato) e lista ordinata delle sessioni di voto/turni salvati con esito, statistiche e dettaglio voti.
  - **Dato** l'azione "Pulisci sessioni scadute" (o esecuzione cron CLI `cleanup-sessions.php`) **Quando** eseguita **Allora** elimina le sessioni con `last_activity_at < NOW() - session_expiration_days` (default `60 gg`), restituisce il conteggio rimosso e registra l'evento in `audit_logs`.
  - **Dato** la sezione Messaggi Contatti **Quando** l'admin apre un messaggio **Allora** può aggiornarne lo stato (`unread` → `read` → `archived`) o eliminarlo definitivamente (GDPR diritto alla cancellazione).
  - **Dato** la sezione Audit Log **Quando** l'admin consulta i log **Allora** visualizza la lista paginata e filtrabile per tipo evento e periodo.
- **Regole di validazione e limiti:** Paginazione obbligatoria (`pageSize` default 20, max 100); eliminazione messaggi/sessioni richiede conferma in dialog distruttivo.
- **Edge case noti:** Nessuna sessione scaduta alla pulizia → risponde `200 OK` con `deletedCount: 0`.

#### `FR-015` — Sincronizzazione real-time push via Centrifugo (multi-app) con fallback automatico al polling
- **Priorità:** `POST-MVP` *(attivata in `CR-004`)*
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`
- **User Story:** Come partecipante o moderatore in una stanza live, voglio ricevere istantaneamente gli aggiornamenti (voti, svelamento, reset, cambi turno, ingressi/ban) tramite push WebSocket/SSE senza polling continuo ogni 3 secondi, con fallback trasparente al polling se l'hub non è attivo.
- **Precondizioni:** `realtime.driver = "centrifugo"` in `backend/config/config.json` e Hub Centrifugo raggiungibile (altrimenti fallback automatico a `FR-004`).
- **Criteri di accettazione (verificabili):**
  - **Dato** una stanza attiva con `realtime.driver = "centrifugo"` **Quando** un partecipante vota o il moderatore esegue reveal/reset/cambio turno/ban **Allora** il backend pubblica in modo best-effort un evento anonimo `state_changed` sul canale `sprintdeck:room_<sha256(sessionToken)>` e i client connessi invalidano subito la query di stato senza polling ogni 3s.
  - **Dato** una stanza con Centrifugo disabilitato o temporaneamente irraggiungibile **Quando** i client operano nella stanza **Allora** il frontend torna automaticamente al polling HTTP ogni `pollingIntervalSeconds` (default `3s`) e le mutazioni REST continuano a funzionare senza errori.
  - **Dato** un partecipante connesso in modalità real-time **Quando** la tab è visibile **Allora** il client invia un heartbeat leggero (`POST /api/v1/sessions/{sessionToken}/heartbeat`) per mantenere accurato lo stato `isOnline` (`15s`).
- **Regole di validazione e limiti:** Nessun voto né PII transita su Centrifugo (pattern Push-to-Invalidate); i JWT client sono firmati HS256 e vincolati esclusivamente al canale della stanza corrente.
- **Edge case noti:** Partecipante bannato o sessione scaduta che richiede `/realtime-token` → rifiuto `403 PARTICIPANT_BANNED` / `410 SESSION_EXPIRED`.

#### `FR-016` — Storico turni e voti in Modalità Semplificata (App + Dashboard Admin)
- **Priorità:** `POST-MVP` *(attivata in `CR-005`)*
- **Attore/i:** `ROLE_MODERATOR`, `ROLE_PARTICIPANT`, `ROLE_ADMIN`
- **User Story:** Come partecipante, moderatore o amministratore, voglio che anche in modalità Semplificata i turni svelati e votati vengano salvati automaticamente ad ogni riavvio, così da poter consultare lo storico sia dalla stanza (in modo compatto e non invasivo) sia dal dettaglio sessione nella Dashboard Admin.
- **Precondizioni:** Sessione attiva (`simplified` o `complete`) con almeno un turno completato/svelato.
- **Criteri di accettazione (verificabili):**
  - **Dato** una sessione `simplified` con turno `#1` in stato `revealed` e almeno 1 voto **Quando** il Moderatore clicca **"Resetta turno"** **Allora** il backend salva `stats_snapshot_json` sul turno `#1`, mantiene intatti tutti i voti in DB e crea automaticamente `Round 2` (`voting`) impostandolo come turno attivo.
  - **Dato** una sessione `simplified` con turno ancora `voting` o con 0 voti **Quando** il Moderatore clicca **"Resetta turno"** **Allora** il turno viene resettato in place senza creare turni vuoti né esporre voti non svelati.
  - **Dato** una stanza con almeno 1 turno archiviato **Quando** un utente (Moderatore o Partecipante) opera nella stanza **Allora** vede un pannello compatto `Storico (N)` chiuso di default nella sidebar destra e un pulsante discreto `Storico (N)` nella toolbar per aprire la modale completa, senza distogliere l'attenzione dal tavolo di gioco.
  - **Dato** un Amministratore su `/admin` **Quando** apre il dettaglio di una sessione `simplified` **Allora** visualizza tutti i turni archiviati con orario, statistiche e voti individuali dei partecipanti.
- **Regole di validazione e limiti:** Massimo 200 turni per sessione; per turni in stato `voting`, il payload di stato non espone mai `votes` né `statistics`.
- **Edge case noti:** Reset ripetuti senza voti o prima dello svelamento non generano record storici superflui.

---

## 5. Flussi Critici End-to-End

### 5.1 Flusso: Creazione sessione, votazione e svelamento automatico

```mermaid
sequenceDiagram
    actor Mod as Moderatore
    actor Part as Partecipante
    participant FE as Frontend SPA
    participant BE as Backend API (PHP)
    participant DB as MariaDB

    Mod->>FE: Configura sessione e clicca "Avvia"
    FE->>BE: POST /api/v1/sessions
    BE->>DB: INSERT sessions, rounds(1..N), participants(moderator), audit_logs
    DB-->>BE: session_token (GUID), user_token
    BE-->>FE: 201 Created + stato iniziale
    FE-->>Mod: Apre /room/{session_token} + salva user_token (30gg) e prefs (120gg)

    Part->>FE: Apre link /room/{session_token} e inserisce nome
    FE->>BE: POST /api/v1/sessions/{token}/join (X-User-Token)
    BE->>DB: UPSERT participants (role=participant, last_seen_at=NOW)
    BE-->>FE: 200 OK + stato sessione

    loop Ogni 3s (configurabile)
        FE->>BE: GET /api/v1/sessions/{token}/state (X-User-Token)
        BE->>DB: UPDATE participants.last_seen_at, sessions.last_activity_at + SELECT stato
        BE-->>FE: 200 OK (stato completo + online/offline)
    end

    Mod->>FE: Seleziona carta "5"
    FE->>BE: PUT /api/v1/sessions/{token}/rounds/{id}/vote
    Part->>FE: Seleziona carta "8"
    FE->>BE: PUT /api/v1/sessions/{token}/rounds/{id}/vote
    BE->>DB: UPSERT vote + verifica tutti online hanno votato -> UPDATE round status='revealed'
    BE-->>FE: 200 OK (stato svelato + statistiche + consiglio)
```

- **Percorso principale (Happy Path):** Creazione istantanea, ingresso tramite link, votazione concorrente e svelamento automatico con statistiche e consigli.
- **Percorsi alternativi e gestione errori (Failure Modes):**
  - Partecipante bannato → `403 PARTICIPANT_BANNED`, rimozione voto e blocco UI.
  - Voto su turno già svelato → `409 ROUND_NOT_VOTING`, UI sincronizza lo stato svelato.
  - Carta non appartenente al mazzo configurato → `422 VALIDATION_ERROR`.

### 5.2 Flusso: Pagina Contatti e Gestione Amministrativa

```mermaid
sequenceDiagram
    actor User as Visitatore
    actor Admin as Amministratore
    participant FE as Frontend SPA
    participant BE as Backend API (PHP)
    participant DB as MariaDB
    participant SMTP as Server Email / SMTP

    User->>FE: Compila form /contact e invia
    FE->>BE: POST /api/v1/contact
    BE->>BE: Rate limit + validazione + sanitizzazione rigorosa
    BE->>DB: INSERT contact_messages + audit_logs
    BE->>SMTP: Invia email notifica (timeout 10s)
    SMTP-->>BE: OK / Errore
    BE->>DB: UPDATE contact_messages (email_sent, email_error)
    BE-->>FE: 201 Created

    Admin->>FE: Login /admin/login
    FE->>BE: POST /api/v1/admin/login
    BE->>BE: Verifica Argon2id + rate limit
    BE->>DB: INSERT admin_sessions + audit_logs
    BE-->>FE: 200 OK + Set-Cookie HttpOnly
    Admin->>FE: Consulta dashboard / messaggi / pulizia sessioni
    FE->>BE: GET /api/v1/admin/dashboard
    BE-->>FE: 200 OK (KPI, trend, messaggi)
```

- **Percorso principale (Happy Path):** Messaggio sanitizzato, salvato e inoltrato via email; admin autenticato gestisce statistiche e messaggi.
- **Percorsi alternativi e gestione errori (Failure Modes):**
  - Errore SMTP → messaggio salvato su DB con `email_sent = 0` ed errore tracciato; nessuna perdita dati.
  - Credenziali admin errate → `401 UNAUTHORIZED` + audit + rate limiting progressivo.

---

## 6. Regole di Business e Macchine a Stati

### 6.1 Regole di business vincolanti

| ID | Regola | Entità coinvolte | Eccezioni / Comportamento in violazione |
|---|---|---|---|
| `BR-001` | Ogni chiamata di stanza deve includere sia `session_token` (GUID valido) sia `user_token` (UUIDv4 valido). Il `user_token` dura 30 giorni in `localStorage`; le preferenze di creazione durano 120 giorni. | `sessions`, `participants` | `400 BAD_REQUEST` o `401 UNAUTHORIZED` se token mancante/malformato |
| `BR-002` | Ogni richiesta di polling/azione aggiorna `participants.last_seen_at` e `sessions.last_activity_at`. Un partecipante con `NOW() - last_seen_at > offline_timeout_seconds` (default `15s`) è considerato `offline` e non blocca lo svelamento automatico. | `participants`, `sessions` | Nessun errore; calcolo deterministico server-side in UTC |
| `BR-003` | Un partecipante bannato (`is_banned = 1`) non può votare, rientrare o leggere azioni riservate nella stessa sessione; al momento del ban il suo eventuale voto sul turno in stato `voting` viene rimosso. Il Moderatore non può bannare sé stesso. | `participants`, `votes` | `403 PARTICIPANT_BANNED`; `422 CANNOT_BAN_SELF` |
| `BR-004` | I 5 mazzi supportati sono: `fibonacci` (**default**, max predefinito `21`, scala `0, 1, 2, 3, 5, 8, 13, 21, 34, 55, 89`), `modified_fibonacci` (`0, 0.5, 1, 2, 3, 5, 8, 13, 20, 40, 100`), `powers_of_two` (`0, 1, 2, 4, 8, 16, 32, 64`), `sequential` (`0..10`), `tshirt` (`XS, S, M, L, XL, XXL`). Sono configurabili `allow_zero`, `max_value` (solo mazzi numerici o taglia max per `tshirt`), `allow_question` (`?`) e `allow_coffee` (`☕`). | `sessions`, `votes` | `422 VALIDATION_ERROR` se configurazione invalida o voto fuori mazzo |
| `BR-005` | Allo svelamento, `?` e `☕` sono esclusi da media e valore più vicino, ma mostrati nella distribuzione. Per `tshirt` non si calcola media numerica (`average = null`, `nearestDeckValue = null`). In caso di equidistanza della media tra due carte del mazzo, `nearestDeckValue` seleziona la carta superiore (stima prudenziale). | `rounds`, `votes` | Se 0 voti numerici, `average = null` e `nearestDeckValue = null` |
| `BR-006` | I consigli allo svelamento sono sempre discreti e non vincolanti: consenso unanime → conferma rapida; dispersione `spreadSteps >= 2` → suggerisce di far spiegare min e max e rivotare invece di usare la media; presenza di `?` o `☕` → suggerisce chiarimento requisiti o breve pausa. | `rounds` | Calcolato deterministicamente dal BE, mai vincolante per il Moderatore |
| `BR-007` | Lo svelamento automatico avviene quando almeno 1 partecipante `online` e non bannato ha votato e **tutti** i partecipanti `online` e non bannati hanno votato sul turno `voting`. A turno `revealed` o `accepted` nessun voto può essere inviato o modificato. | `rounds`, `votes`, `participants` | `409 ROUND_NOT_VOTING` |
| `BR-008` | Le operazioni di moderazione (`reveal`, `reset`, `ban`, creazione/navigazione/accettazione turni) sono riservate esclusivamente a `ROLE_MODERATOR` della stessa sessione. | `sessions`, `rounds`, `participants` | `403 FORBIDDEN` |
| `BR-009` | In modalità `complete`, l'accettazione di un turno richiede stato `revealed`, accetta qualsiasi carta presente nel mazzo attivo e salva `accepted_vote` e snapshot statistiche. Il Moderatore può navigare liberamente tra i turni e riaprire un turno `accepted` tramite `reset`. | `rounds`, `sessions` | `409 MODE_NOT_COMPLETE` o `409 ROUND_NOT_REVEALED` |
| `BR-010` | Una sessione è considerata scaduta quando `NOW() - last_activity_at > session_expiration_days` (default `60` giorni configurabili). Le sessioni scadute non sono più accessibili ai partecipanti e sono rimovibili dalla Dashboard Admin o dal comando CLI di pulizia. | `sessions` | `410 SESSION_EXPIRED` |
| `BR-011` | Ogni singolo campo di input ricevuto dal backend viene validato su schema stretto (tipo, lunghezza, charset, allowlist) e sanitizzato lato server contro SQLi, XSS, Header Injection e CSV Formula Injection. | Tutte | `400 BAD_REQUEST` / `422 VALIDATION_ERROR` |
| `BR-012` | L'export CSV prefissa con apice singolo (`'`) qualsiasi valore testuale che inizi con `=`, `+`, `-`, `@`, tab o CR per prevenire CSV Formula Injection in Excel/LibreOffice. | `sessions`, `rounds`, `votes` | Applicato sempre in generazione export |

### 6.2 Macchine a stati delle entità critiche

#### Ciclo di vita di `Round` (Turno)

```mermaid
stateDiagram-v2
    [*] --> voting : create_round()
    voting --> revealed : auto_reveal() / moderator_reveal()
    revealed --> voting : moderator_reset()
    voting --> voting : moderator_reset()
    revealed --> accepted : moderator_accept() [mode=complete]
    accepted --> voting : moderator_reset() [reopen]
```

| Entità | Stato iniziale | Stato destinazione | Evento / Trigger | Chi può eseguirla | Effetti collaterali |
|---|---|---|---|---|---|
| `Round` | `voting` | `revealed` | Tutti gli online hanno votato oppure click "Gira carte" | Sistema / `ROLE_MODERATOR` | Calcolo statistiche e consigli; `audit_logs` (`round.revealed`) |
| `Round` | `revealed` | `voting` | Click "Resetta turno" | `ROLE_MODERATOR` | Eliminazione voti del turno; `accepted_vote = NULL`; `audit_logs` (`round.reset`) |
| `Round` | `revealed` | `accepted` | Click "Accetta voto" (solo `complete`) | `ROLE_MODERATOR` | Salva `accepted_vote` e `stats_snapshot_json`; `audit_logs` (`round.accepted`) |
| `Round` | `accepted` | `voting` | Click "Resetta turno" (riapertura) | `ROLE_MODERATOR` | Elimina voti, azzera `accepted_vote` e `stats_snapshot_json`; `audit_logs` (`round.reset`) |

#### Ciclo di vita di `ContactMessage`

| Entità | Stato iniziale | Stato destinazione | Evento / Trigger | Chi può eseguirla | Effetti collaterali |
|---|---|---|---|---|---|
| `ContactMessage` | `unread` | `read` | Apertura / segna come letto | `ROLE_ADMIN` | Aggiorna `updated_at` |
| `ContactMessage` | `read` / `unread` | `archived` | Archiviazione | `ROLE_ADMIN` | Aggiorna `updated_at` |
| `ContactMessage` | Qualsiasi | *(eliminato)* | Eliminazione definitiva (GDPR) | `ROLE_ADMIN` | Hard delete + `audit_logs` (`contact.deleted`) |

---

## 7. Notifiche, Comunicazioni ed Eventi di Dominio

| Evento trigger | Destinatario | Canale | Contenuto chiave / Template | Sincrono o Asincrono |
|---|---|---|---|---|
| Invio form Contatti (`FR-012`) | Indirizzo email configurato in `backend/config/config.json` | Email (SMTP / `mail()` VPS) | Mittente, email, oggetto, corpo sanitizzato in testo puro + link Dashboard Admin | Sincrono con timeout corto (`10s`) e graceful fallback (salvataggio DB garantito) |
| Mutazione stato stanza (`FR-015`) | Tutti i client connessi al canale `sprintdeck:room_<hash>` | Centrifugo Push (WebSocket / SSE) | Segnale anonimo `{ type: "state_changed", reason, ts }` (zero voti/PII) per invalidazione TanStack Query | Best-effort con timeout breve (`1.5s`) e fallback automatico al polling HTTP |

---

## 8. Requisiti Non Funzionali Quantificati (NFR)

| Categoria | Requisito / Target misurabile | Note / Impatto architetturale |
|---|---|---|
| **Scala & Volumi** | Piccola scala: 1–100 utenti contemporanei, picco stimato ~35 req/s (polling 3s su ~100 client attivi), < 50k sessioni/anno | PHP-FPM + MariaDB con indici mirati regge agevolmente > 100 req/s su singolo VPS |
| **Performance** | API `p95 < 500ms` (target `< 150ms` sul polling); LCP `< 2.5s`, CLS `< 0.1`, bundle JS iniziale `< 200KB` gzip | Query singole ottimizzate senza N+1; asset carte `.webp` compressi e cachati con `Cache-Control: immutable` |
| **Disponibilità (SLA)** | Best effort (breve manutenzione pianificata accettabile) | Deploy rapido via `dist/install.sh`, rollback < 5 min |
| **Integrità / Consistenza** | Consistenza forte ACID su voti, svelamento automatico e accettazione turno | Transazioni MariaDB InnoDB con row-lock (`SELECT ... FOR UPDATE`) su `rounds` durante voto/reveal |
| **Localizzazione (i18n/l10n)** | 4 lingue: `IT`, `EN`, `ES`, `FR`; timezone `Europe/Rome` in UI (date salvate in UTC nel DB) | `i18next` con file JSON per lingua; formattazione via `Intl.DateTimeFormat` / `Intl.NumberFormat` |
| **Accessibilità** | Buone pratiche standard allineate a WCAG 2.1 AA (navigazione tastiera, contrasto `≥ 4.5:1`, focus ring visibile) | Componenti accessibili, `aria-live` per aggiornamenti stato svelamento, `prefers-reduced-motion` |
| **Compatibilità** | Ultimi 2 major di Chrome, Firefox, Safari, Edge; iOS Safari 16+, Chrome Android 12+ | Responsive mobile-first (`375px` → `1440px+`) |
| **Retention dati** | Sessioni inattive scadono dopo `60 gg` (configurabile); `user_token` locale `30 gg`; preferenze locali `120 gg`; audit log `365 gg` | Pulizia manuale da Dashboard Admin + script CLI schedulabile via cron |

---

## 9. Questioni Aperte

Nessuna questione bloccante aperta per l'avvio della Fase 2. Eventuali dettagli SMTP specifici del VPS (`LuigiFiorelli`) verranno configurati in `backend/config/config.json` al deploy (il template supporta sia SMTP autenticato sia `mail()` locale).
