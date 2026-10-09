# ADR 0044 — Le défaut de Main Phase ACTIVE : `first_play_activate_move`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-05
**Statut** : acceptée
**Décideur** : ⚖️ n°3 de la task-69, confirmé par Raulnet le 2026-09-05 (« le défaut ne bouge que sur un chiffre »)
**Task** : `docs/tasks/task-69-un-siege-cpu-qui-active.md`

## Contexte

Trois tasks de suite finissaient par la même phrase — « *un siège CPU n'active jamais* » —, et leurs
mesures CPU contre CPU étaient donc **muettes sur ce qu'elles avaient livré** : l'`[Equip]` de la
task-63 n'attachait rien en partie, l'XP de la task-64 était gagné et jamais dépensé, et trois
plateaux pré-montés de `.agent/plateau.md` butaient sur ce même mur.

Ce n'était pas un trou du moteur mais un **aveu nommé** : `FirstPlayThenFirstMovePolicy`
`#never-activates` écrivait que la 378 (« *The controlling player chooses **when and whether** to
activate* ») est un jugement qu'aucune ligne ne sait porter, et laissait `Activate` hors de son
`ORDER`. Le seul profil qui activait était `best_score:*`, que le ⚖️ n°1 de la task-31 interdit de
prendre pour défaut — il **perd** contre l'aveu.

## Décision

**Le défaut de Main Phase de `deck_plan` devient `first_play_activate_move`** — `[Play, Activate,
Move]`, la première offerte de chaque genre. `RiftboundSeatPolicyResolver::DEFAULT` **ne bouge pas
d'un caractère** : la colonne `game_session_seats.behaviour` porte toujours `deck_plan`, et c'est la
politique que ce profil résout pour la 410.1 qui change.

## Ce que le chiffre dit, et ce qu'il ne dit pas

360 parties, 30 graines par case, quatre paires × trois profils
(`docs/tasks/task-69-un-siege-cpu-qui-active.md#mesures`) :

| Paire | l'aveu qui n'active pas | `first_play_activate_move` | `first_play_move_activate` |
|---|---|---|---|
| Lux / Garen (référence) | 24-6 | **24-6** | **24-6** |
| Fiora / Garen (`[Equip]`) | 1-29 | **13-17** | **14-16** |
| Vex / Vex (XP) | 19-11 | 19-11 | 19-11 |
| Lee Sin / Garen | 16-14 | **17-13** | **17-13** |

La condition littérale du ⚖️ n°3 est **remplie** : « au moins aussi bien sur Lux/Garen » l'est par
**égalité stricte** — aucune activation n'y est jamais offerte, donc les trois profils y jouent la
même partie au pas près —, et « mieux sur au moins une paire à activations » l'est deux fois.

**LE CHIFFRE NE SÉPARE PAS LES DEUX ORDRES.** Ils sont identiques sur trois paires sur quatre, et
séparés par **une partie sur trente** sur la quatrième — ce que ce dépôt publie comme du bruit
depuis la task-44 (`.agent/mesures.md#duree-cpu-44-2` : « *la marge d'UNE partie sur trente est
publiée à côté, dans le bruit, et ne décide de rien* »). Choisir `first_play_move_activate` sur ce
seul écart aurait été un verdict sur du bruit.

**C'est donc la RÈGLE qui départage, et c'est la règle DÉJÀ ÉCRITE** : `#ordre` fonde `[Play, Move]`
sur le fait qu'un Move peut **couper la phase** (Contested 450 → Cleanup 323.9/323.13 → la 335 gèle
le tour, la 144.1.c interdit dès lors tout autre Move), là où jouer une carte ne le peut jamais. Le
même argument, lu une fois de plus, met l'activation **avant** le Move : la 144.2 fait de
l'épuisement le coût du Standard Move, donc une unité qui a bougé ne peut plus payer un
`exhaust:self`. Bouger d'abord peut empêcher d'activer ; activer d'abord n'empêche jamais de bouger
que l'unité qui a payé avec elle-même.

## Conséquences

- **`deck_plan` reste le défaut, et rien du contrat de base ne bouge.** À la différence du ⚖️ de la
  task-44, il n'y a **aucun obstacle structurel** : `first_play_activate_move` est une politique de
  **code**, pas un profil `measured` qu'une base fraîche ne porterait pas. `make db`, `make db-test`
  et `make db-e2e` n'ont pas une ligne à rejouer.
- **L'aveu précédent reste ATTEIGNABLE sous son nom** — `deck_plan:first_play_then_first_move` —,
  gardé comme `keep` l'est pour le mulligan : une référence, jamais un chemin mort. C'est ce qui
  rend cette mesure rejouable.
- **L'aveu n'est pas levé, il est déplacé d'un cran.** « La première activation offerte » ne répond
  ni au *quand* ni au *si* de la 378 ; ce qui a changé est qu'il existe désormais quelque chose
  contre quoi le comparer.
- **Six tests ont dû être réécrits, et aucun n'était behavioural** : les six assertaient le **nom**
  du défaut. C'est exactement ce qu'un test de défaut doit faire — rougir le jour où il bouge.
- **Ce que la mesure ne prouve PAS** est publié avec elle : Fiora/Garen mesure qu'attacher un
  Equipment vaut mieux que ne rien faire de sa Main Phase, ce qui est une propriété de la **paire**
  autant que de la politique. `.agent/moteur.md` le répète depuis la task-07 — *une mesure CPU vs
  CPU est d'abord une mesure de ce que le corpus laisse jouer*.
