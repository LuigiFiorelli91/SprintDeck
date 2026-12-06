# DESIGN SPEC — Specifica di Design, UI/UX e Design System

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO | NON APPLICABILE]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `request.md`, `functional-spec.md`, `mockup/mockup.md` *(se presente)*

> **Scopo:** essere la **Single Source of Truth (SSOT)** per l'identità visiva,
> il Design System, i design token, il layout, i componenti UI, i pattern UX,
> il microcopy e l'accessibilità visiva dell'applicazione. Elimina ogni
> ambiguità estetica e di interazione prima dello sviluppo.
>
> **Istruzioni per l'AI:**
> - Se l'applicazione **non ha interfaccia grafica** (es. solo API,
>   microservizio, CLI pura, bot senza mini-app), imposta lo stato a
>   `NON APPLICABILE` e indica il motivo subito sotto, senza lasciare segnaposto
>   `[...]`.
> - **Niente descrizioni vaghe:** non scrivere "un blu moderno" o "spaziatura
>   gradevole"; definisci sempre **valori concreti e implementabili** (codici
>   colore HEX/OKLCH, scala tipografica in `rem`/`px`, token CSS, breakpoint,
>   durate in `ms`, varianti e stati dei componenti).
> - **Confine SSOT con `architecture-frontend.md`:** questo file definisce
>   *come appare e si comporta visivamente/funzionalmente* l'interfaccia (token,
>   palette, tipografia, layout, componenti, stati visivi, UX writing, motion,
>   a11y visiva). `architecture-frontend.md` definisce *come è implementato il
>   client nel codice* (framework, routing, state management, data fetching,
>   test) e fa riferimento a questo documento senza duplicarne i token.
> - **Mockup in `architecture/mockup/`:** se l'utente ha fornito wireframe o schizzi in
>   `mockup/mockup.md`, usali come **indicazione generale** di layout e
>   funzionalità (non pixel-perfect) e traccia nella Sezione 3.3 le
>   ottimizzazioni visive/UX introdotte. Se l'utente **non ha fornito mockup**
>   (o mancano schermate chiave), puoi generare proposte di mockup direttamente
>   in `architecture/mockup/` (`ai-<schermata>.*`), registrarle in
>   `mockup/mockup.md` come `Proposta AI` e mapparle qui nella Sezione 3.3.
> - Marca `Non applicabile — [motivo]` le sezioni non pertinenti (es. Data
>   Visualization se non ci sono grafici, Dark Mode se l'utente ha scelto solo
>   Light Mode).

---

## 1. Identità Visiva, Brand e Principi di Design

### 1.1 Direzione estetica e personalità
- **Stile visivo generale:** `[es. Minimalista editoriale | SaaS aziendale pulito e ad alta leggibilità | Consumer moderno e caldo | Dashboard operativa ad alta densità]`
- **Densità informativa target:** `[Ariosa (consumer/marketing) | Bilanciata (SaaS standard) | Compatta (backoffice/tabelle dense)]`
- **Riferimenti visivi e ispirazioni:** `[es. Linear / Stripe / Notion — indicare cosa riprendere e cosa evitare]`
- **Anti-pattern visivi da evitare:** `[es. Evitare gradienti eccessivi, ombre troppo pesanti, troppe CTA primarie nella stessa schermata, font decorativi illeggibili]`

### 1.2 Principi di design (linee guida decisionali)
*(3–5 principi concreti usati per risolvere dubbi di layout o UX durante lo sviluppo.)*
1. **`[es. Chiarezza prima della decorazione]`:** `[ogni elemento visivo deve avere uno scopo funzionale; gerarchia leggibile a colpo d'occhio]`
2. **`[es. Feedback immediato e trasparente]`:** `[ogni azione utente restituisce una risposta visiva entro 100ms e uno stato esito chiaro]`
3. **`[es. Coerenza cross-device]`:** `[stessi pattern e token tra desktop, tablet e mobile, adattando ergonomia e navigazione]`
4. **`[...]`:** `[...]`

