# DESIGN SPEC — Specifica di Design, UI/UX e Design System

- **Stato:** `APPROVATO`
- **Ultimo aggiornamento:** `2026-12-07`
- **Dipendenze:** `request.md`, `functional-spec.md`, `mockup/mockup.md`

---

## 1. Identità Visiva, Brand e Principi di Design

### 1.1 Direzione estetica e personalità
- **Stile visivo generale:** Professionale, moderno e pulito (estetica SaaS contemporanea per team Agile), arricchito da carte da gioco illustrate in formato `.webp` con estetica coerente e valore numerico/simbolico nitido in CSS.
- **Densità informativa target:** Bilanciata (ariosa su Landing e Wizard; focalizzata e leggibile nella Stanza Live; ordinata e compatta nella Dashboard Admin).
- **Riferimenti visivi e ispirazioni:** Pulizia tipografica e contrasto di Linear/Stripe per controlli e dashboard, combinati con un tavolo Planning Poker caldo ma sobrio che mette al centro le carte e i partecipanti.
- **Anti-pattern visivi da evitare:** Evitare interfacce "casinò" kitsch, colori fluo a basso contrasto, animazioni lente o invasive, sovraffollamento di bottoni primari nella stessa vista.

### 1.2 Principi di design (linee guida decisionali)
1. **Stima senza attrito:** Creare o unirsi a una stanza richiede il minimo numero di click; ogni controllo primario è immediatamente riconoscibile.
2. **Leggibilità delle carte al primo sguardo:** Le illustrazioni `.webp` fungono da sfondo artistico/dorso curato, mentre il valore della carta è sempre renderizzato via CSS ad alto contrasto (`≥ 7:1`) per essere leggibile su qualunque schermo.
3. **Consigli discreti, controllo umano:** I suggerimenti su dispersione e convergenza appaiono come callout informativi sobri, mai come blocchi o popup invasivi.
4. **Coerenza cross-device e bitema:** Stessi token semantici in Light e Dark mode e pieno adattamento responsive da `375px` a `1440px+`.

### 1.3 Asset di brand

| Asset | Formato / Specifiche | Varianti previste | Percorso / Note |
|---|---|---|---|
| Logo principale | `SVG vettoriale` | `Light` / `Dark` | `frontend/public/assets/logo.svg` — affiancato sempre da **"SprintDeck"** + sottotitolo **"Planning Poker"** |
| Icona ridotta | `SVG 1:1` | `Colore` | `frontend/public/assets/logo-mark.svg` |
| Favicon & App Icons | `SVG`, `ICO`, `PNG 192/512` | `Standard` | `frontend/public/favicon.svg` |
| Carte Planning Poker | `WEBP` ottimizzati (`< 25 KB` ciascuno, aspect ratio `2:3`) | Dorso coperto (`card-back.webp`), sfondo fronte carta (`card-face-numeric.webp`, `card-face-special.webp`, `card-face-tshirt.webp`) | `frontend/public/assets/cards/` — valore sovrapposto via CSS (`ADR-010`) |

---

## 2. Design Tokens (Fondamenta Visive)

### 2.1 Palette colori e token semantici

