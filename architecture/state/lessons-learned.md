# LESSONS LEARNED — Memoria Evolutiva e Trappole Note

> **Scopo:** registro persistente di errori risolti, comportamenti inattesi di
> librerie/ambienti, correzioni dell'utente e pattern pratici emersi durante lo
> sviluppo.
>
> **Quando leggere:** all'avvio di ogni sessione di Fase 2 / Fase 3 (prima di
> scrivere codice).
> **Quando aggiornare:** ogni volta che un bug non ovvio viene risolto, un
> comando/libreria ha una quirk specifica del progetto, l'utente corregge una
> scelta dell'AI, o il Reviewer evidenzia un pattern ricorrente da evitare.
>
> **Regola di qualità:** mantieni ogni voce breve, azionabile e priva di rumore
> (niente romanzi; solo *Sintomo → Causa → Regola operativa*).

---

## Regole Operative Apprese

*(Aggiungi nuove voci con ID progressivo `LL-001`, `LL-002`, ... e rimuovi o sostituisci l'esempio iniziale appena hai la prima voce reale.)*

### `LL-000` — `[Esempio — rimuovere al primo inserimento reale]`
- **Data / Contesto:** `[YYYY-MM-DD — es. M1 / PostgreSQL migrations]`
- **Ambito:** `[DB | Backend | Frontend | CI | Security | Tooling]`
- **Sintomo / Errore riscontrato:** `[es. Il trigger updated_at falliva su SQLite durante i test in-memory]`
- **Causa radice:** `[es. Sintassi PostgreSQL PL/pgSQL eseguita erroneamente su adapter SQLite]`
- **Regola per le prossime sessioni:** `[es. Eseguire sempre gli integration test contro container PostgreSQL reale definito in docker-compose.yml, mai sostituire con SQLite]`