### 1.3 Asset di brand
| Asset | Formato / Specifiche | Varianti previste | Percorso / Note |
|---|---|---|---|
| Logo principale | `[SVG vettoriale]` | `[Light / Dark / Monocromatico]` | `[es. public/assets/logo.svg — oppure "Placeholder tipografico in attesa di logo definitivo"]` |
| Marchio / Icona ridotta | `[SVG 1:1]` | `[Colore / Monocromatico]` | `[Sidebar chiusa, header mobile]` |
| Favicon & App Icons | `[ICO, SVG, PNG 192/512, Apple Touch 180]` | `[Standard]` | `[Generati in public/]` |
| Immagine OpenGraph (se Web pubblica) | `[PNG/WEBP 1200x630]` | `[Default + dinamica opzionale]` | `[Non applicabile se app dietro login]` |

---

## 2. Design Tokens (Fondamenta Visive)

### 2.1 Palette colori e token semantici
*(Usare sempre token semantici nel codice, mai colori raw sparsi nei componenti.)*

| Token semantico | Ruolo d'uso | Valore Light Mode | Valore Dark Mode *(se attivo)* | Note / Contrasto |
|---|---|---|---|---|
| `--color-bg-canvas` | Sfondo principale pagina | `[es. #F8FAFC]` | `[es. #0B0F19]` | `[Sfondo base]` |
| `--color-bg-surface` | Card, pannelli, modali | `[es. #FFFFFF]` | `[es. #111827]` | `[Superficie elevata]` |
| `--color-bg-subtle` | Sfondi secondari, hover leggeri, header tabelle | `[es. #F1F5F9]` | `[es. #1F2937]` | `[Differenziazione morbida]` |
| `--color-border-default` | Bordi card, input, divisori | `[es. #E2E8F0]` | `[es. #374151]` | `[Contrasto UI ≥ 3:1 su input]` |
| `--color-border-strong` | Bordi focus/hover o separatori forti | `[es. #CBD5E1]` | `[es. #4B5563]` | `[...]` |
| `--color-text-primary` | Titoli e testo principale | `[es. #0F172A]` | `[es. #F8FAFC]` | `[Contrasto ≥ 7:1]` |
| `--color-text-secondary` | Sottotitoli, label, metadati | `[es. #475569]` | `[es. #94A3B8]` | `[Contrasto ≥ 4.5:1]` |
| `--color-text-muted` | Placeholder, testi disabilitati, caption | `[es. #64748B]` | `[es. #64748B]` | `[Verificare ≥ 4.5:1 se informativo]` |
| `--color-brand-primary` | CTA primaria, link attivi, focus ring | `[es. #2563EB]` | `[es. #3B82F6]` | `[Contrasto testo bianco ≥ 4.5:1]` |
| `--color-brand-primary-hover` | Stato hover CTA primaria | `[es. #1D4ED8]` | `[es. #60A5FA]` | `[...]` |
| `--color-brand-secondary` | Azioni secondarie / accento | `[es. #0F172A]` | `[es. #E2E8F0]` | `[...]` |
| `--color-status-success` | Conferme, stati completati/attivi | `[es. #16A34A / bg #DCFCE7]` | `[es. #22C55E / bg #052E16]` | `[Abbinare sempre a icona/testo]` |
| `--color-status-warning` | Avvisi, azioni in sospeso | `[es. #D97706 / bg #FEF3C7]` | `[es. #F59E0B / bg #451A03]` | `[Abbinare sempre a icona/testo]` |
| `--color-status-danger` | Errori, azioni distruttive, blocchi | `[es. #DC2626 / bg #FEE2E2]` | `[es. #EF4444 / bg #450A0A]` | `[Abbinare sempre a icona/testo]` |
| `--color-status-info` | Informazioni neutre, badge informativi | `[es. #0284C7 / bg #E0F2FE]` | `[es. #38BDF8 / bg #082F49]` | `[Abbinare sempre a icona/testo]` |

