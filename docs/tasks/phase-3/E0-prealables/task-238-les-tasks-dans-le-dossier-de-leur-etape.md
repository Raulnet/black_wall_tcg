# Task 238 — Les tasks dans le dossier de leur étape : le déplacement, l'index qui le vérifie, les liens réécrits

**Étape :** phase-3/E0 · **Statut :** livrée · **Dépend de :** task-235 · **Vague :** V0

**Cadrée le 2026-11-01** (Raulnet, le soir de la livraison de la 235 : « *il faut mettre les tasks dans leur folder,
exemple les tasks de la phase 3 dans chacun de leur répertoire `phase-3/E*-*`, de manière à retrouver plus facilement
à quelle étape correspond la task* » — [ADR 0161](../../../adr/0161-une-task-vit-dans-le-dossier-de-son-etape.md)). **Task
d'OUTILLAGE DOCUMENTAIRE**, sœur de la 235 : zéro `src/`, zéro Docker, `python3` sur l'hôte. Affectée à `opus-moteur`,
**à passer ENTRE la 236 et la 237** : après le merge de la 236, pour déplacer son fichier sans croiser la branche de
l'agent qui l'écrit ; avant la 237, pour que celle-ci naisse au bon endroit et que son brief porte le bon chemin.
Petite : une demi-séance.

Le fait qui la fonde est dans l'ADR : la 235 avait laissé les tasks à plat pour ne pas déplacer 234 fichiers, mais les
234 n'ont pas d'étape et ne bougent pas ; les tasks **à en-tête** sont trois, et leur dossier dit leur étape mieux qu'un
index qu'il faut ouvrir.

<a id="fichiers-238"></a>
## Ce qui existe, `fichier:ligne`

- `tools/docs/tasks_index.py:128` — `tasks_dir.glob("task-*.md")` : ne voit que la racine ; `:119` —
  `glob("*/E*/README.md")` : connaît déjà les dossiers d'étape. `:20-21` les refus actuels (étape sans README, README
  hors gabarit) ; `test_tasks_index.py` (10 tests) — les cas à étendre.
- `tools/docs/checklist.py` — exclut `INDEX.md` par sa première ligne ; les `VALIDATION.md` restent au niveau du
  chantier ; **rien à changer**, mais son test le prouve après le déplacement.