| Token semantico | Ruolo d'uso | Valore Light Mode | Valore Dark Mode | Note / Contrasto |
|---|---|---|---|---|
| `--color-bg-canvas` | Sfondo principale pagina | `#F8FAFC` | `#0B1120` | Sfondo base neutro |
| `--color-bg-surface` | Card, pannelli, modali, sidebar | `#FFFFFF` | `#111827` | Superficie elevata |
| `--color-bg-subtle` | Sfondi secondari, tavolo, header tabelle | `#F1F5F9` | `#1E293B` | Differenziazione morbida |
| `--color-border-default` | Bordi card, input, divisori | `#E2E8F0` | `#334155` | Contrasto UI ≥ 3:1 |
| `--color-border-strong` | Bordi hover/attivi | `#CBD5E1` | `#475569` | Separatori marcati |
| `--color-text-primary` | Titoli e testo principale | `#0F172A` | `#F8FAFC` | Contrasto ≥ 12:1 |
| `--color-text-secondary` | Sottotitoli, label, metadati | `#475569` | `#94A3B8` | Contrasto ≥ 4.5:1 |
| `--color-text-muted` | Placeholder, testi secondari/offline | `#64748B` | `#64748B` | Solo per caption non critiche |
| `--color-brand-primary` | CTA primaria, carta selezionata, focus ring | `#4F46E5` | `#6366F1` | Contrasto testo bianco ≥ 4.5:1 |
| `--color-brand-primary-hover` | Hover CTA primaria | `#4338CA` | `#818CF8` | Feedback interattivo |
| `--color-brand-subtle` | Sfondo badge brand / chip attivo | `#EEF2FF` | `#1E1B4B` | Accento morbido |
| `--color-accent-teal` | Accento secondario / mazzo / grafico | `#0D9488` | `#2DD4BF` | Distinto dal brand |
| `--color-status-success` | Online, votato, turno accettato | `#16A34A` / bg `#DCFCE7` | `#22C55E` / bg `#052E16` | Abbinare a icona `✓` o testo |
| `--color-status-warning` | Consiglio dispersione, sessione in scadenza | `#B45309` / bg `#FEF3C7` | `#F59E0B` / bg `#451A03` | Abbinare a icona avviso |
| `--color-status-danger` | Ban, errori, eliminazioni distruttive | `#DC2626` / bg `#FEE2E2` | `#EF4444` / bg `#450A0A` | Abbinare a icona errore |
| `--color-status-info` | Info stato, sync polling | `#0284C7` / bg `#E0F2FE` | `#38BDF8` / bg `#082F49` | Abbinare a icona info |

### 2.2 Theming e Modalità Colore
- **Modalità supportate:** `Light` + `Dark` selezionabili dall'utente (default iniziale rilevato da `prefers-color-scheme` con fallback `Light`).
- **Persistenza preferenza utente:** `localStorage` chiave `sprintdeck_theme` (`light` | `dark`) + script inline minimale in `index.html` per applicare `data-theme` su `<html>` prima del render (zero FOUC).
- **Regole di adattamento Dark Mode:** Superfici progressive (`#0B1120` → `#111827` → `#1E293B`), bordi visibili al posto di ombre pesanti, overlay ad alto contrasto sulle carte `.webp`.

### 2.3 Tipografia
- **Font primario (UI & Body):** `Inter`, fallback `system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`.
- **Font display / titoli:** `Inter` (weight `700`/`800`, tracking stretto).
- **Font monospace (valori carte, KPI, versioni, statistiche):** `JetBrains Mono`, fallback `ui-monospace, SFMono-Regular, Menlo, monospace` con `font-variant-numeric: tabular-nums`.
- **Strategia caricamento font:** Font self-hosted WOFF2 (o `@fontsource-variable/inter` + `@fontsource/jetbrains-mono`) inclusi nel bundle Vite — zero dipendenze CDN esterne (coerente con CSP restrittiva e privacy GDPR).

| Token / Ruolo | Tag tipico | Dimensione (`rem` / `px`) | Line-height | Weight | Letter-spacing | Uso previsto |
|---|---|---|---|---|---|---|
| `display` | `h1` (hero) | `2.375rem` / `38px` | `1.15` | `800` | `-0.025em` | Titolo Hero Home |
| `heading-1` | `h1` | `1.75rem` / `28px` | `1.25` | `700` | `-0.02em` | Titolo pagine interne / Dashboard |
| `heading-2` | `h2` | `1.375rem` / `22px` | `1.3` | `600` | `-0.015em` | Titoli sezione |
| `heading-3` | `h3` | `1.0625rem` / `17px` | `1.35` | `600` | `-0.01em` | Titoli card, modali, sidebar |
| `body` | `p` | `0.9375rem` / `15px` | `1.5` | `400` | `0` | Testo corrente |
| `body-sm` | `p`, `td` | `0.875rem` / `14px` | `1.45` | `400` | `0` | Tabelle, descrizioni secondarie |
| `label` | `label`, `th` | `0.8125rem` / `13px` | `1.4` | `500` | `0.01em` | Form label, header colonne |
| `caption` | `span`, `small` | `0.75rem` / `12px` | `1.35` | `400` | `0.01em` | Badge, timestamp, stato sync |
| `card-value` | `.poker-card-val` | `1.5rem`–`1.75rem` | `1.0` | `800` | `-0.02em` | Valore CSS sovrapposto alle carte `.webp` |