### 2.2 Theming e Modalità Colore
- **Modalità supportate:** `[Solo Light | Solo Dark | Light + Dark + System (preferenza OS)]`
- **Tema di default:** `[es. System con fallback Light]`
- **Persistenza preferenza utente:** `[es. localStorage chiave "theme" + script inline anti-FOUC prima del render]`
- **Regole di adattamento Dark Mode:** `[Non invertire meccanicamente i colori; ridurre saturazione accenti, usare superfici a livelli di luminosità crescenti invece di ombre scure]`

### 2.3 Tipografia
- **Font primario (UI & Body):** `[es. Inter / Plus Jakarta Sans — fallback: system-ui, -apple-system, sans-serif]`
- **Font display / titoli *(se diverso)*:** `[Stesso del primario | es. Cal Sans / Outfit]`
- **Font monospace (codice, ID, importi tabellari):** `[es. JetBrains Mono / Fira Code — usare font-variant-numeric: tabular-nums per numeri e tabelle]`
- **Strategia caricamento font:** `[es. Self-hosted WOFF2 / next/font con font-display: swap per evitare CLS]`

| Token / Ruolo | Tag tipico | Dimensione (`rem` / `px`) | Line-height | Weight | Letter-spacing | Uso previsto |
|---|---|---|---|---|---|---|
| `display` | `h1` (hero) | `[es. 2.25rem / 36px]` | `[1.2]` | `[700]` | `[-0.025em]` | `[Landing / titoli hero]` |
| `heading-1` | `h1` | `[es. 1.75rem / 28px]` | `[1.25]` | `[700]` | `[-0.02em]` | `[Titolo pagina principale]` |
| `heading-2` | `h2` | `[es. 1.375rem / 22px]` | `[1.3]` | `[600]` | `[-0.015em]` | `[Titolo sezione]` |
| `heading-3` | `h3` | `[es. 1.125rem / 18px]` | `[1.35]` | `[600]` | `[-0.01em]` | `[Titolo card / modale]` |
| `body` | `p` | `[es. 0.9375rem / 15px]` | `[1.5]` | `[400]` | `[0]` | `[Testo corrente]` |
| `body-sm` | `p`, `td` | `[es. 0.875rem / 14px]` | `[1.45]` | `[400]` | `[0]` | `[Tabelle, descrizioni secondarie]` |
| `label` | `label`, `th` | `[es. 0.8125rem / 13px]` | `[1.4]` | `[500]` | `[0.01em]` | `[Etichette form, header colonne]` |
| `caption` | `span`, `small` | `[es. 0.75rem / 12px]` | `[1.35]` | `[400]` | `[0.01em]` | `[Helper text, timestamp, badge]` |

### 2.4 Spaziatura, Forme, Elevazioni e Z-Index
- **Unità base spaziatura:** `[es. 4px (0.25rem)]`
- **Scala spacing approvata:** `[4px (1), 8px (2), 12px (3), 16px (4), 20px (5), 24px (6), 32px (8), 40px (10), 48px (12), 64px (16)]`
- **Border Radius:**
  - `radius-sm`: `[es. 6px — badge, tag, checkbox]`
  - `radius-md`: `[es. 8px — input, bottoni, elementi menu]`
  - `radius-lg`: `[es. 12px — card, pannelli, dropdown]`
  - `radius-xl`: `[es. 16px — modali, drawer]`
  - `radius-full`: `[9999px — avatar, pill, switch]`
- **Elevazioni / Ombre:**
  - `shadow-sm`: `[es. 0 1px 2px rgba(15,23,42,0.06) — card e controlli]`
  - `shadow-md`: `[es. 0 4px 12px rgba(15,23,42,0.08) — dropdown, popover]`
  - `shadow-lg`: `[es. 0 12px 32px rgba(15,23,42,0.14) — modali, dialog]`
- **Scala `z-index` standardizzata:**
  - `z-base: 0` | `z-sticky: 10` | `z-header: 20` | `z-drawer: 30` | `z-dropdown: 40` | `z-modal: 50` | `z-toast: 60` | `z-tooltip: 70`

---

## 3. Layout, Griglia e Strategia Responsive

