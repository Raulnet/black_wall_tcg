# ADR 0007 — La 472 n'est pas la seule fin de partie

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : tranché par la règle — 431.3.c.1 et 195 lues au règlement
**Task** : `docs/tasks/task-05-cleanup.md`

## Contexte

La 321 interdit un Cleanup pendant une Resolution, donc la 472 ne se constate qu'au Cleanup suivant ; restait à vérifier qu'aucune autre règle ne crée d'exception.

## Décision

Il y en a deux, réelles et écrites : la 431.3.c.1 (Burn Out, victoire immédiate) et la 195 (concession).

## Conséquences

- `BurnOut::forPlayer()` cite la 431.3.c.1 et gagne sans attendre un Cleanup.
- Le rapport s'est inversé depuis (task-07) : 0 Burn Out sur 30 parties CPU vs CPU, toutes finies par les points.
- `GameConcludesThroughCleanupTest` garde une règle que plus aucune partie réelle n'exerce, ce qui est exactement pourquoi il existe.

## Corps

### Le ⚖️ de la task-05 a une réponse, et ce n'est pas celle qu'il supposait

La question posée était : « la 321 interdit un Cleanup pendant une Resolution, donc la 472 ne se
constate qu'au Cleanup suivant — vérifier qu'aucune autre règle ne crée d'exception ». **Il y en a
deux, et elles sont réelles** (lues, pas supposées) :

| Règle | Ce qu'elle dit | Où c'est écrit |
|---|---|---|
| 194.2 / 472 | on gagne « *in a cleanup* » | `Cleanup::victoryCheck()`, sous-étape 323.1 |
| **431.3.c.1** | « *The player wins immediately, without needing to wait for a cleanup to occur.* » | `BurnOut::forPlayer()`, qui cite la règle |
| 195 | un effet l'ordonne, ou il ne reste qu'un joueur | `Boardgame::concede()` — déjà écrit, aucun effet `win_game` n'a de handler |

La 431.3.c.1 n'était pas un cas de bord au moment de la task-05 : sans Combat, aucun battlefield ne
changeait de mains, donc les points avaient une source unique (431.2.c) et **toute** fin de partie
était une suite de Burn Out. L'exception était le chemin de 100 % des parties terminées.

**Le rapport s'est inversé, et c'est mesuré (task-07, 2026-08-15) : 0 Burn Out sur 30 parties CPU vs
CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est redevenue ce que son
libellé annonce — une exception —, et c'est un renseignement à ne pas perdre : le chemin qu'un test
déroule n'est plus le chemin qu'une partie prend. `GameConcludesThroughCleanupTest` le déroule
toujours en entier, sur des decks minuscules faits pour ça, et il **garde** donc une règle que plus
aucune partie réelle n'exerce — ce qui est exactement pourquoi il existe.

## Origine

`.agent/moteur.md` (lignes 2007–2028), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