### 2.4 Spaziatura, Forme, Elevazioni e Z-Index
- **Unità base spaziatura:** `4px` (`0.25rem`).
- **Scala spacing approvata:** `4, 8, 12, 16, 20, 24, 32, 40, 48, 64` px.
- **Border Radius:** `radius-sm: 6px`, `radius-md: 8px`, `radius-lg: 12px`, `radius-xl: 16px`, `radius-full: 9999px`.
- **Elevazioni / Ombre:**
  - `shadow-sm`: `0 1px 2px rgba(15, 23, 42, 0.06)`
  - `shadow-md`: `0 4px 12px rgba(15, 23, 42, 0.08)`
  - `shadow-lg`: `0 12px 32px rgba(15, 23, 42, 0.14)`
- **Scala `z-index`:** `z-base: 0` | `z-sticky: 10` | `z-header: 20` | `z-drawer: 30` | `z-dropdown: 40` | `z-modal: 50` | `z-toast: 60` | `z-tooltip: 70`.

---

## 3. Layout, Griglia e Strategia Responsive

### 3.1 Breakpoint e Griglia

| Breakpoint | Larghezza viewport | Colonne griglia | Gutter | Margini pagina | Max-width contenuto |
|---|---|---|---|---|---|
| `xs` (Mobile) | `< 640px` | `4` | `12px` | `16px` | `100%` |
| `sm` (Mobile large) | `≥ 640px` | `4` | `16px` | `20px` | `100%` |
| `md` (Tablet) | `≥ 768px` | `8` | `16px` | `24px` | `100%` |
| `lg` (Desktop) | `≥ 1024px` | `12` | `24px` | `32px` | `1280px` |
| `xl` (Wide) | `≥ 1280px` | `12` | `24px` | `32px` | `1440px` |

### 3.2 Shell Applicativa e Architettura della Navigazione
- **Layout principali previsti:**
  - `PublicLayout` (Home, Wizard creazione, Contatti, 404): Header sticky `64px` (Logo `SprintDeck — Planning Poker`, pulsante Guida, selettore lingua `IT/EN/ES/FR`, toggle tema Light/Dark) + contenuto centrato + Footer (copyright, link Guida, Contatti, badge versione cliccabile per Changelog, link Dashboard Admin).
  - `RoomLayout` (Stanza live): Topbar compatta `60px` (titolo sessione, badge modalità, pulsante "Copia link", export se `complete`, Guida, Lingua, Tema) + area 2 colonne (Stage centrale fluido con barra turni, tavolo carte, statistiche/consigli e mano di carte in basso + Sidebar destra `300px` con lista partecipanti online/offline e spunta voto). Su mobile `< 1024px` la lista partecipanti diventa un pannello collassabile/drawer o sezione impilata sotto il tavolo.
  - `AdminLayout`: Sidebar sinistra `230px` (Panoramica KPI, Sessioni, Messaggi Contatti, Audit Log, Logout) + area operativa responsiva; su mobile `< 768px` diventa drawer laterale.
  - `AuthLayout`: Card centrata `max-width: 420px` per `/admin/login`.

### 3.3 Mappatura e Ottimizzazione dei Mockup (`architecture/mockup/`)