### 3.1 Breakpoint e Griglia
*(Approccio mobile-first salvo diversa indicazione.)*

| Breakpoint | Larghezza viewport | Colonne griglia | Gutter | Margini pagina | Max-width contenuto |
|---|---|---|---|---|---|
| `xs` (Mobile) | `< 640px` | `[4]` | `[12px]` | `[16px]` | `[100%]` |
| `sm` (Mobile large) | `≥ 640px` | `[4]` | `[16px]` | `[20px]` | `[100%]` |
| `md` (Tablet) | `≥ 768px` | `[8]` | `[16px]` | `[24px]` | `[100%]` |
| `lg` (Desktop) | `≥ 1024px` | `[12]` | `[24px]` | `[32px]` | `[1280px]` |
| `xl` (Wide) | `≥ 1280px` | `[12]` | `[24px]` | `[32px]` | `[1440px (o fluid per tabelle dense)]` |

### 3.2 Shell Applicativa e Architettura della Navigazione
- **Layout principali previsti:**
  - `AuthLayout`: `[Card centrata max-width 420px su sfondo canvas/split-screen, logo in alto, nessuna sidebar]`
  - `AppShell`: `[Sidebar sinistra fissa 240px (collassabile a 64px su desktop) + Topbar 56px con breadcrumb, ricerca rapida, notifiche e menu utente]`
  - `PublicLayout` *(se applicabile)*: `[Header sticky + contenuto centrato + footer]`
- **Adattamento Mobile / Tablet:**
  - `[es. Sidebar trasformata in Drawer laterale o Bottom Navigation (max 4–5 voci principali) su viewport < 768px]`
  - `[es. Tabelle complesse convertite in card list o con scroll orizzontale e colonna primaria sticky]`
- **Gerarchia e profondità navigazione:** `[Max 2 livelli nella sidebar; breadcrumb obbligatorio dal 2° livello di dettaglio in poi]`

### 3.3 Mappatura e Ottimizzazione dei Mockup (`architecture/mockup/`)
*(Se `architecture/mockup/` non contiene né mockup utente né proposte AI, scrivere `Non applicabile — nessun mockup previsto`.)*

| File mockup (`mockup/`) | Schermata / Rotta (`architecture-frontend.md`) | Elementi funzionali mantenuti | Ottimizzazioni visive / UX applicate |
|---|---|---|---|
| `[es. dashboard.png]` | `[/dashboard]` | `[KPI in alto, grafico andamento, lista attività recenti]` | `[Griglia responsive 4→2→1 card KPI, gerarchia tipografica, stati empty/loading, contrasto WCAG AA]` |
| `[...]` | `[...]` | `[...]` | `[...]` |

---

## 4. Catalogo Componenti e Stati Interattivi

### 4.1 Regole uniformi degli Stati Interattivi
Ogni componente interattivo DEVE implementare visivamente questi stati in modo coerente:
- **Default:** aspetto base definito dai token.
- **Hover:** variazione sfondo/bordo percepibile + `cursor: pointer` (solo su dispositivi con puntatore fine).
- **Focus-visible:** anello di focus ad alto contrasto (`outline: 2px solid var(--color-brand-primary); outline-offset: 2px`) — **mai rimuovere il focus senza sostituto visibile**.
- **Active / Pressed:** leggera variazione di tono o scala (`scale(0.98)` solo su bottoni).
- **Disabled:** opacità ridotta (`0.5`), nessuna interazione (`pointer-events: none`), `cursor: not-allowed` o `aria-disabled`.
- **Loading:** spinner integrato senza cambiare la larghezza del bottone (evita layout shift) e blocco click ripetuti.
- **Error / Invalid:** bordo `--color-status-danger`, icona di stato e messaggio inline descrittivo collegato con `aria-describedby`.
- **Selected / Active Nav:** sfondo accento morbido + indicatore visivo (bordo o testo bold) + `aria-current`.

