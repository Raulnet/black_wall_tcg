# ADR 0137 — Schéma 1.95 — jouer depuis le Bannissement, et la question à l'entrée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-09
**Statut** : acceptée
**Décideur** : la task-210 (plan 32, la première), sans ⚖️ — le cadrage annonçait « *un numéro (1.95), un ADR (0137) ;
CardAst 2.179 si la grammaire gagne une forme* », chaque carte suivant une règle lue.
**Task** : `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`

## Contexte

```
419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
427.1.   Banishing is the action of placing a card from any other zone into Banishment.
317.     Ending Phase
369.3.   Replacement Effects that apply to a unit as it enters the Board can be identified by describing how the
         unit enters …
371.2.   If the Replacement Effect says a player "may" apply the Replacement Effect, the player has the choice of
         whether or not to apply it.
```

`Runeblade Anvil` (rad-012-167) et `Akali, Brash` (rad-015-167, rad-sp2-005) — « *banish the top card of your Main
Deck. Until your next Ending Phase, you may play that card. (You still pay its costs.)* » — ouvrent le Bannissement à
UNE carte, pour UN siège, pendant une fenêtre qui traverse les tours. La capacité qui pose la permission a fini de
résoudre quand la carte se joue, et sa source a pu partir : rien sur le plateau ne redérive la permission.

`Entrenched Boar` (rad-026-167) — « *You may have me enter ready. If you do, I can't move this turn.* » — est un
Replacement d'entrée OPTIONNEL : une question à son contrôleur au moment où l'unité entre sur le Board. La question
de Replacement connaissait deux sites, la mort (task-160) et la création d'un jeton (task-209, ADR 0136).

## Décision

**Schéma d'état 1.95**, ce qu'un payload peut désormais PORTER :

- **la clef de carte `playableFromBanishmentBy`** (`CardInstance` `#jouable-depuis-le-bannissement`) — le siège qu'un
  effet autorise à jouer cette carte depuis le Bannissement, au coût imprimé. Elle tombe à tout changement de zone
  (124) et au début de l'Ending Phase du siège qu'elle nomme (`RiftboundTurnEngine` `#la-fenetre-se-ferme`) ; l'offre
  la lit (`RiftboundPlayableCards` `#le-bannissement-ouvert`) et `PlayCard::begin()` ouvre la quatrième origine
  (`#la-quatrieme`) ;
- **la valeur `board_entry` de la clef de question `site`** (`ReplacementSite` `#le-site-dentree`) — la question d'un
  Replacement d'entrée optionnel, clefée par l'instance qui entre, sans coût comme la création d'un jeton
  (`servesNoCost()`). Appliquer pose, quand la carte l'écrit, la perte d'un droit pour le tour (un effet actif
  `restrict_permission`, 317.2.c le retire — `EntryState` `#si-vous-le-faites`).

Un payload 1.94 se lit « ***aucune carte n'était jouable depuis le Bannissement par l'offre, et aucune entrée ne posait
de question*** », lecture EXACTE : le compilateur refusait `banish:no_target` et
`replacement:entered_board:effect:optional`. La relecture **LÈVE** sur une valeur de `playableFromBanishmentBy` qui
n'est pas un siège, et sur un site inconnu (`ReplacementSite::from()`).

**CardAst 2.179**, ce qu'un artefact peut désormais PORTER : la durée `until_next_ending_phase` (317) sur un
`grant_permission` `be_played` ; la liaison fixe `banish_target_1` d'un « *banish the top card of your Main Deck* » ;
la `permissionId` `ready_during_awaken_phase` (315.1.b). Les formes « *It / I can't move this turn* » et « *You may have
me enter ready. If you do, …* » réemploient des nœuds existants.

## Conséquences

- `Runeblade Anvil` et `Akali, Brash` entrent : le Banish du dessus du deck et la permission sont UN pas
  (`BanishFromDeckTopInstruction`, `RiftboundEffectCompiler` `#bannir-le-dessus-du-deck`).
- `Entrenched Boar` entre : la question est posée au site même de l'entrée (`EntryStateResolver`
  `#la-question-a-lentree`), l'acte s'arrête et se rejoue comme aux deux autres sites.
- La politique CPU est nommée dans `Game/Decision/Replacement/` — `applies_optional_entry_state`, un aveu
  (`AppliesOptionalEntryStatePolicy` `#laveu`) : elle applique, sans peser la perte du mouvement.
- Aucune ligne de JS : une carte offerte depuis le Bannissement et la question `board_entry` n'ont pas de rendu à
  elles ; la remontée est consignée au plateau.

## Corps

*(rédigé directement pour la task-210, sans texte antérieur à recopier.)*

## Origine

Rédigé pour la task-210, le 2026-10-09.
