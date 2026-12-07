# CR-003 — Animazioni UI Leggere e Fluide (Partecipanti, Votazioni, Reveal 3D, Nuovo Gioco e Transizioni)

- **ID:** `CR-003`
- **Track:** `COMPLEX` *(motivo: modifica trasversale su > 4 file frontend + estensione specifica `design-spec.md` Sezione 5.4)*
- **Stato:** `PROPOSTA`
- **Data creazione:** `2026-12-07`
- **Data completamento:** `—`
- **Tipo bump versione previsto:** `MINOR` (`1.2.0` → `1.3.0`)

---

## 1. Richiesta e Valore

- **Cosa cambia / cosa si aggiunge:**
  Introduzione di un sistema di animazioni UI curate, leggere e veloci, basato **esclusivamente su CSS GPU-composited (`transform`, `opacity`)** senza alcuna libreria esterna aggiuntiva (zero impatto sul bundle JS, zero lag su mobile, rispetto totale di `prefers-reduced-motion: reduce`), con durate brevi (`150ms`–`320ms`) che non bloccano mai l'interazione:
  1. **Token e utility motion (`tokens.css`, `global.css`):**
     - Token CSS di durata (`--duration-fast: 140ms`, `--duration-normal: 220ms`, `--duration-flip: 320ms`) ed easing (`--ease-out-expo`, `--ease-spring`).
     - Keyframes riutilizzabili: `page-enter`, `fade-slide-up`, `pop-in`, `participant-enter`, `card-deal-in`, `card-select-pop`, `round-enter`, `consensus-pulse`, `modal-backdrop-in`, `modal-panel-in`, `toast-in`.
  2. **Ingresso partecipanti / personaggi (`RoomPage.tsx`):**
     - Tracciamento degli ID partecipante già visti per animare (`participant-enter`, `220ms`) **solo i nuovi ingressi** nella sidebar, evitando re-animazioni inutili a ogni ciclo di polling.
     - Avatar circolare con iniziali del partecipante (come previsto da `design-spec.md` §6.2) + dot online con pulse discreto.
     - Animazione `pop-in` (`200ms`) sull'icona di spunta voto (`✓`) quando un partecipante esprime il proprio voto.
  3. **Votazioni (`PokerCard.tsx`, `RoomPage.tsx`):**
     - **Mano del giocatore:** hover lift fluido, feedback tattile `active:scale-95` e micro-bounce `card-select-pop` (`180ms`) alla selezione della carta.
     - **Tavolo da gioco:** ogni nuova carta votata entra sul tavolo con `card-deal-in` (`220ms`, leggero slide dal basso + scale) senza bloccare altri click.
  4. **Reveal delle carte e Risultati (`PokerCard.tsx`, `RoomPage.tsx`):**
     - **Flip 3D reale CSS** su `PokerCard` (`perspective: 800px`, `preserve-3d`, `rotateY(180deg)`, `backface-visibility: hidden`, durata `320ms`).
     - **Micro-stagger** controllato tra le carte al tavolo (`30ms` per carta, cappato a max `180ms` totali) così il reveal resta elegante e rapidissimo anche in stanze numerose.
     - **Statistiche e Consiglio:** ingresso morbido `fade-slide-up` (`220ms`) all'apertura dei risultati; leggero `consensus-pulse` su consenso unanime o voto finale accettato.
  5. **Nuovo gioco, cambio turno e reset (`RoomPage.tsx`, `CreateSessionPage.tsx`):**
     - Ingresso stanza (`page-enter`, `200ms`) all'avvio di una nuova sessione/gioco.
     - Cambio turno (modalità Completa) e **Reset / Riapertura turno** con transizione `round-enter` (`200ms`) sul tavolo e sul titolo del turno; chip dei nuovi turni con `pop-in`.
  6. **Altri passaggi UI dell'app (`Modal.tsx`, `AppContext.tsx`, `HomePage.tsx`, `CreateSessionPage.tsx`):**
     - **Modali:** fade backdrop (`150ms`) + zoom/slide-up del pannello (`200ms`).
     - **Toast:** slide-in fluido da destra (`200ms`).
     - **Home:** ingresso pulito hero, carte di anteprima con leggera apertura a ventaglio e hover interattivo, step card con hover lift morbido.
     - **Creazione sessione:** ingresso pagina, micro-pop delle chip anteprima mazzo e ingresso morbido dei turni iniziali aggiunti.