- `tools/docs/check_anchors.py` — tient tout `chemin.md#ancre` du dépôt ; c'est lui qui prouve la réécriture des liens.
- `.claude/DECOUPAGE.md#niveaux` — le schéma des quatre niveaux et la puce « Les tasks restent plates et numérotées »,
  **réécrits au présent par Fable au cadrage** (c'est fait : le fichier dit déjà la nouvelle règle) ; `#en-tete` — la
  table des champs ; `#cadrage` étape 2 — où écrire une task.
- Les trois tasks à déplacer et ce qui les lie : `docs/tasks/task-235-*.md` → `phase-3/E0-prealables/` ;
  `task-236-*.md` → `phase-3/E0-prealables/` (**après son merge**) ; `task-237-*.md` → `ecrans/E1-listes-paginees/` ;
  cette 238 elle-même → `phase-3/E0-prealables/`. Liens entrants : `.claude/SUIVI.md`, `.claude/DECOUPAGE.md`,
  `docs/adr/0160-*.md` et `0161-*.md`, `docs/tasks/INDEX.md` (régénéré), les README de E0 et de `ecrans/E1`, et les
  renvois entre les tasks elles-mêmes (la 236 cite la 235, la 237 cite la 235).
- `docs/tasks/CLAUDE.md` — le `CLAUDE.md` scoped de trois lignes qui importe la roadmap : il s'applique aux sous-dossiers,
  **rien à faire** ; `make context-size` le confirme.

<a id="tranches-238"></a>
## Tranches

**T1 — l'index connaît les dossiers** (outillage).
Livre : `tasks_index.py` balaie `task-*.md` à la racine **et** `*/E*/task-*.md` ; une task à en-tête dont le dossier ne
correspond pas à l'étape de son en-tête — ou restée à plat — fait **échouer** la génération en nommant le fichier et
les deux étapes (ADR 0161, première conséquence) ; une task sans en-tête dans un dossier d'étape échoue aussi (une task
d'étape porte un en-tête, règle de `DECOUPAGE.md`) ; les liens de l'index vers une task sont relatifs à
`docs/tasks/INDEX.md` (donc `phase-3/E0-prealables/task-235-….md`) ; le compte des sans-en-tête ne change pas (234). Tests
ajoutés : les trois refus, une task en dossier lue, l'idempotence après déplacement.
Vérifie : `python3 -m unittest discover -s tools/docs` (51 → N) ; `make tasks-check` rouge sur une task déplacée à la main
dans le mauvais dossier, puis vert.

**T2 — le déplacement et les liens** (documentaire).
Livre : `git mv` des quatre fichiers (235, 236, 237, 238) vers leur dossier — **un `git mv`, jamais une copie**, pour que
`git log --follow` garde l'historique ; chaque lien entrant réécrit (la liste de `#fichiers-238`, plus ce que
`grep -rn "task-23[5678]-" --include=*.md` trouve d'autre, `.claude/worktrees/` exclu) ; les tables `## Tasks` des deux
README passent en liens relatifs au dossier ; `make tasks-index` régénéré ; `.claude/DECOUPAGE.md#cadrage` étape 2 dit
« écrire `docs/tasks/{chantier}/E{n}-{slug}/task-NNN-*.md` » (une ligne, déjà au présent).
Vérifie : `make docs-check` vert (`check-anchors` à 0 cassée, `tasks-check` à jour) ; `git log --follow --oneline` sur la
235 montre ses commits d'avant ; `grep -rn "docs/tasks/task-23[5678]-" --include=*.md . | grep -v worktrees` vide ;
`make context-size` racine et `docs/tasks/` inchangés au chiffre près.

**Ordre** : T1 → T2, deux commits. **Prérequis matériel** : la 236 est mergée sur `main` quand T2 commence (Fable le
garantit en lançant la task après ce merge).

<a id="arbitrages-238"></a>
## ⚖️ — un seul, tranché par la décision elle-même

1. **Les 234 tasks sans en-tête** : restent à plat, non déplacées (ADR 0161, Décision). Un déplacement sans étape serait
   un classement inventé ; une task qui reprend reçoit en-tête et dossier le même jour.

## Sortie attendue

`ls docs/tasks/phase-3/E0-prealables/` montre `README.md` et les tasks 235, 236, 238 ; `ls docs/tasks/ecrans/E1-listes-paginees/`
montre `README.md` et la 237 ; `make tasks-check` refuse une task posée dans le mauvais dossier ; les 234 anciennes n'ont pas
bougé d'un octet.

## Hors périmètre — nommé

- **Déplacer ou taguer les 234 tasks d'avant la forme** ; **renuméroter** quoi que ce soit.
- **Des sous-dossiers par vague** (`V2/`) : l'étape suffit, la vague est dans l'en-tête.
- **Un `CLAUDE.md` par dossier d'étape** : celui de `docs/tasks/` couvre l'arbre.
- **Les `.claude/worktrees/`** : des copies d'agents, jamais édités depuis `main`.

## Mesures

Rejouées sur l'hôte, `python3` stdlib, avant T1 (`f9ceeee2`) et après T2.

| Mesure | Avant | Après | Écart |
|---|---|---|---|
| tests `python3 -m unittest discover -s tools/docs` | 51 | 58 | +7 : les trois refus de l'ADR 0161, un quatrième (règle 7, un numéro dans deux fichiers), une task lue en dossier, l'idempotence après déplacement, et `RepositoryTest` : aucune task à en-tête restée à plat |
| `check-anchors` | 3 051 références, 0 cassée | 3 051 références, 0 cassée | 0 — les liens réécrits gardent leurs ancres |
| `context-size` racine (`.`) | 5 fichiers, 62 018 octets | 5 fichiers, 62 018 octets | 0 |
| `context-size` `docs/tasks` | 7 fichiers, 72 417 octets | 7 fichiers, 72 417 octets | 0 — le `CLAUDE.md` de `docs/tasks/` couvre les sous-dossiers |
| tasks sans en-tête (pied de `INDEX.md`) | 234 | 234 | 0 ; les 234 fichiers à plat n'ont pas bougé d'un octet |
| fichiers déplacés (rename suivi par git) | — | 4 | 235, 236, 238 → `phase-3/E0-prealables/` ; 237 → `ecrans/E1-listes-paginees/` |
| liens réécrits | — | 18 dans 11 fichiers | `.claude/DECOUPAGE.md` 1, ADR 0160 3, ADR 0161 1, les deux README d'étape 4, les quatre tasks 4 (dont deux liens vers le README de l'étape, faux depuis la racine), `INDEX.md` 4 (régénéré) |
| `make tasks-check`, la 237 déplacée à la main dans `phase-3/E0-prealables/` | — | rouge, code 2 : « le dossier dit l'étape phase-3/E0, l'en-tête dit ecrans/E1 » | remise en place : vert |

## Journal des .agent

Aucun fichier importé n'a changé : `.agent/roadmap.md` lie les README d'étape, pas les tasks. `tasks_index.py` balaie
`task-*.md` à plat et `{chantier}/E{n}-{slug}/task-*.md`, et refuse une task dont le chemin contredit l'en-tête
(ADR 0161) ; les liens de `INDEX.md` sont relatifs à `docs/tasks/INDEX.md`.

Écarts nommés :

- **T1 seul laisse le dépôt rouge** sur ses deux tests `RepositoryTest` (et sur `make tasks-check`) : le refus « à en-tête
  restée à plat » s'applique aux quatre tasks tant que T2 ne les a pas déplacées. C'est le refus qui travaille ; T2 le
  remet au vert.
- **`.claude/SUIVI.md:14`** garde son lien vers l'ancien chemin de la 236 : le fichier est tenu par Fable, et le lien n'a
  pas d'ancre, donc `check-anchors` ne le voit pas.
- **`docs/rules-citations.md`** n'est pas régénéré : `make rules-check` est déjà rouge dans un worktree neuf, parce que le
  recensement suivi a été produit avec `docs/books/…/MathematicsOfWinningPositions_en_EN.md` présent (gitignoré, absent
  ici — 16 citations, 3 fichiers d'écart). Les quatre chemins y bougent au prochain `make rules-index GAME=riftbound`
  lancé depuis le checkout principal.
- **Ce fichier, ligne 29**, garde `docs/tasks/task-235-*.md` : c'est l'origine du déplacement décrite au cadrage, pas un
  lien.