### 4.2 Componenti Core del Design System
| Componente | Varianti previste | Dimensioni | Regole d'uso e vincoli |
|---|---|---|---|
| **Button** | `primary`, `secondary`, `outline`, `ghost`, `danger` | `sm (32px)`, `md (40px)`, `lg (48px)` | `[Max 1 bottone primary per vista/sezione; supporta icona sinistra/destra e stato loading]` |
| **Input / Textarea** | `default`, `error`, `disabled`, `readonly` | `md (40px)` | `[Label sempre visibile sopra il campo (mai solo placeholder); helper text opzionale sotto]` |
| **Select / Combobox** | `single`, `multi`, `searchable` | `md (40px)` | `[Ricerca interna obbligatoria se > 8 opzioni; navigabile da tastiera]` |
| **Checkbox / Radio / Switch** | `default`, `checked`, `indeterminate`, `disabled` | `md` | `[Switch solo per effetti immediati/toggle; Checkbox per selezioni in form con Salva]` |
| **Badge / Status Pill** | `neutral`, `brand`, `success`, `warning`, `danger`, `info` | `sm`, `md` | `[Sempre con testo leggibile e opzionale dot/icona; mai solo colore]` |
| **Card** | `default`, `interactive`, `bordered` | Padding `16px` / `24px` | `[Header opzionale, body, footer azioni]` |
| **DataTable** | `standard`, `compact`, `selectable` | Riga `44px`–`52px` | `[Header sticky, sort visibile, filtri sopra la tabella, paginazione in basso, empty/skeleton integrati]` |
| **Modal / Dialog** | `default`, `confirmation`, `destructive` | `sm (420px)`, `md (560px)`, `lg (760px)` | `[Focus trap, chiusura con Esc e backdrop (disabilitabile su form dirty), max 2 azioni nel footer]` |
| **Drawer / Sheet** | `right`, `left`, `bottom (mobile)` | `400px`–`560px` | `[Preferito ai modali per dettagli laterali, filtri avanzati o form lunghi]` |
| **Toast / Notification** | `success`, `error`, `warning`, `info` | `[Top-right / Bottom-right]` | `[Auto-dismiss 4–5s per success/info; persistente con chiusura manuale per error]` |
| **Empty / Error State** | `page-level`, `section-level`, `inline` | Centrato | `[Icona/illustrazione sobria + titolo + spiegazione breve + CTA primaria o "Riprova"]` |
| **Skeleton Loader** | `text`, `avatar`, `card`, `table-row` | Ricalca il layout reale | `[Animazione shimmer morbida, disattivata con prefers-reduced-motion]` |

### 4.3 Componenti Specifici di Dominio
*(Componenti su misura richiesti dalle funzionalità di `functional-spec.md`.)*

| Componente custom | Requisito (`FR`) | Anatomia e comportamento chiave |
|---|---|---|
| `[es. BookingCalendarCard]` | `[FR-002]` | `[Slot selezionabili con stato disponibile/occupato/selezionato, legenda chiara, responsive]` |
| `[...]` | `[...]` | `[...]` |

---

## 5. Pattern UX, Flussi e Micro-Interazioni

### 5.1 Liste, Ricerca, Filtri e Azioni
- **Barra strumenti liste:** `[Ricerca testuale a sinistra (debounce 300ms), filtri dropdown/chip al centro, CTA primaria "Nuovo ..." in alto a destra]`
- **Filtri attivi:** `[Mostrare chip rimovibili dei filtri applicati + pulsante "Azzera filtri" se almeno uno è attivo]`
- **Paginazione:** `[Paginazione numerata con selettore elementi per pagina (10/25/50) e conteggio totale visibile — oppure infinite scroll se feed]`
- **Azioni su riga / Bulk actions:** `[Azioni frequenti inline o menu kebab (...); barra azioni contestuale quando ≥ 1 riga è selezionata]`

