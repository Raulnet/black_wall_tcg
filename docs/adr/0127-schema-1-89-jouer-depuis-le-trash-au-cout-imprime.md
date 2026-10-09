# ADR 0127 — Schéma 1.89 — jouer depuis le Trash au coût imprimé, sous une permission du Board

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-202 (`Endless Riches`, task dédiée décidée par Raulnet le 2026-10-07), sans ⚖️ — chaque pièce suit une règle lue ; un seul numéro de schéma d'état pour la task, CardAst inchangé.
**Task** : `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`

## Contexte

```
419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
366.1.   Passive Abilities of cards in zones that are outside of the Board will self-describe their context.
829.1.c.1. This is an alternative cost, replacing the base cost of the card, paid during finalization of playing the card.
```

`Endless Riches` (ven-022-166) — « *You may play cards from your trash.* » Le moteur ouvrait le Trash à deux familles,
chacune pour un coût qui REMPLACE l'imprimé : `[Flow]` (829, `AlternatePlayCost::Flow`, qui bannit la carte en sortie
de Chain) et la Legion Ability d'`Undying Legion` (812.1.c, `AlternatePlayCost::Legion`). L'item de Chain porte ce
champ pour une raison : trois familles jouent depuis le Trash et une seule bannit, donc l'origine ne suffit pas
(`AlternatePlayCost` `#pourquoi-un-champ`). La permission d'`Endless Riches` est la troisième famille que ce docblock
nommait déjà, sans producteur.

## Décision

**Schéma d'état 1.89** : une valeur de plus, `AlternatePlayCost::TrashPermission` (`trash_permission`,
`#le-trash-ouvert`) — la carte a été offerte depuis le Trash pour son coût IMPRIMÉ, parce qu'un objet du Board que son
contrôleur contrôle porte la permission. Ce n'est pas un coût alternatif au sens de la 829.1.c.1 (c'est l'imprimé),
mais c'est la question que le champ existe pour répondre : POUR QUOI la carte a été offerte depuis le Trash. Elle ne
bannit rien par elle-même (`LeaveChain` ne lit que `Flow`).

Un payload 1.88 se lit « ***aucune carte jouée depuis le Trash sous une permission*** », lecture EXACTE : le
compilateur refusait la carte (`static:optional:from:trash`). La relecture **LÈVE** sur une valeur inconnue
(`AlternatePlayCost::from()`).

**CardAst inchangé (2.175)** : la grammaire écrivait déjà les quatre textes de la carte ; tout le travail est au
moteur.

## Conséquences

- Les trois autres pièces de la task ne stockent rien : le Skip de la Draw Phase est une `ProcedureReplacement` relue
  à la tâche (315.4.b, 443.2), le Banish d'une zone entière une population `each` (427.1), et le passage obligé vers
  le Trash un Replacement relu au point de passage (`ZoneTransfer` `#vers-le-trash`, 369.1 / 370.1.b) — la carte
  bannie à la place est notée par `banishedBy` (427.3), clef qui existait.
- Une carte qui porte son propre coût du Trash (`[Flow]`, Legion) reste offerte pour LUI : un geste par carte.
- L'écran n'offre pas encore le geste depuis le Trash au même titre qu'une carte de main (remontée consignée dans
  `plateau.md`).
