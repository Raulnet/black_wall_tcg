# ADR 0076 — La doctrine du moteur Riftbound vit dans son plugin, et `.agent/` ne porte que le générique

**Date** : 2026-09-22
**Statut** : acceptée
**Décideur** : Raulnet (décision du 2026-09-22, en cours de plan 23)
**Task** : `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md`

## Contexte

`.agent/moteur.md` est `@`-importé à chaque session et pèse 54 064 tokens — 44 % des 124 243 que
`CLAUDE.md` charge —, et il est Riftbound de la première à la dernière ligne (1 227 numéros de
règle cités), alors que `.agent/` est la doctrine du PROJET et que le `CLAUDE.md` racine s'interdit
lui-même tout numéro de règle, un second jeu héritant sinon d'une affirmation fausse pour lui.

## Décision

Tout ce qui est Riftbound dans les fichiers `@`-importés déménage **mot pour mot** sous
`src/Plugin/Riftbound/.agent/`, n'est **pas** `@`-importé là-bas, et se consulte **par ancre** via
un index généré — le mécanisme du règlement ; `.agent/` ne garde que la doctrine générique, sans
un numéro de règle.

## Conséquences

- `.agent/moteur.md`, `.agent/plateau.md` et `.agent/plan-de-deck.md` sont réécrits génériques et
  courts ; les blocs Riftbound de `.agent/routing.md` et `.agent/database.md` partent, le Core y
  garde le contrat et un lien.
- Aucune ancre ne bouge d'un caractère ; seuls les chemins des renvois changent, et
  `make check-anchors` reste le garde.
- Le `CLAUDE.md` du plugin dit comment chercher (par ancre, jamais entier), le moteur est découpé
  en un fichier par mécanique sous `src/Plugin/Riftbound/.agent/moteur/`, et `make moteur-index`
  produit `MOTEUR_INDEX.md` — un dérivé, jamais tenu à la main, le `RULES_INDEX.md` du moteur.
- Le recensement `docs/rules-citations.md` mesure la racine `.agent` : sa cible est zéro pour
  les fichiers importés.

## Corps

**On a un problème : le `moteur.md` est beaucoup trop grand, de plus celui-ci devrait être
généraliste/core et il embarque les décisions pour Riftbound qui est un moteur dédié.** — puis,
sur la proposition ci-dessous : « Il faut planifier une task pour Opus pour réduire et réorganiser
le `moteur.md`. On recommence à consommer trop de tokens. » — « Ok, je confirme. »

**Le poids.** Ce que `CLAUDE.md` importe à chaque session :

| Fichier | tokens | citations de règles |
|---|---|---|
| `.agent/moteur.md` | 54 064 | 1 227 |
| `.agent/plateau.md` | 15 320 | 152 |
| `.agent/routing.md` | 14 801 | 223 |
| `.agent/database.md` | 13 289 | 134 |
| les neuf autres + `CLAUDE.md` | 26 769 | 34 |
| **total** | **124 243** | |

`moteur.md` seul fait 44 % du contexte chargé. L'ADR 0001 l'avait déjà coupé de 470 Ko à 216 Ko
en sortant les mesures. Il a repris 60 Ko depuis, une section par task.

**La couche.** `.agent/` est censé être la doctrine du projet, et le `CLAUDE.md` racine s'interdit
lui-même tout numéro de règle, parce qu'un second jeu hériterait d'une affirmation fausse pour
lui. Les quatre fichiers du tableau en portent 1 736. `moteur.md`, `plateau.md` et
`plan-de-deck.md` sont Riftbound de la première à la dernière ligne. `routing.md` et
`database.md` sont mixtes : les tables `awaiting.detail`, `projection`, les 40 lignes de versions
de schéma et les valeurs de `session_decisions` sont Riftbound, le reste est Core.

**Le mécanisme existe déjà.** C'est celui du règlement : un `CLAUDE.md` de répertoire ne se charge
qu'en travaillant dans ce répertoire, et un document volumineux se consulte par `grep` sur une
ancre, jamais entier. Le règlement Riftbound a son index et ses 45 sections découpées pour ça. Le
moteur n'a rien de tel.

**Ce qui est décidé** :

1. **Déménagement mot pour mot** de tout ce qui est Riftbound vers `src/Plugin/Riftbound/.agent/` :
   `moteur.md`, `plateau.md`, `plan-de-deck.md` entiers, et les blocs Riftbound de `routing.md` et
   `database.md`. Rien n'est réécrit en passant, c'est la discipline de l'ADR 0001.
2. **Aucun `@`-import côté plugin.** Le `CLAUDE.md` du plugin gagne une section « État du moteur »
   qui dit comment chercher : un index d'ancres généré (`make moteur-index`, le contrat de
   `make rules-index`), et la règle « par ancre, jamais entier ». Sinon on déplace les 54 000 tokens
   sans les retirer, puisque toute task moteur travaille dans ce répertoire.
3. **Les 85 ancres ne bougent pas d'un caractère**, seuls les chemins changent dans les 102 fichiers
   qui les citent (dossiers de task, ADR, docblocks de `src/`). `make check-anchors` est le garde.
4. **`.agent/moteur.md` est réécrit générique** en une centaine de lignes : ce qu'est un pas, une
   offre puis une validation, un refus qui nomme sa règle et son code, absence ≠ vide, jamais deux
   listes, mécanique et décision découplées, écarter jamais en silence. Zéro numéro de règle, et un
   lien vers le fichier du plugin pour chaque principe. C'est la seule partie éditoriale.
5. **Le garde devient mesurable** : `docs/rules-citations.md` recense déjà la racine `.agent`
   (1 440 citations) ; la cible est zéro sur les fichiers importés.

**Les trois ⚖️, confirmés en A** : un seul `moteur.md` sous le plugin dans cette task, la découpe
par section en tranche facultative ensuite ; les cinq fichiers en une task, `moteur.md` en T1 pour
que la task puisse s'arrêter là ; `database.md` et `routing.md` scindés, le Core gardant le
contrat avec un lien vers la table Riftbound.

**Précision de Raulnet, le même jour** : « *Au besoin, comme pour le document de règles, créer un
`moteur_index.md` puis plusieurs fichiers pour différentes mécaniques, si c'est plus performant.* »
C'est plus performant par la mesure du règlement (une section ~760 tokens contre ~87 000 pour le
document entier), donc le premier ⚖️ est revu : la découpe **par mécanique** fait partie de la
task, avec `MOTEUR_INDEX.md` comme point d'entrée — le `RULES_INDEX.md` du moteur.

## Origine

Échange Raulnet / Fable du 2026-09-22 (session de reprise de la task-143), recopié depuis la
conversation ; la mesure vient de `make context-size` et de `docs/rules-citations.md` sur `main`
`f41292dd`.
