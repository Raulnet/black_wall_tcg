# ADR 0106 — Schéma 1.72 — le Power dépensé ce tour

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-01
**Statut** : acceptée
**Décideur** : cadrage de la task-168 (« *un schéma possible : la Power dépensée au registre du tour* »), aucun ⚖️ ; la forme est tranchée par l'implémentation et nommée comme écart au cadrage
**Task** : `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`

## Contexte

```
444.1. Paying a resource is the act of removing that resource from your Rune Pool.
167.   Every player's Rune Pool empties at the start of each player's Main Phase and the end of each player's turn.
364.3.a. Conditional Passive Abilities can be recognized by the occurrence of "if" or "while" …
```

`Sivir, Mercenary` (×2) : « *If you've spent at least [A][A] this turn, I have +2 [M] and [Ganking]* ». La
condition porte sur TOUT le Power retiré du Rune Pool depuis le début du tour, tous domaines confondus, pour
n'importe quelle activité. Rien ne le redérive : le pool se vide (167), et le registre du tour (1.35) ne porte
que l'Energy d'un sort, sur son `card_played` (1.42) — le cri d'un permanent part à la pose, avant tout
paiement, et une activation ne crie rien. `ComparisonConditionShape` `#le-power-nest-pas-mesure` le refusait
sous `resource_spent:power` en nommant les deux travaux : une clef et un site.

Le cadrage proposait d'inscrire la dépense **au registre du tour**. Le registre est sur le `Boardgame` ; le
seul geste qui retire du Power est `Player::spendPowerFor()`, que `RunePoolPayment` appelle pour tout
paiement et qui n'a pas le plateau.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.71 à 1.72**, une clef, ABSENTE dans le cas courant :

- **`powerSpentThisTurn`** sur un joueur — le Power qu'il a retiré de son Rune Pool depuis le début du tour,
  incrémenté par `Player::spendPowerFor()` (le site unique) et remis à zéro par `Boardgame` au MÊME endroit
  que le registre du tour, pour la même raison (les deux ont le cycle de vie du tour). Retirer un `[Add]`
  annulé n'est pas une dépense et n'y entre pas.

Le compteur vit sur le **joueur** et non dans le registre : c'est là qu'est le geste, et l'y tenir évite de
faire passer le plateau à chaque paiement. Ce qui est commun avec le registre — remis à zéro au changement de
tour — est écrit à côté de sa remise à zéro.

Un payload 1.71 se lit « ***rien de dépensé ce tour*** », lecture EXACTE : le compilateur refusait
`resource_spent:power`, aucune règle ne lisait ce fait. La relecture **LÈVE** sur une valeur qui n'est pas un
entier positif.

## Conséquences

- `PowerSpentThisTurn` lit le compteur ; elle ne lit aucune Might, donc elle peut porter la condition d'une
  passive sans relancer le point fixe de la 476.
- Le Power d'UN play (`triggering_play`) et un domaine nommé restent refusés par leur nom : aucune carte ne
  les écrit.
- Le CPU `deck_plan` ne lit pas ce compteur ; il change ce que vaut `Sivir, Mercenary` au Board, rien d'autre.