| File mockup (`mockup/`) | Schermata / Rotta (`architecture-frontend.md`) | Elementi funzionali mantenuti | Ottimizzazioni visive / UX applicate |
|---|---|---|---|
| `ai-home.html` | `/` (Home) | Brand `SprintDeck — Planning Poker`, CTA "Crea nuova sessione", anteprima mazzo, spiegazione in 3 step, footer con versione/Contatti/Admin | Griglia responsive mobile-first, dark mode nativo, badge versione interattivo per Changelog |
| `ai-room.html` | `/room/:sessionToken` | Tavolo centrale con carte coperte/scoperte, barra turni modalità Completa, statistiche + consiglio discreto, mano in basso, lista partecipanti a destra con stato online/offline e ban | Animazione 3D card flip rispettosa di `prefers-reduced-motion`, touch target `≥ 44px` su mobile, drawer partecipanti su schermi piccoli |
| `ai-admin.html` | `/admin` | Sidebar 4 sezioni, 4 KPI card, pulsante pulizia sessioni scadute, tabelle paginate | Grafico trend 30 giorni con Recharts, filtri di ricerca e stato, dialog di conferma distruttivo per delete/cleanup |

---

## 4. Catalogo Componenti e Stati Interattivi

### 4.1 Regole uniformi degli Stati Interattivi
Ogni componente interattivo implementa: `default`, `hover`, `focus-visible` (`outline: 2px solid var(--color-brand-primary); outline-offset: 2px`), `active`, `disabled` (`opacity: 0.5`), `loading` (spinner senza layout shift), `error` (`--color-status-danger` + `aria-describedby`), `selected` (`aria-pressed` / `aria-current`).

### 4.2 Componenti Core del Design System

| Componente | Varianti previste | Dimensioni | Regole d'uso e vincoli |
|---|---|---|---|
| **Button** | `primary`, `secondary`, `outline`, `ghost`, `danger` | `sm (32px)`, `md (40px)`, `lg (48px)` | Max 1 `primary` per sezione; stato `loading` integrato |
| **Input / Textarea** | `default`, `error`, `disabled` | `md (40px)` | Label esplicita sempre sopra il campo + helper/errore sotto |
| **Select / Segmented** | `single`, `segmented` | `md (40px)` | Navigabile da tastiera; segmented control per scelta Semplificata vs Completa |
| **Checkbox / Switch** | `default`, `checked`, `disabled` | `md` | Switch per opzioni mazzo (`0`, `?`, `☕`), Checkbox per privacy contatti |
| **Badge / Status Pill** | `neutral`, `brand`, `success`, `warning`, `danger`, `info` | `sm`, `md` | Sempre testo leggibile + icona/dot |
| **Card** | `default`, `interactive`, `bordered` | Padding `16px` / `24px` | Bordo `--color-border-default`, `radius-lg` |
| **DataTable** | `standard`, `compact` | Riga `44px`–`52px` | Paginazione, empty state e skeleton integrati |
| **Modal / Dialog** | `default`, `confirmation`, `destructive`, `guide` | `sm (420px)`, `md (560px)`, `lg (780px)` | Focus trap, chiusura `Esc`, max 2 CTA nel footer |
| **Toast** | `success`, `error`, `warning`, `info` | Top-right | Auto-dismiss `4s` per success/info; chiusura manuale per error |
| **Empty / Error / Skeleton** | `page-level`, `section-level` | Centrato | Icona + titolo + spiegazione + bottone "Riprova" o CTA |

### 4.3 Componenti Specifici di Dominio