### 5.2 Form e Inserimento Dati
- **Layout form:** `[Colonna singola max-width 640px per leggibilità; 2 colonne solo per coppie logicamente affini (es. Nome/Cognome, CAP/Città)]`
- **Campi obbligatori vs opzionali:** `[Indicare in modo uniforme (es. "(opzionale)" sui campi facoltativi se la maggioranza è obbligatoria, oppure "*" con legenda)]`
- **Posizionamento azioni form:** `[Azione secondaria ("Annulla") a sinistra/affiancata, azione primaria ("Salva ...") a destra con enfasi visiva chiara]`
- **Azioni distruttive (Elimina / Revoca):** `[Richiedere sempre conferma esplicita in Dialog distruttivo indicando l'elemento impattato e se l'azione è irreversibile]`
- **Wizard multi-step *(se applicabile)*:** `[Indicatore di progresso chiaro (step corrente / completati / residui), salvataggio stato tra step e pulsante Indietro]`

### 5.3 Stati di Sistema e Feedback
- **Caricamento iniziale:** `[Skeleton coerente con la struttura della pagina — evitare schermate bianche o spinner a schermo intero se evitabili]`
- **Caricamento parziale / mutazioni:** `[Stato loading sul bottone trigger o progress bar sottile in alto; optimistic UI solo dove definito in architecture-frontend.md]`
- **Empty State:** `[Spiega perché è vuoto (nessun dato ancora vs nessun risultato per i filtri) e offre azione immediata ("Crea primo..." o "Rimuovi filtri")]`
- **Error State:** `[Messaggio comprensibile senza codici stack/tecnici + bottone "Riprova" e/o link di ritorno]`
- **Pagine 403 / 404 / Offline:** `[Layout pulito coerente col brand, spiegazione chiara e azione di recupero]`

### 5.4 Motion e Transizioni
- **Principio:** `[Motion funzionale e discreta — guida l'attenzione e comunica relazioni spaziali senza rallentare l'utente]`
- **Durate standard:**
  - `duration-fast`: `[120ms — hover, focus, toggle]`
  - `duration-normal`: `[200ms — dropdown, tab, apertura modale/drawer]`
  - `duration-slow`: `[300ms — transizioni di pannelli ampi o espansioni]`
- **Curve easing:** `[ease-out: cubic-bezier(0.16, 1, 0.3, 1) per entrate; ease-in: cubic-bezier(0.4, 0, 1, 1) per uscite]`
- **Accessibilità motion:** `[Obbligatorio @media (prefers-reduced-motion: reduce) che riduce/azzera le animazioni non essenziali]`

---

## 6. Iconografia, Media e Data Visualization

### 6.1 Iconografia
- **Set icone:** `[es. Lucide Icons — allineato a architecture-frontend.md]`
- **Stile e spessore:** `[Outline, stroke-width 1.75px / 2px, angoli arrotondati]`
- **Dimensioni standard:** `[16px (inline/bottoni sm), 20px (navigazione/bottoni md), 24px (header/card), 32–48px (empty state)]`
- **Accessibilità icone:** `[Icone decorative con aria-hidden="true"; bottoni solo-icona sempre con aria-label e tooltip]`

### 6.2 Immagini, Avatar e Media
- **Avatar utente:** `[Circolare, fallback automatico con iniziali su sfondo deterministico accessibile]`
- **Immagini e thumbnail:** `[Aspect ratio espliciti (16:9, 4:3, 1:1) con object-fit: cover per prevenire CLS; stato fallback se immagine rotta]`

