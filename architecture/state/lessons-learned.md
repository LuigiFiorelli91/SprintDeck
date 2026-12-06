# LESSONS LEARNED — Memoria Evolutiva e Trappole Note

---

## Regole Operative Apprese

### `LL-001` — PowerShell Execution Policy su `npm.ps1` (Windows)
- **Data / Contesto:** `2026-12-06 — M0 / Tooling locale Windows`
- **Ambito:** `Tooling`
- **Sintomo / Errore riscontrato:** `npm` in PowerShell 5.1 fallisce con `PSSecurityException` su `npm.ps1`.
- **Causa radice:** Execution policy restrittiva su script `.ps1` nella macchina di sviluppo.
- **Regola per le prossime sessioni:** Invocare sempre `npm.cmd` (e `npx.cmd`) preceduto da `Set-Location frontend` nei comandi PowerShell locali.

### `LL-002` — PHPMailer 7.x richiesto da Composer Security Advisories
- **Data / Contesto:** `2026-12-06 — M0 / Backend Composer`
- **Ambito:** `Backend` / `Security`
- **Sintomo / Errore riscontrato:** `composer install` blocca `phpmailer/phpmailer ^6.9` per advisory di sicurezza su 6.x.
- **Causa radice:** Composer 2.11+ abilita di default il blocco sui pacchetti con advisory note.
- **Regola per le prossime sessioni:** Mantenere `phpmailer/phpmailer: ^7.0` (già allineato anche in `architecture/architecture-backend.md`).
