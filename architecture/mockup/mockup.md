# MOCKUP — Indice dei Mockup e Wireframe (Utente e Proposte AI)

---

## Elenco dei file mockup

| Nome file (`architecture/mockup/`) | Origine (`Utente` / `Proposta AI`) | Pagina / Funzione di riferimento | Stato (`Riferimento` / `Da confermare` / `Approvato`) | Descrizione e note |
|---|---|---|---|---|
| `ai-home.html` | `Proposta AI` | Home (`/`) — Landing *SprintDeck — Planning Poker* | `Approvato` | Hero con CTA "Crea nuova sessione", anteprima mazzo `.webp` + CSS, spiegazione in 3 step, header con Guida/Lingua/Tema, footer con versione/Changelog, Contatti e link Admin |
| `ai-room.html` | `Proposta AI` | Stanza Live (`/room/:sessionToken`) | `Approvato` | Layout 2 colonne (tavolo centrale + sidebar destra partecipanti online/offline e spunta voto), barra turni modalità Completa, statistiche + consiglio discreto, mano di carte in basso |
| `ai-admin.html` | `Proposta AI` | Dashboard Admin (`/admin`) | `Approvato` | Sidebar amministrativa (KPI, Sessioni, Contatti, Audit Log), 4 card KPI, pulsante pulizia sessioni scadute, tabella sessioni paginata |

---

## Note generali sui mockup

- Stile professionale, moderno e pulito con tema **Light + Dark** selezionabile.
- Brand **`SprintDeck`** sempre accompagnato da un sottotitolo che includa **"Planning Poker"** per coerenza SEO.
- Carte del Planning Poker con illustrazioni `.webp` e valore numerico/simbolico renderizzato via CSS ben leggibile su desktop e mobile.
- I file `.html` statici sopra sono apribili direttamente nel browser per validare gerarchia visiva e layout prima di avviare la Fase 2.