### 6.3 Data Visualization e Grafici *(se applicabile)*
*(Se l'app non prevede grafici o dashboard analitiche, scrivere `Non applicabile — nessuna visualizzazione dati grafica prevista`.)*
- **Libreria grafici:** `[es. Recharts / ECharts / Chart.js]`
- **Palette serie dati:** `[5–6 colori distinguibili anche per daltonismo (es. Okabe-Ito o palette calibrata) + pattern/label dirette dove utile]`
- **Regole grafici:** `[Titolo chiaro con unità di misura, tooltip interattivo formattato, legenda leggibile, stato vuoto gestito, responsive]`

---

## 7. UX Writing, Microcopy e Tono di Voce

### 7.1 Tono di voce e terminologia
- **Lingua principale UI:** `[es. Italiano]` *(allineata a `architecture-frontend.md` Sezione 12)*
- **Registro:** `[es. Professionale, chiaro, diretto — diamo del "tu" all'utente | Formale "Lei"]`
- **Coerenza terminologica:** `[Usare esclusivamente i termini definiti nel Glossario di functional-spec.md (es. sempre "Prenotazione", mai alternare con "Appuntamento" o "Ordine")]`

### 7.2 Regole di Microcopy
- **Pulsanti e CTA:** `[Verbo all'infinito + oggetto specifico: "Crea prenotazione", "Salva modifiche", "Elimina utente" — evitare "OK", "Invia", "Conferma" generici]`
- **Messaggi di errore:** `[Struttura: cosa è successo + come risolvere (es. "Inserisci un indirizzo email valido, es. nome@dominio.it")]`
- **Conferme azioni distruttive:** `[Esplicitare l'impatto: "Vuoi eliminare il progetto «Nome»? L'operazione è definitiva e rimuoverà tutti i dati associati."]`
- **Formattazione localizzata:** `[Date, orari, numeri, percentuali e valute formattati secondo la locale attiva (es. IT: 03/12/2026, 1.250,50 €)]`

---

## 8. Accessibilità Visiva e Usabilità (Design a11y)

- **Standard target:** `[es. WCAG 2.1 AA]` *(allineato a `request.md` e `architecture-frontend.md`)*
- **Contrasto minimo verificato:**
  - Testo normale (`< 18px` o `< 14px bold`): **`≥ 4.5:1`**
  - Testo grande (`≥ 18px` o `≥ 14px bold`) e componenti UI / icone informative / bordi input: **`≥ 3:1`**
- **Dimensione minima aree cliccabili / touch target:**
  - Mobile / Touch: **`≥ 44 × 44 px`** (con spaziatura adeguata tra elementi adiacenti)
  - Desktop: **`≥ 32–36 px`** di altezza minima per controlli interattivi
- **Indipendenza dal colore:** `[Nessuna informazione critica (errori, stati, serie grafici) è comunicata solo tramite il colore: affiancare sempre testo, icona o pattern]`
- **Zoom e ridimensionamento:** `[Layout leggibile e utilizzabile fino al 200% di zoom browser senza sovrapposizioni o perdita di contenuti]`
- **Preferenze di sistema:** `[Rispetto di prefers-color-scheme e prefers-reduced-motion]`

---

## 9. Governance del Design e Sincronizzazione con il Codice

- **Implementazione dei token nel codice:** `[es. Variabili CSS in src/styles/tokens.css mappate nel tema Tailwind/UI Kit — nessun valore colore/spacing hardcoded nei componenti]`
- **Regola di estensione del Design System:**
  1. Prima di creare un nuovo componente UI, verifica se esiste già nella Sezione 4.2 o se basta una variante.
  2. Ogni nuovo token o componente riutilizzabile introdotto in sviluppo va aggiunto prima al catalogo del Design System e documentato qui.
- **Versione e Changelog in UI:** `[Coerente con request.md Sezione 10.1 e architecture-frontend.md Sezione 6 — es. badge versione discreto nel footer sidebar, modale/pagina "Novità" con versione, data, titolo ed elenco puntato, oppure "Non applicabile"]`
- **Checklist Design QA (per l'AI sviluppatrice prima di chiudere ogni milestone UI):**
  - [ ] Tutti i colori, font, spacing e radius usano i token definiti nella Sezione 2.
  - [ ] Tutti gli stati interattivi (`hover`, `focus-visible`, `disabled`, `loading`, `error`) sono presenti e coerenti.
  - [ ] Ogni schermata gestisce `loading`, `empty` ed `error` state.
  - [ ] Layout verificato su Mobile (`375px`), Tablet (`768px`) e Desktop (`1280px+`) senza overflow orizzontali indesiderati.
  - [ ] Contrasto colori, focus tastiera e `prefers-reduced-motion` rispettati (incluso Dark Mode se attivo).

---

## 10. Questioni Aperte

- [ ] [...]
