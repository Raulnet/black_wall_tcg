# ADR 0139 — CardAst 2.181 — deux faits nommés, et trois lectures du coût dans l'instruction

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-09
**Statut** : acceptée
**Décideur** : la task-212 (plan 32, la troisième), sans ⚖️ — le cadrage annonçait « *un numéro (1.97), un ADR (0139) ;
CardAst 2.181 si la grammaire gagne une forme* », chaque carte suivant une règle lue.
**Task** : `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`

## Contexte

```
204.3.a. When Costs within Instructions appear as the first part of the effect in triggered abilities, the cost is
         taken to be the base cost of the triggered ability. It must be paid to finalize the triggered ability.
444.2.   When a player is instructed to Pay a resource, that player may remove that resource from their Rune Pool if
         it exists there. If they choose not to, the instruction is ignored.
419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
420.1.   Moving is the act of a Game Object moving between two Locations on The Board.
```

`The Waters' Wage` (rad-100-167) écrit « *If it's your turn and you played this from face down, play three ready Gold
gear tokens instead* » et `Siren's Song` (rad-098-167) « *Move an enemy unit that moved this turn* » : aucun
`NamedConditionId` ne nommait l'origine de jeu d'un objet (seul `was_played_from_hand`, nié, existait) ni un Move du tour
posé sur une candidate (seul le compte « *I have moved N times* » de la source). `Titanic Shrine` (rad-089-167) paie
« *exhaust me to draw 1* » en tête d'une déclenchée, un coût de base obligatoire qu'aucune carte n'avait encore
écrit ; `Reckless Innovator` (rad-105-167) écrit « *Pay [Chaos] to draw 1* » sans « *you may* », ce que le compilateur
lisait comme une suite imposée et refusait.

## Décision

**CardAst 2.181**, ce qu'un artefact peut désormais PORTER : les `NamedConditionId` `was_played_from_facedown` (811, de
`self`) et `has_moved_this_turn` (420.1, dans un `SelectorFilterNode.namedConditions`). Les autres formes du lot
réemploient des nœuds existants : « *you've played a unit or gear to a battlefield this turn* » est un `event_occurred`
dont l'objet porte `is_at_battlefield` ; « *in bases* » le `allLocations` de « *at battlefields* » ; « *it's not your
turn* » un `not` ; « *with Might greater than each other unit on the board* » une comparaison à un `stat_ref` `highest` ;
« *You and that player each* » deux pas, l'acteur du second lié au joueur choisi ; « *If it's [Mighty]* » le
`is_mighty` d'une liaison.

**Le schéma d'état ne monte pas** (1.96 reste) : l'origine d'un acte de jeu est déjà portée par l'item
(`ChainItem::$origin`), le lieu de pose d'un permanent par le fait `card_played` (`EventFact::At`), le Move d'un objet
par le registre du tour — rien de ce que ces cartes lisent n'est neuf dans un payload.

Trois lectures du moteur, chacune fondée sur la règle citée :

- **un coût de RESSOURCE dans l'instruction est une question** (444.2) — la porte d'un « *you may pay X to* », jamais une
  suite imposée ;
- **« *exhaust me to* » en tête d'une déclenchée est son coût de base** (204.3.a, 383.3.b.1), payé à la finalisation ;
  une source déjà épuisée ne paie rien (414.1.c) et la capacité est retirée ;
- **un « *X. If C, Y instead* » dont la condition ne lit que le Turn Player et l'origine de l'item qui résout** garde le
  pas d'avant par la négation et la branche par la condition : aucune instruction de la résolution ne change ces faits.

## Conséquences

- Les dix textes de la task-212 entrent, et `Meticulous Restorationist` (task-213) avec eux.
- `Agony's Embrace` ×2 change de refus (`conditional:then:discard`) : sa condition « *if it's not your turn* » se lit.
- Un « *Pay X to Y* » en TÊTE d'une déclenchée (204.3.a, un coût de base) garde son refus nommé (`cost_gated:resource`) :
  la lecture de la 444.2 ne vaut ici que pour un coût dans une instruction LATÉRALE, et aucune carte du corpus n'écrit
  l'autre forme.

## Corps

*(rédigé directement pour la task-212, sans texte antérieur à recopier.)*

## Origine

Rédigé pour la task-212, le 2026-10-09.
