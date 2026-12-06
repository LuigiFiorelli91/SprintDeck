# ARCHITECTURE FRONTEND — Specifica Architetturale Lato Client

- **Stato:** `[DA COMPILARE | BOZZA | APPROVATO | NON APPLICABILE]`
- **Ultimo aggiornamento:** `[YYYY-MM-DD]`
- **Dipendenze:** `functional-spec.md`, `design-spec.md`, `api-spec.md`, `security.md`

> **Scopo:** definire stack, librerie, architettura, mappa delle schermate,
> stati UI, gestione dati, design system, accessibilità, sicurezza e test del
> lato client (Web App, PWA, App Mobile o App Desktop).
>
> **Istruzioni per l'AI:**
> - Se l'applicazione **non ha interfaccia grafica** (es. solo API, microservizio,
>   CLI pura), imposta lo stato a `NON APPLICABILE` e indica il motivo subito
>   sotto, senza lasciare segnaposto `[...]`.
> - Controlla se nella cartella `mockup/` (`mockup/mockup.md`) l'utente ha
>   fornito mockup o wireframe: collegali alle schermate nella Sezione 4.1
>   trattandoli come **indicazione generale di layout e funzioni** (spesso in
>   B/N o approssimativi) e ottimizzandoli liberamente per estetica, UX,
>   responsive design e accessibilità.
> - Adatta le sezioni al target reale (Web vs Mobile vs Desktop), marcando
>   `Non applicabile — [motivo]` le sottosezioni specifiche di altre piattaforme
>   (es. SEO su un'app desktop o backoffice privato; permessi OS su una web app).
> - La **Mappa delle Schermate e Stati UI (Sezione 4)** è fondamentale per
>   garantire che l'AI sviluppatrice non dimentichi viste, empty state o errori.

---

## 1. Stack Tecnologico e Dipendenze Chiave

### 1.1 Framework e Toolchain
- **Piattaforma target:** `[Web SPA | Web SSR/Full-Stack | PWA | Mobile Cross-Platform | Mobile Nativa | Desktop]`
- **Framework / Libreria UI:** `[es. React 19 + Next.js 15 | Vue 3 + Nuxt | Angular | React Native / Expo | Flutter | Tauri / Electron]`
- **Linguaggio e versione:** `[es. TypeScript 5.x (strict mode) | Dart 3.x | Swift / Kotlin]`
- **Build tool / Bundler:** `[es. Vite 6 | Turbopack | Metro | ...]`
- **Motivazione delle scelte (ADR):** `[es. Vedi ADR-XXX in implementation-plan.md]`

### 1.2 Librerie chiave approvate
| Categoria | Libreria / Pacchetto | Versione / Range | Ruolo preciso |
|---|---|---|---|
| Routing / Navigazione | `[...]` | `[...]` | `[Navigazione e rotte protette]` |
| Styling & UI Kit | `[es. Tailwind CSS + shadcn/ui / Radix / MUI]` | `[...]` | `[Design system e componenti accessibili]` |
| Icone | `[es. Lucide Icons]` | `[...]` | `[Set icone coerente]` |
| Server State / Fetching | `[es. TanStack Query / SWR]` | `[...]` | `[Cache, retry, invalidazione API]` |
| Client State | `[es. Zustand / Pinia / Context]` | `[...]` | `[Stato UI globale leggero]` |
| Form & Validazione | `[es. React Hook Form + Zod]` | `[...]` | `[Gestione form e validazione condivisa]` |
| Date / Numeri / i18n | `[es. date-fns / Intl / i18next]` | `[...]` | `[Formattazione localizzata]` |
| Testing | `[es. Vitest + Testing Library + Playwright]` | `[...]` | `[Unit, Component ed E2E]` |

---

## 2. Modello di Rendering, Compatibilità e Requisiti di Piattaforma

- **Modello di rendering:** `[SPA | SSR | SSG | Ibrido (RSC/ISR) | Nativo]`
- **Browser / OS supportati:** `[es. ultimi 2 major di Chrome, Firefox, Safari, Edge; iOS 16+, Android 12+; Windows 10+/macOS 13+]`
- **Supporto Responsive / Breakpoint:** `[es. Mobile-first: sm 640px, md 768px, lg 1024px, xl 1280px]`
- **Supporto Offline / PWA / Sync (se applicabile):** `[es. Non applicabile | Service Worker con cache shell | Offline queue con sync]`
- **Funzionalità native / Permessi OS (solo Mobile/Desktop):** `[es. Non applicabile | Fotocamera, Notifiche Push, Biometria, Filesystem locale]`

---

## 3. Struttura del Progetto

```text
frontend/
├── src/
│   ├── app/              # Entrypoint, router, provider globali, layout principali
│   ├── features/         # Moduli verticali per dominio (es. auth/, orders/)
│   │   └── <feature>/
│   │       ├── api/      # Hook e chiamate API tipizzate
│   │       ├── components/
│   │       ├── pages/    # Viste / schermate della feature
│   │       ├── schemas/  # Validazione form/DTO
│   │       └── types/
│   ├── components/       # Componenti UI riusabili del design system (Button, Modal, DataTable)
│   ├── lib/              # Client HTTP, formatter, logger/telemetry, utility pure
│   ├── stores/           # Stato client globale (solo se strettamente necessario)
│   ├── styles/           # Design tokens, temi, CSS globale
│   └── i18n/             # File traduzioni (se multilingua)
└── tests/                # Test E2E
```

---

## 4. Mappa delle Schermate, Routing e Stati UI

### 4.1 Mappa delle rotte / schermate
*(Ogni schermata deve essere tracciata ai requisiti `FR-XXX` di `functional-spec.md` e, se presenti, ai file di riferimento in `mockup/mockup.md` — usati come guida indicativa e ottimizzabile.)*

| Rotta / Screen | Layout | Accesso / Ruoli | Requisiti (`FR`) | Mockup (`mockup/`) | Funzionalità e azioni principali |
|---|---|---|---|---|---|
| `/login` | AuthLayout | Pubblico (redirect se autenticato) | `FR-001` | `[— / login.png]` | `[Form login, link recupero password]` |
| `/dashboard` | AppShell | Autenticato (`ROLE_...`) | `FR-002` | `[— / dashboard.png]` | `[KPI principali, attività recenti]` |
| `[...]` | `[...]` | `[...]` | `[...]` | `[...]` | `[...]` |

### 4.2 Guard di navigazione e Deep Linking
- **Rotte protette:** `[Comportamento su utente non autenticato (redirect a /login con returnUrl) e su ruolo insufficiente (pagina 403)]`
- **Pagina 404 (Not Found):** `[Schermata dedicata con azione di ritorno sicura]`
- **Deep Linking / Universal Links (solo Mobile/Desktop):** `[Non applicabile | Schema URI e gestione link]`

### 4.3 Contratto degli Stati UI Obbligatori
Ogni vista o widget che carica dati DEVE implementare in modo coerente:
- **Loading state:** `[es. Skeleton loader / spinner non bloccante su azioni secondarie; bottone disabled durante submit]`
- **Empty state:** `[Messaggio chiaro + illustrazione/icona + CTA primaria per creare il primo elemento]`
- **Error state:** `[Messaggio leggibile all'utente (mai codici tecnici grezzi) + bottone "Riprova"]`
- **Feedback azioni (Toast/Banner):** `[Conferma chiara su creazione/salvataggio/eliminazione; conferma modale su azioni distruttive]`
- **Stato Offline / Connessione persa:** `[Banner non invasivo e blocco azioni che richiedono rete]`

---

## 5. Gestione dello Stato

- **Server State (dati da API):** `[es. Gestito esclusivamente da TanStack Query — cache, background refetch, invalidazione per queryKey]`
- **Client UI State (modali, sidebar, filtri temporanei):** `[es. Stato locale di componente / Zustand solo per stato realmente trasversale]`
- **URL State:** `[Filtri di ricerca, paginazione, tab attivi e ordinamento sincronizzati nei query params dell'URL per condivisione e tasto Indietro]`
- **Persistenza locale:** `[Cosa salvare in localStorage/IndexedDB/SecureStore (es. preferenza tema/lingua) e cosa NON salvare mai (token sensibili se cookie HttpOnly, PII non necessarie)]`

---

## 6. Integrazione Design System, Stile e UX

> Identità visiva, design token, palette, tipografia, temi, layout responsive, catalogo componenti, pattern UX, motion e microcopy hanno come **SSOT** `design-spec.md`. Qui documenta come vengono integrati tecnicamente nel client.

- **Approccio CSS e libreria componenti:** [...]
- **Implementazione Design Tokens nel codice:** `[es. CSS variables in src/styles/tokens.css collegate al tema Tailwind/UI Kit, mappate 1:1 con design-spec.md Sezione 2]`
- **Theming / Dark Mode (meccanismo tecnico):** `[es. data-theme / classe .dark su <html> con script inline anti-FOUC e persistenza localStorage]`
- **Componenti riusabili core (implementazione):** `[es. Wrapper tipizzati su Radix/shadcn/ui in src/components/ conformi al catalogo in design-spec.md Sezione 4]`
- **Coerenza visiva e layout (implementazione shell):** `[Componenti AppShell/AuthLayout, drawer/bottom nav responsive coerenti con design-spec.md Sezione 3]`
- **Versione app e Changelog in UI:** `[Indicare se/dove mostrare la versione corrente (es. footer / pagina Info) e l'eventuale vista "Novità / Changelog" collegata al file/API changelog — oppure "Non applicabile — gestiti solo come file/endpoint"]`

---

## 7. Data Fetching, Tipi Condivisi e Real-Time

> Contratti API completi in `api-spec.md`.

- **Client HTTP:** `[es. wrapper tipizzato su fetch / axios con baseURL da env, interceptor X-Request-Id, gestione 401 e refresh singolo (lock contro race condition)]`
- **Condivisione tipi/contratti col backend:** `[es. pacchetto condiviso in monorepo | generazione automatica da OpenAPI schema]`
- **Strategia di caching e Optimistic UI:** `[es. staleTime configurato per risorsa; optimistic update su toggle/azioni rapide con rollback automatico in caso di errore]`
- **Real-Time (WebSocket / SSE):** `[Non applicabile | Gestione connessione autenticata, backoff di riconnessione, sincronizzazione con cache query]`

---

## 8. Form e Validazione

- **Libreria form e schema:** `[es. React Hook Form + Zod con regole allineate a api-spec.md]`
- **UX di validazione:** `[Validazione su blur/submit, messaggi di errore inline vicino al campo, focus automatico sul primo campo invalido]`
- **Mapping errori dal server (`422 VALIDATION_ERROR`):** `[Gli errori per campo restituiti dal backend vengono mappati automaticamente sui rispettivi input del form]`
- **Protezione doppio invio e modifiche non salvate:** `[Disabilitazione pulsante durante mutazione; avviso su uscita da form modificato se critico]`

---

## 9. Autenticazione, Sessione e Sicurezza Lato Client

> Specifiche di sicurezza complete in `security.md`.

- **Gestione sessione/token:** `[es. Cookie HttpOnly/SameSite gestito dal backend (nessun token in localStorage) | SecureStore su mobile]`
- **Refresh e logout:** `[Flusso automatico di refresh token; pulizia completa di cache query e store al logout]`
- **Sicurezza frontend obbligatoria:**
  - `[Nessuna variabile segreta nelle env esposte al client (es. VITE_*, NEXT_PUBLIC_*)]`
  - `[Nessun uso di dangerouslySetInnerHTML/v-html senza sanitizzazione rigorosa (es. DOMPurify)]`
  - `[Rispetto della CSP definita in security.md]`

---

## 10. Error Boundaries e Telemetria Client

- **Error Boundary globale e per sezione:** `[Schermata di fallback pulita in caso di crash runtime con opzione ricarica]`
- **Monitoraggio errori e analytics:** `[es. Sentry / PostHog / Plausible — rispettando consenso privacy se applicabile]`

---

## 11. Accessibilità (a11y)

> Requisiti visivi di contrasto, dimensioni touch target e `prefers-reduced-motion` in `design-spec.md` Sezione 8.

- **Standard target:** `[es. WCAG 2.1 AA]`
- **Requisiti operativi minimi:**
  - HTML semantico, gerarchia heading corretta (`h1`..`h6`), label esplicite su tutti gli input.
  - Navigazione completa da tastiera (`Tab`, `Enter`, `Esc`), gestione focus nei modali (focus trap) e focus ring visibile.
  - Contrasto colori ≥ 4.5:1 per testo normale e ≥ 3:1 per testo grande/componenti UI.
  - Attributi `aria-*` solo quando necessario, `alt` su immagini informative.
- **Verifica automatica:** `[es. eslint-plugin-jsx-a11y + check axe-core nei test E2E]`

---

## 12. Internazionalizzazione (i18n) e Localizzazione (l10n)

- **Lingue supportate e lingua di default:** `[es. Solo IT (con stringhe comunque pulite) | Multilingua: IT, EN]`
- **Libreria e struttura file traduzione:** [...]
- **Formattazione date, timezone, numeri e valute:** `[Conversione timestamp UTC dal backend al timezone utente/configurato tramite Intl API]`

---

## 13. SEO, Metadati e Performance

- **SEO e Metadati (solo Web pubblica):** `[Non applicabile (app dietro login) | Meta title/description dinamici, OpenGraph, sitemap.xml, robots.txt]`
- **Ottimizzazioni performance:** `[Code splitting per rotta, lazy loading componenti pesanti/grafici, ottimizzazione immagini (WebP/AVIF, dimensioni esplicite contro CLS), virtualizzazione liste lunghe]`
- **Budget e metriche target:** `[es. LCP < 2.5s, INP < 200ms, CLS < 0.1, initial JS bundle < 200KB gzip]`

---

## 14. Strategia di Test Frontend

> Convenzioni generali e comandi in `coding-standards.md`.

- **Unit test:** `[Utility, formatter, hook complessi, validatori]`
- **Component test:** `[Componenti critici e form con Testing Library verificando comportamento utente e accessibilità, non dettagli interni]`
- **End-to-End (E2E) test:** `[Flussi critici di functional-spec.md con Playwright/Cypress (o Detox/Maestro su mobile)]`

---

## 15. Build, Packaging e Distribuzione

> Pipeline CI/CD e hosting completi in `infrastructure.md`.

- **Artefatto di build:** `[es. Bundle statico / SSR server container / App Store + Play Store build / Installer Desktop]`
- **Variabili d'ambiente client-safe:** `[Rinvio alla tabella .env in infrastructure.md]`

---

## 16. Questioni Aperte

- [ ] [...]
