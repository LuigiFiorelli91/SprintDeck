# Libreria di Prompt Pronti (`harness/prompts/`)

Copia e incolla il prompt corrispondente al passo o al ruolo che vuoi attivare
nel tuo agente AI (funziona con qualsiasi strumento: Claude Code, Codex, Cursor,
Copilot, Antigravity, Gemini CLI, Windsurf, ecc.).

| File | Quando usarlo | Ruolo attivato |
|---|---|---|
| [`00-brownfield-discovery.md`](./00-brownfield-discovery.md) | Progetto **già esistente** senza specifiche (reverse-engineering As-Is) | Archaeologist / Architect |
| [`01-check-request.md`](./01-check-request.md) | **Passo 2 consigliato:** compilare, rifinire e validare `architecture/request.md` | Product & Arch Coach |
| [`02-start-project.md`](./02-start-project.md) | **Passo 3:** lanciare `harness/start.md` (specifiche → avvio sviluppo) | Architect → Implementer |
| [`03-resume-development.md`](./03-resume-development.md) | Riprendere lo sviluppo in una nuova chat/sessione dalla milestone corrente | Implementer / Builder |
| [`04-milestone-review.md`](./04-milestone-review.md) | Verifica indipendente a fine milestone (nuova chat / subagent) | Reviewer / Adversarial QA |
| [`05-change-request.md`](./05-change-request.md) | Nuova funzionalità o modifica post-MVP | Maintainer / Change Manager |
| [`06-bugfix.md`](./06-bugfix.md) | Risoluzione bug con test di regressione obbligatorio | Debugger / Maintainer |
| [`07-spec-drift-audit.md`](./07-spec-drift-audit.md) | Riallineamento periodico tra codice reale e `architecture/` | Auditor |

