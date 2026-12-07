# HISTORY — Storico delle Modifiche e dei Piani di Evoluzione

> **Scopo:** mantenere lo **storico cronologico e persistente** di tutte le
> modifiche apportate al progetto dopo lo scaffolding iniziale — sia le
> modifiche piccole (`SMALL`, eseguite direttamente dall'AI) sia le modifiche
> complesse (`COMPLEX`, precedute da un piano salvato in questa cartella).
>
> **Convenzione file dei piani complessi (`architecture/changes/`):**
> - Nuove feature / evoluzioni / refactoring complessi: `CR-001-<slug>.md`, `CR-002-<slug>.md`, ...
> - Bugfix complessi (multi-modulo / DB / architetturali): `BUG-001-<slug>.md`, `BUG-002-<slug>.md`, ...
> - Template di riferimento: [`harness/protocols/change-request.md`](../../harness/protocols/change-request.md).
>
> **Regola:** non eliminare mai i piani completati. Aggiungi ogni nuova voce in
> cima alla tabella sotto, in ordine cronologico inverso (più recente in alto).

---

## Registro Cronologico delle Modifiche

| ID | Data | Track | Versione | Titolo / Sintesi | Piano persistito | File `architecture/` aggiornati | Stato / Commit |
|---|---|---|---|---|---|---|---|
| `CR-005` | `2026-12-07` | `COMPLEX` | `1.5.0` | Storico turni e voti in Modalità Semplificata ad ogni riavvio (`archiveAndAdvanceRound`), vista compatta collassabile `RoomHistoryPanel` + modale in stanza, rifinitura dettaglio sessione Admin (timestamp, badge turno attivo) | [`CR-005-simplified-mode-round-history.md`](./CR-005-simplified-mode-round-history.md) | `functional-spec.md`, `database-schema.md`, `api-spec.md`, `design-spec.md`, `architecture-frontend.md`, `implementation-plan.md` | `DONE (v1.5.0)` |
| `CHG-005` | `2026-12-07` | `SMALL` | `1.4.1` | Hardening `scripts/install.sh`: warning esplicito `[WARNING]` e fallback automatico al polling HTTP (mai bloccante) se Centrifugo non è installato o non è attivo | `—` | `—` | `DONE (v1.4.1)` |
| `CR-004` | `2026-12-07` | `COMPLEX` | `1.4.0` | Notifiche push real-time con Centrifugo self-hosted multi-app (Push-to-Invalidate, `/realtime-token` JWT HS256, `/heartbeat`, fallback polling 3s, installazione condizionale in `install.sh`, template infra e README) | [`CR-004-centrifugo-realtime-push.md`](./CR-004-centrifugo-realtime-push.md) | `functional-spec.md`, `api-spec.md`, `security.md`, `architecture-backend.md`, `architecture-frontend.md`, `infrastructure.md`, `implementation-plan.md` | `DONE (v1.4.0)` |
| `CR-003` | `2026-12-07` | `COMPLEX` | `1.3.0` | Animazioni UI leggere 100% CSS (ingresso partecipanti con avatar/dot online, carte al tavolo, flip 3D al reveal con micro-stagger, transizioni nuovo gioco/turno/reset, modali, toast, Home e wizard) | [`CR-003-ui-animations.md`](./CR-003-ui-animations.md) | `design-spec.md` | `DONE (v1.3.0)` |
| `CR-002` | `2026-12-07` | `COMPLEX` | `1.2.0` | Potenziamento Dashboard Admin (KPI estesi, breakdown modalità/mazzi, sessioni recenti, filtri tabella) + Modale Dettagli Sessione (descrizione, partecipanti con IP/voti, turni salvati) + migrazione `000002` | [`CR-002-admin-dashboard-enhancements.md`](./CR-002-admin-dashboard-enhancements.md) | `functional-spec.md`, `database-schema.md`, `api-spec.md`, `security.md`, `architecture-frontend.md` | `DONE (v1.2.0)` |
| `CHG-004` | `2026-12-07` | `SMALL` | `1.1.2` | Crediti autore Luigi Fiorelli con link `luigifiorelli.it` nel footer e pagina Contatti; rimosso riferimento MIT dal footer | `—` | `—` | `DONE (v1.1.2)` |
| `CHG-003` | `2026-12-07` | `SMALL` | `1.1.1` | Aggiunta creazione database (`CREATE DATABASE IF NOT EXISTS` + `USE`) in `000001_init_schema.up.sql` e `migrate.php` | `—` | `—` | `DONE (v1.1.1)` |
| `CR-001` | `2026-12-07` | `COMPLEX` | `1.1.0` | Supporto deploy in sottopercorso `/app/sprintdeck` su `luigifiorelli.it` + CSP `script-src 'self'` | [`CR-001-subpath-deploy-luigifiorelli.md`](./CR-001-subpath-deploy-luigifiorelli.md) | `infrastructure.md`, `architecture-frontend.md`, `api-spec.md` | `DONE (v1.1.0)` |
| `CHG-002` | `2026-12-07` | `SMALL` | `1.0.2` | Etichetta "Consiglio" e nascondimento box su voto unanime o quasi | `—` | `—` | `DONE (v1.0.2)` |
| `CHG-001` | `2026-12-06` | `SMALL` | `1.0.1` | Default sistema di voto cambiato a Fibonacci classico con limite 21 | `—` | `functional-spec.md` | `DONE (v1.0.1)` |
| `INIT` | `2026-12-06` | `BASELINE` | `1.0.0` | Rilascio iniziale MVP completo (M0–M5: Backend PHP 8.3 Slim 4 + Frontend React 19 TS + Packaging `dist/` VPS) | `../implementation-plan.md` | Tutti i 10 file SSOT + 3 wireframe AI | `DONE (v1.0.0)` |
