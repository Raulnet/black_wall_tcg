# Suivi — l'état courant, et le journal des sessions

Tenu par Fable, à chaque merge ; une page, jamais un historique. Le découpage est dans
[`DECOUPAGE.md`](DECOUPAGE.md), l'avancement par étape dans [`docs/tasks/INDEX.md`](../docs/tasks/INDEX.md) (généré),
le suivi des plans 24 → 34 dans [`docs/tasks/journal-plans-24-a-34.md`](../docs/tasks/journal-plans-24-a-34.md) (clos).
Aucun `CLAUDE.md` n'importe ce fichier.

## État courant

| | |
|---|---|
| Chantier | `phase-3` |
| Étape | E0 — Préalables **fermée** (phase-3, 4/4) · E1 — étage information (phase-3, découpage proposé dans `CADRAGE.md`) · ecrans/E1 — vues paginées (1/1) |
| Task en cours | aucune — la prochaine est la task A de E1, à cadrer quand Raulnet a validé `docs/tasks/phase-3/E1-etage-information/CADRAGE.md` |
| Dernier ADR | [0165](../docs/adr/0165-profondeur-1-par-defaut.md) |
| Dernier commit `main` | `8a92b762` (239) + index et recensement |
| `make test` du dernier merge | 4 672 tests, 73 542 assertions, OK (3 notices préexistantes) — `main` après la 237 et la 239 ; `js-e2e` court 97/98 : `session-drag` « les marques retombent » rouge deux fois de suite (le tap clavier d'une rune ne s'applique pas), aucun fichier front touché depuis le dernier vert — à instruire avec le rouge intermittent de `GameSessionControllerTest` |

## Journal

Une entrée par session, datée, dix lignes au plus, la plus récente en haut.

### 2026-11-02 — 237 et 239 livrées, E0 fermée

- 237 (pagination `/decks`) mergée `c813d925` : 4 672 tests dans le worktree, page 2 vérifiée sur la pile dev (« 26–46 of 46 ») ; ADR 0162 câblé (`make db` → `deck-analyse`).
- 239 mergée `8a92b762` : ADR 0163, 0164, 0165 ; `.agent/ai.md` réécrit (la chaîne à quatre étages, zéro `ÉTAT —`), `PROJECT_GUIDELINES.md` §6-8 au présent (sources de hasard intactes), `architecture.md`, `plugin.md`, `CLAUDE.md` balayés ; grep des quatre mots 11 → 2 lignes (les deux voulues).
- **E0 fermée : 4/4.** E1 : découpage proposé (`CADRAGE.md`, cinq tasks A → E, six ⚖️) à valider par Raulnet ; Utrecht : gabarit de position et chap. 12 en FR dans `.local/utrecht/`.
- `make test` 4 672 OK sur `main` ; `js-e2e` 97/98, `session-drag` rouge ×2 (flake connu, mais deux fois de suite).
- À instruire hors task : rouge intermittent `GameSessionControllerTest` (« Card ogn-007-298 is in hand but not in the Main Deck composition ») quand les 46 listes sont en base de test.

### 2026-11-01 — 236 et 238 livrées, 237 cadrée, ADR 0161

- 236 (convertisseur riftbound.gg, huit listes d'Utrecht) mergée `d49ca4e8` : 46 decks, 0 non résolu, baseline 38 → 46, remesure 429/429, Lux/Garen identique, Azir/Viktor 0-30 sans verdict ; 46 analyses en base de dev.
- Décision Raulnet : une task à en-tête vit dans le dossier de son étape (ADR 0161) ; 238 cadrée et livrée le soir même, quatre tasks déplacées, l'index refuse un dossier qui contredit l'en-tête.
- 237 (pagination `/decks`, chantier `ecrans`) cadrée, trois ⚖️ confirmés, lancée au merge de la 238.
- Raulnet : Ok pour câbler `app:deck:analyse` dans `make db` (ADR 0162) ; livré en commit séparé sur la branche de la 237.
- Suivante à cadrer : 239, les trois ADR de la guideline §11.2 (E0) ; puis E1 avec Raulnet.

### 2026-11-01 — task-235, le workflow de la phase 3

- Cadrée le jour de l'ADR 0159 ; six ⚖️ confirmés par Raulnet, chacun sur sa recommandation (ADR 0160).
- T1 : `.claude/DECOUPAGE.md`, six README d'étape sous `docs/tasks/phase-3/`, liens de la roadmap.
- T2 : `docs/tasks/INDEX.md` généré par `tools/docs/tasks_index.py`, `make tasks-check` dans `make docs-check`.
- T4 : ce fichier ; `.local/last_task_reporting.md` recopié dans `docs/tasks/journal-plans-24-a-34.md`.
- T3 : `docs/tasks/phase-3/VALIDATION.md` et `make checklist` (`tools/docs/checklist.py`, rapatrié de Galactic Citizen).
- Mergée en fast-forward (`22ec86a9`), worktree et branche retirés, `make test` 4 632 OK ; `.local/last_task_reporting.md` reste à supprimer par Raulnet.
- Puis la 236 cadrée le même soir (`6fcb54ff`) : convertisseur riftbound.gg et huit listes d'Utrecht, E0, sept ⚖️ posés.
