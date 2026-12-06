# Prompt — Passo 2: Check e Compilazione Guidata di `architecture/request.md`

```text
Leggi `harness/check-request.md` e aiutami a compilare, rifinire e validare `architecture/request.md` (tenendo conto anche di eventuali file in `architecture/mockup/`).

Segui rigorosamente i 5 passi di `harness/check-request.md`:
1. Esegui `python harness/scripts/validate_harness.py --mode request --strict-warnings` e mostrami la tabella di diagnosi rapida.
2. Segnalami eventuali ambiguità, MVP sovradimensionati o scelte incoerenti (Challenge & Defer).
3. Intervistami a blocchi brevi (3-5 domande per turno) proponendo sempre opzioni concrete con una raccomandazione.
4. Aggiorna direttamente `architecture/request.md` man mano che confermo le scelte, senza ancora scrivere codice né compilare `architecture/`.
5. Chiudi solo quando `python harness/scripts/validate_harness.py --mode request --strict-warnings` passa con 0 errori e 0 warning.
```
