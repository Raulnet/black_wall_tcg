# ADR 0109 — Schéma 1.75 — la capacité activée utilisée, et le oui de chaque siège

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-01
**Statut** : acceptée
**Décideur** : cadrage de la task-171 (« *UN SEUL numéro pour la task si un point monte le schéma* ») et brief du reliquat de SFD (Raulnet) : `Prize of Progress` — « *écris-le pour les capacités qui passent par la Chain, et NOMME l'exclusion des Add avec sa règle* » ; `Card Sharp` — « *par siège tour à tour comme `EachSeatDesignation`, puis "for each opponent who did" compte les oui* »
**Task** : `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`

## Contexte

```
377.2.a. If "using" or "playing" an Activated Ability is part of a trigger condition, that condition is
         fulfilled when the Activated Ability resolves.
429.2.   Triggered and activated abilities that Add resources resolve as soon as they are finalized.
383.3.a.3. … the controller of the ability makes the decision … on resolution.
411.1.   Game Actions may be the responsibility of up to one player.
303.2.a. … Turn Order is referenced to organize the sequence of actions, starting with the current Turn Player.
```

`Prize of Progress` : « *When you use an activated ability of a gear, give me +1 [M] this turn* ». Aucun pas du
moteur ne criait `ability_activated` : la 166 avait reculé parce que les `[Add]` résolvent hors Chain (429.2) et
que la 444.2.a laisse défaire un paiement — rune tapée comprise.

`Card Sharp` : « *When you play me, you and each opponent may play a Gold gear token exhausted. For each opponent
who did, you play a Gold gear token exhausted* ». Une question PAR SIÈGE, posée en résolution, et un compte de ses
« oui » qu'aucune clef ne gardait.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.74 à 1.75**, un seul numéro :

- **`turnLedger[].event` gagne `ability_activated`** (`GameEvent::AbilityActivated` `#une-activee-a-resolu`) —
  crié par `PlayCard::resolveTopItem()` à la résolution d'un item que la 401.1 a posé (`ChainItem::isAnActivation()`),
  la source en `sourceInstanceId`. **Un `[Add]` ne le crie PAS** (`#pas-un-add`) : il ne passe pas par la Chain
  (429.2), et un Add défait par la 444.2.a n'a « pas été utilisé ».
- **le fait `of_gear`** de cet événement (`EventFact::OfGear`) — `true` quand la source est un gear à la résolution,
  ABSENT sinon ; lu par le qualifier `of_gear` (`EventQualifier::OfGear`).
- **les clefs d'item `eachseat:{rang}:{siège}`** (`EachSeatMayInstruction` `#un-oui-par-siege`) — `accepted` ou
  `declined`, opaques par contrat (355.15) et nommées ici parce qu'un payload les porte.

Un payload 1.74 se lit « ***aucune capacité activée n'a résolu, aucun siège n'a répondu*** », lecture EXACTE : le
compilateur refusait `unemitted_event:ability_activated` et `each_player_optional`. La relecture **LÈVE** sur un
événement inconnu et sur un `of_gear` qui n'est pas un booléen.

## Conséquences

- `UnemittedEvent` n'a plus aucun `EngineFact` : `ability_activated` était le dernier.
- Une capacité activée d'un gear qui AJOUTE (`Ancient Henge`, un `[Add]` à montant choisi) ne fait pas grandir
  `Prize of Progress` — moins que la carte, jamais plus, et c'est l'exclusion que le brief demandait de nommer.
- « *opponent* » de « *for each opponent who did* » est lu sur la convention du parseur
  (`SequenceEffectParser::tryParseEachPlayerOptionalThenForEachWhoDid()`) et non sur l'artefact, dont le
  `ForEachChoiceEffectNode` ne porte aucun rôle : la seule occurrence du corpus, lue sous sa forme exacte.
- Le jeton du contrôleur se crée au « oui » de chaque adversaire et non après toutes les réponses — un écart
  d'ordre non observable, nommé chez `EachSeatMayInstruction`.