- **Fuori perimetro (cosa NON cambia):**
  - Nessuna nuova dipendenza npm (niente Framer Motion, GSAP o librerie pesanti).
  - Nessuna modifica a Backend, Database, contratti API o intervalli di polling.
  - Nessun ritardo artificiale (`setTimeout` bloccanti) sui flussi di voto, reveal o cambio turno.
- **Criteri di accettazione (Given / When / Then):**
  - **Dato** un partecipante che entra nella stanza **Quando** appare nella sidebar **Allora** la sua riga entra con un'animazione fluida senza ri-animare i partecipanti già presenti nei polling successivi.
  - **Dato** un turno in corso **Quando** un giocatore seleziona una carta **Allora** la carta nella mano reagisce subito e la carta coperta entra sul tavolo con animazione `card-deal-in`.
  - **Dato** carte coperte sul tavolo **Quando** il moderatore clicca "Gira carte" **Allora** le carte eseguono un flip 3D fluido (`320ms` + micro-stagger cappato a `180ms`) e il pannello statistiche appare con transizione morbida.
  - **Dato** un cambio turno o reset turno **Quando** il tavolo si aggiorna **Allora** il nuovo stato entra con transizione pulita senza scatti né ritardi bloccanti.
  - **Dato** un dispositivo con `prefers-reduced-motion: reduce` attivo **Quando** l'utente usa l'app **Allora** tutte le animazioni e i flip 3D vengono ridotti istantaneamente (`0.01ms`) garantendo piena accessibilità.

---

## 2. Impact Analysis (`architecture/`)

- [ ] `architecture/functional-spec.md` — nessun nuovo requisito funzionale o cambio di logica
- [ ] `architecture/database-schema.md` — nessuna modifica DB
- [ ] `architecture/api-spec.md` — nessuna modifica API
- [ ] `architecture/security.md` — nessun impatto su sicurezza/permessi
- [ ] `architecture/architecture-backend.md` — nessuna modifica backend
- [x] `architecture/design-spec.md` — aggiornamento Sezione 5.4 (*Motion e Transizioni*) con i nuovi token e pattern di animazione leggeri
- [ ] `architecture/architecture-frontend.md` — nessuna nuova rotta o libreria
- [ ] `architecture/infrastructure.md` — nessuna modifica infra
- [ ] `architecture/coding-standards.md` — nessuna modifica comandi/convenzioni
- [ ] `architecture/implementation-plan.md` — nessun nuovo ADR

---

## 3. Piano di Implementazione e Verifica

- [ ] **Step 1 — Aggiornamento specifica SSOT:** aggiornare `architecture/design-spec.md` (Sezione 5.4 Motion e Transizioni).
- [ ] **Step 2 — Motore CSS Motion (`tokens.css`, `global.css`):** aggiungere token motion, keyframes GPU-composited e classi utility rispettose di `prefers-reduced-motion`.
- [ ] **Step 3 — `PokerCard.tsx` con Flip 3D reale:** implementare struttura 3D a doppia faccia (fronte + dorso) con `rotateY(180deg)`, hover lift, active press, micro-stagger opzionale (`flipDelayMs`) e animazione selezione.
- [ ] **Step 4 — Animazioni Stanza Live (`RoomPage.tsx`):** animare ingresso nuovi partecipanti (tracking ID), avatar iniziali + dot online, spunta voto, carte sul tavolo (`card-deal-in`), reveal 3D con micro-stagger, statistiche/consiglio, consenso/voto accettato e transizioni nuovo turno/reset.
- [ ] **Step 5 — Animazioni App-Wide (`Modal.tsx`, `AppContext.tsx`, `HomePage.tsx`, `CreateSessionPage.tsx`):** animare apertura modali, toast, hero/anteprima carte in Home e anteprima mazzo/turni nel wizard di creazione.
- [ ] **Step 6 — Test & Verifica Meccanica:** aggiornare/aggiungere test Vitest (`App.test.tsx`), eseguire `npm run lint`, `npm run format:check`, `npm run typecheck`, `npm run test:unit`, `npm run build` e `python harness/scripts/validate_harness.py --mode all --require-approved`.
- [ ] **Step 7 — Chiusura & Versioning:** bump versione a `1.3.0` (`VERSION`, `changelog.json`, `frontend/package.json`), aggiornare `architecture/state/progress.md`, marcare questo piano `COMPLETATA` e registrare la voce in `architecture/changes/HISTORY.md`.