| Componente custom | Requisito (`FR`) | Anatomia e comportamento chiave |
|---|---|---|
| `PokerCard` | `FR-005` | Immagine `.webp` (`card-back.webp` coperta o `card-face-*.webp` scoperta) + overlay CSS ad alto contrasto per il valore; flip 3D fluido allo svelamento; stato selezionato sollevato nella mano |
| `DeckConfigurator` | `FR-002` | Selettore 5 mazzi, slider/select `maxValue`, switch `0`/`?`/`☕`, anteprima live delle carte risultanti e pulsante "Ripristina default" |
| `ParticipantSidebar` | `FR-004`, `FR-007` | Elenco partecipanti con dot verde/grigio (`online`/`offline`), badge `(Mod)`, icona `✓` se ha votato, voto visibile a carte scoperte e azione "Banna" visibile solo al Moderatore |
| `RoundStatsBanner` | `FR-006` | Mostra Media, Valore più vicino, Moda/distribuzione (o solo Moda per T-Shirt) e callout discreto del consiglio basato su `adviceCode` |
| `RoundsNavigator` | `FR-008` | Visibile solo in modalità `complete`: chip ordinati dei turni con stato (`voting`/`revealed`/`accepted` + voto accettato), pulsanti Prec./Succ., "+ Nuovo turno" e selettore accettazione voto finale |
| `PlanningPokerGuideModal` | `FR-010` | Modale apribile da header/footer in qualsiasi schermata con guida completa multilingua e box evidenziato su discussione e rivotazione |
| `ChangelogModal` | `FR-011` | Modale aperta dal badge versione nel footer, carica `GET /api/v1/changelog` mostrando versione, data, titolo ed elenco puntato modifiche |
| `RoomHistoryPanel` | `FR-016` | Pannello compatto collassabile nella sidebar destra (chiuso di default, ~40px) + pulsante discreto in toolbar che apre una modale read-only con lo storico dei turni archiviati (voti individuali e statistiche), progettato per non distogliere l'attenzione dal tavolo attivo |

---

## 5. Pattern UX, Flussi e Micro-Interazioni

### 5.1 Liste, Ricerca, Filtri e Azioni
- Tabelle Dashboard Admin con barra di ricerca (debounce `300ms`), filtri per stato/modalità, paginazione numerata (`20` righe default) e conferma distruttiva per eliminazione/cleanup.

### 5.2 Form e Inserimento Dati
- Layout colonna singola `max-width: 640px` su Wizard creazione e pagina Contatti; errori inline vicino al campo; bottone disabilitato durante il submit per prevenire doppi invii.

### 5.3 Stati di Sistema e Feedback
- Skeleton coerenti al caricamento iniziale; banner non invasivo di riconnessione se il polling fallisce temporaneamente; pagine 404, 410 (sessione scaduta) e 403 (bannato) pulite con CTA chiara di ritorno alla Home.

### 5.4 Motion e Transizioni
- **Principio guida:** animazioni leggere 100% CSS GPU-composited (`transform`, `opacity`), zero librerie JS di animazione, zero ritardi bloccanti sui click.
- **Token durata:** `--duration-fast: 140ms`, `--duration-normal: 220ms`, `--duration-flip: 320ms` (flip 3D carta).
- **Curve:** `--ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1)` (ingressi e transizioni), `--ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1)` (micro-pop selezione e badge).
- **Pattern animati:**
  - Ingresso nuovi partecipanti nella sidebar (`participant-enter`, solo nuovi ID, senza ri-animare al polling) + dot online con pulse discreto + pop sulla spunta voto (`✓`).
  - Votazione: hover lift e micro-pop sulla carta selezionata nella mano; `card-deal-in` quando la carta coperta entra sul tavolo.
  - Reveal: flip 3D reale (`perspective: 800px`, `rotateY(180deg)`, `backface-visibility: hidden`) con micro-stagger (`30ms`/carta, cappato a max `180ms`), seguito da ingresso morbido di statistiche/consiglio e leggero pulse celebrativo su consenso unanime o voto accettato.
  - Nuovo gioco / cambio turno / reset tavolo: transizioni `page-enter` e `round-enter` (`200ms`).
  - Modali (backdrop fade + panel zoom/slide-up), toast (slide-in da destra), anteprima carte in Home e preview mazzo nel wizard.
