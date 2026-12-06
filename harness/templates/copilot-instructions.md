# GitHub Copilot Instructions

Questo repository usa l'AI Harness auto-contenuto in `harness/`. Prima di
generare o modificare codice, consulta e rispetta rigorosamente:

1. [`AGENTS.md`](../AGENTS.md) — avvio rapido e regole non negoziabili.
2. [`harness/start.md`](../harness/start.md) — playbook operativo completo (SSOT).
3. [`architecture/state/progress.md`](../architecture/state/progress.md) e [`architecture/state/lessons-learned.md`](../architecture/state/lessons-learned.md) — stato corrente e lezioni apprese.
4. [`architecture/coding-standards.md`](../architecture/coding-standards.md) — convenzioni, guardrail AI e comandi standard.
5. Gli altri file in [`architecture/`](../architecture/) secondo la **Context Map** definita in `harness/start.md`.

Non deviare silenziosamente dalle specifiche, non disabilitare test o controlli
di lint, e verifica i vincoli con:
`python harness/scripts/validate_harness.py --mode all`.
