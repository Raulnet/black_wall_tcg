# Suivi — l'état courant, et le journal des sessions

Tenu par Fable, à chaque merge ; une page, jamais un historique. Le découpage est dans
[`DECOUPAGE.md`](DECOUPAGE.md), l'avancement par étape dans [`docs/tasks/INDEX.md`](../docs/tasks/INDEX.md) (généré),
le suivi des plans 24 → 34 dans [`docs/tasks/journal-plans-24-a-34.md`](../docs/tasks/journal-plans-24-a-34.md) (clos).
Aucun `CLAUDE.md` n'importe ce fichier.

## État courant

| | |
|---|---|
| Chantier | `phase-3` |
| Étape | E0 — Préalables |
| Task en cours | [task-236](../docs/tasks/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md) — cadrée, sept ⚖️ en attente de confirmation ; la 235 est livrée et mergée |
| Dernier ADR | [0160](../docs/adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md) |
| Dernier commit `main` | `6fcb54ff` |
| `make test` du dernier merge | 4 632 tests, 73 311 assertions, OK (3 notices PHPUnit préexistantes) — merge de la 235, `22ec86a9` |

## Journal

Une entrée par session, datée, dix lignes au plus, la plus récente en haut.

### 2026-11-01 — task-235, le workflow de la phase 3

- Cadrée le jour de l'ADR 0159 ; six ⚖️ confirmés par Raulnet, chacun sur sa recommandation (ADR 0160).
- T1 : `.claude/DECOUPAGE.md`, six README d'étape sous `docs/tasks/phase-3/`, liens de la roadmap.
- T2 : `docs/tasks/INDEX.md` généré par `tools/docs/tasks_index.py`, `make tasks-check` dans `make docs-check`.
- T4 : ce fichier ; `.local/last_task_reporting.md` recopié dans `docs/tasks/journal-plans-24-a-34.md`.
- T3 : `docs/tasks/phase-3/VALIDATION.md` et `make checklist` (`tools/docs/checklist.py`, rapatrié de Galactic Citizen).
- Mergée en fast-forward (`22ec86a9`), worktree et branche retirés, `make test` 4 632 OK ; `.local/last_task_reporting.md` reste à supprimer par Raulnet.
- Puis la 236 cadrée le même soir (`6fcb54ff`) : convertisseur riftbound.gg et huit listes d'Utrecht, E0, sept ⚖️ posés.