- **Accessibilità obbligatoria:** `@media (prefers-reduced-motion: reduce)` azzera istantaneamente durate e iterazioni di animazioni e transizioni (`0.01ms`).

---

## 6. Iconografia, Media e Data Visualization

### 6.1 Iconografia
- **Set icone:** `Lucide React` (`stroke-width: 1.75`, dimensioni `16px` / `20px` / `24px`). Icone decorative con `aria-hidden="true"`; bottoni solo-icona sempre con `aria-label`.

### 6.2 Immagini, Avatar e Media
- Carte `.webp` con `width`/`height` espliciti (`aspect-ratio: 2 / 3`) per evitare qualsiasi CLS.
- Iniziali partecipante renderizzate in badge circolare deterministico accessibile (nessun upload avatar).

### 6.3 Data Visualization e Grafici
- **Libreria grafici:** `Recharts` (usata nella Dashboard Admin per il grafico trend 30 giorni di sessioni e voti).
- **Palette serie dati:** `#4F46E5` (sessioni), `#0D9488` (partecipanti), `#D97706` (voti) — distinguibili anche in Dark Mode e per daltonismo, con tooltip formattato e stato vuoto gestito.

---

## 7. UX Writing, Microcopy e Tono di Voce

- **Lingue UI:** `IT`, `EN`, `ES`, `FR` (chiavi i18n complete senza stringhe hardcoded nei componenti).
- **Registro:** Professionale, chiaro, amichevole (in italiano si dà del "tu").
- **Coerenza terminologica:** Usare sempre i termini del Glossario di `functional-spec.md` (`Moderatore`, `Partecipante`, `Sessione`, `Turno`, `Gira carte`, `Resetta turno`).
- **CTA specifiche:** Verbo + oggetto ("Crea nuova sessione", "Copia link stanza", "Gira carte", "Accetta voto finale", "Pulisci sessioni scadute").

---

## 8. Accessibilità Visiva e Usabilità (Design a11y)

- **Standard target:** Allineato a `WCAG 2.1 AA`.
- **Contrasto minimo verificato:** `≥ 4.5:1` per testo normale, `≥ 3:1` per componenti UI/bordi, `≥ 7:1` per il valore CSS delle carte.
- **Touch target minimi:** `≥ 44 × 44 px` su mobile (incluse le carte nella mano).
- **Indipendenza dal colore:** Stato online/offline, voto espresso, turno accettato ed errori includono sempre icona o testo oltre al colore.
- **Preferenze di sistema:** Rispetto di `prefers-color-scheme` e `prefers-reduced-motion`; regione `aria-live="polite"` per annunciare lo svelamento delle carte agli screen reader.

---

## 9. Governance del Design e Sincronizzazione con il Codice

- **Implementazione dei token nel codice:** Variabili CSS in `frontend/src/styles/tokens.css` mappate nel tema Tailwind CSS v4 (`@theme`). Nessun colore esadecimale raw sparso nei componenti.
- **Versione e Changelog in UI:** Badge versione discreto nel footer (`v0.1.0`) cliccabile per aprire `ChangelogModal` alimentato da `/api/v1/changelog`.
- **Checklist Design QA:**
  - [ ] Tutti i token colore/font/spacing corrispondono alla Sezione 2.
  - [ ] Stati interattivi completi su tutti i controlli.
  - [ ] Gestiti `loading`, `empty` ed `error` state su ogni vista.
  - [ ] Verificato su Mobile (`375px`), Tablet (`768px`) e Desktop (`1280px+`) in Light e Dark Mode.
  - [ ] Contrasto, focus tastiera e `prefers-reduced-motion` verificati.

---

## 10. Questioni Aperte

Nessuna questione aperta bloccante; i wireframe `ai-home.html`, `ai-room.html` e `ai-admin.html` in `architecture/mockup/` sono pronti per la conferma utente insieme alle specifiche.
