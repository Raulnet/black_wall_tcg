# ADR 0098 — Schéma 1.67 — le Replacement optionnel, et les buffs dépensés pour payer

**Date** : 2026-09-25
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 de la task-160 tranché d'avance en **A** (« *une nouvelle `SuspensionStage` « replacement_choice » posée avant que la mort ne s'exécute, schéma + ADR ; B, décider sans demander, refusé : ce serait dire oui à la place du joueur* »)
**Task** : `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`

## Contexte

```
371.2.   If the Replacement Effect says a player "may" apply the Replacement Effect, the player has the
         choice of whether or not to apply it.
371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
         Replacement Effect may choose to apply it to the event.
371.2.b. If they do not, it has not been applied this turn.
370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
374.     A Replacement Effect's controller is the player that controls the source of the Replacement Effect.
455.     A Recall is when a Permanent is relocated from anywhere to its Base without it being a Move.
702.2.b. … spend any number of buffs as an additional cost …
```

Deux cartes de la task-160 demandent chacune une chose qu'aucun payload 1.66 ne sait porter :

- `Kraken Hunter` (ogn-150-298) — « *spend any number of buffs as an additional cost. Reduce my cost
  by [Body] for each buff you spend* » : le nombre de buffs dépensés doit survivre à l'arrêt du
  paiement, puisque le Total Cost se rechiffre après lui (`ChainItem` `#buffs-depenses-pour-payer`) ;
- `The Boss` ×3 (ogn-269-298) et `Unlicensed Armory` (ogn-023-298) — « *you may pay … to recall it
  exhausted instead* » : un Replacement OPTIONNEL de la mort, dont le contrôleur décide AU MOMENT DE
  L'ÉVÉNEMENT (371.2.a). La mort arrive au milieu d'un Cleanup que 29 sites invoquent au milieu de
  méthodes qui continuent après (task-124, tranche 3) : aucune frame de `Continuations` ne sait où
  reprendre.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.66 à 1.67**, pour deux valeurs qu'un payload peut PORTER —
**un seul schéma pour la task**, comme son cadrage l'annonçait (« *un schéma (le remplacement
optionnel)* ») ; les deux clefs sont montées dans la même branche et aucun payload 1.67 partiel n'a
jamais été servi par `main` :

1. les `choices` d'un item de la Chain gagnent les clefs **`additional_spend_buff:{rang}`** →
   `instanceId` de l'unité dont un buff a été dépensé (356.4.f / 702.2.b), écrites par
   `PlayCard::spendBuffForCost()` et comptées par le site unique du Total Cost ;
2. le plateau gagne la clef **`replacementChoices`** (`ReplacementChoices`, 371.2.a) : la QUESTION
   ouverte (l'objet qui allait mourir, le siège qui décide — 374 —, et le geste d'un siège à rejouer),
   les DÉCISIONS retenues pour le pas rejoué, et le geste en attente de rejeu. ABSENTE quand vide,
   c'est-à-dire presque toujours.

**L'arrêt ne reprend pas le pas, il le REJOUE** (`ReplacementChoices` `#rejouer-le-pas`). Le point
d'interception (`Kill::isReplaced()`) lève `ReplacementChoiceRequired` quand une décision manque ; les
deux seuls points d'entrée d'un pas (`RiftboundAdvanceSession::advance()`,
`RiftboundApplySessionAction::apply()`) abandonnent le pas — son plateau n'est jamais écrit —, repartent
de l'état d'avant lui et posent la question. Une fois la réponse donnée, le MÊME pas est rejoué : un pas
est une fonction du plateau d'avant lui (`randomizerFor()` porte ses compteurs dans le payload), donc le
rejeu refait les mêmes gestes, et cette fois le Cleanup LIT la décision sans jamais s'interrompre. La
`SuspensionStage` du ⚖️ est donc une **question de plateau** et non une valeur de plus de l'enum des
résolutions suspendues : la mort ne suspend aucune résolution, elle suspend le pas.

**Ce qui est stocké est une décision, jamais un coût ni un effet** : le coût
(`ReplacementCost` — ressources du Rune Pool, épuisement de la source) et le corps se recompilent de
l'artefact. Une décision est CONSOMMÉE par la mort qu'elle tranche.

**Une question sans « oui » possible ne se pose pas** (`RiftboundReplacementChoice`
`#une-offre-doit-etre-vraie`) : quand ni le pool ni les runes ne couvriraient le coût, ou que la source
qui doit s'épuiser est déjà épuisée, « décliné » est retenu sans question. Répondre « oui » à la place
du joueur n'arrive jamais (option B refusée).

**Alternatives écartées** :

- *B — décider sans demander* : refusée par le ⚖️ ; ce serait dire oui (ou non) à la place du joueur ;
- *une frame `combat_cleanup` dans `Continuations`* : elle ne couvre qu'un des 29 sites d'invocation
  du Cleanup, et « *would die* » n'est pas borné au Combat (task-124, tranche 3) ;
- *stocker le coût ou le corps dans la question* : recompilables, donc redondants — et une copie
  divergerait de l'artefact le jour où la grammaire bouge.

## Ce qu'un payload 1.66 signifie

**« *Aucun buff n'a été dépensé pour payer ; aucune question de Replacement n'est ouverte, aucune
décision n'est retenue.* »** Les deux lectures sont **EXACTES** : le compilateur refusait
`additional_cost:optional:spend_buff:cost_modifier` et `would_instead:die:optional`. La relecture
**LÈVE** sur une valeur `additional_spend_buff:` qui ne nomme pas une instance (`ChainItem::fromArray()`)
et sur une forme inconnue de `replacementChoices` (`ReplacementChoices::fromArray()`,
`ReplacementQuestion::fromArray()`, siège hors du plateau compris).

## Conséquences

- `Kraken Hunter`, `The Boss` ×3 et `Unlicensed Armory` entrent ;
- 372 (deux Replacements sur le même événement, ordonnés par le contrôleur de l'objet) n'est PAS
  écrit : `DeathReplacements::applicableFor()` rend le premier trouvé (les imprimés du Board, puis les
  retardés). Une unité buffée sous `The Boss` ET sous l'entrée d'`Unlicensed Armory` ne se voit donc
  offrir que `The Boss`, et la décliner ne lui offre pas l'Armory — un écart nommé, pas un oubli ;
- un siège CPU répond par sa politique du coût optionnel (`OptionalCostPolicy::pays()`, le vrai coût
  pour sujet) ; `declines_optional_costs` décline, et `session_decisions.decided_by` le nomme ;
- l'écran reçoit l'attente (`awaiting.kind = choice`, règle 371.2.a, l'objet, la source et le coût) ;
  ce qu'il en dessine est une remontée consignée, zéro JS (`.agent/plateau.md`).
