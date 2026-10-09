# ADR 0097 — Schéma 1.66 — les effets « ce Combat », le Chosen Champion, et le lieu d'un choix

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-25
**Statut** : acceptée
**Décideur** : opus-moteur, sous le cadrage de la task-159 (aucun ⚖️ ouvert) — un schéma nommé par le brief (« *si tu en montes un, c'est 1.66 avec l'ADR 0097* »)
**Task** : `docs/tasks/task-159-les-neuf-battlefields-dogn.md`

## Contexte

```
466.7.c.   All "this combat" effects expire simultaneously.
103.2.a.3. A player's Chosen Champion is both the specific card chosen for this slot during Deck
           Building and also any Champion Unit with the same name as the specific card selected for
           this specific slot during the course of play.
108.3.c.1. If a Chosen Champion is instructed to be returned to this zone, it can only do so if there
           is not a card already in this zone.
383.1.     … the phrase "the [Nth] time" followed by a game action or event.
355.8.     … choose targets …
```

Trois battlefields d'OGN demandent chacun une chose qu'aucun payload 1.65 ne sait porter :

- `Fortified Position` (ogn-279-298) — « *It gains [Shield 2] this combat* » : un `ActiveEffect` dont
  la durée finit avec le Combat. Un snapshot pris en plein Combat (chaque pas en écrit un) doit la
  porter, sinon la reprise la lirait `this_turn` ou la perdrait ;
- `Hallowed Tomb` (ogn-281-298) — « *return your Chosen Champion from your trash* » : le Chosen
  Champion est un STATUT fixé au Deck Building. Une fois la carte sortie de sa Champion Zone, rien
  sur le plateau ne dit plus quelle carte l'occupait — le `cardId` ne suffit pas, deux champions
  différents partageant le même tag de Legend (103.2.a.2) ;
- `The Dreaming Tree` (ogn-292-298) — « *When a player chooses a friendly unit HERE with a spell for
  the first time each turn* » : le rang d'un fait se relit sur le registre du tour, mais le LIEU de
  l'unité au moment du choix n'y était pas — elle a pu bouger depuis (le refus
  `ordinal:filtered_subject:location` le disait).

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.65 à 1.66**, pour trois valeurs qu'un payload peut PORTER :

1. `activeEffects[].duration` gagne **`this_combat`** (`EffectDuration::ThisCombat`, 466.7.c), retirée
   en un geste par `CombatProcess::resolveCombat()` après que les désignations tombent ;
2. une `CardInstance` gagne la clef **`chosenChampion`** (`CardInstance::$isChosenChampion`, 103.2.a.3),
   posée par `RiftboundGameSetup` sur l'exemplaire de la Champion Zone et sur chaque copie du même
   `cardId` du Main Deck ; `readonly`, elle survit à tout changement de zone. ABSENTE quand elle vaut
   `false` ;
3. les `facts` d'un `chosen` gagnent **`chosen_at`** (`EventFact::ChosenAt`, 355.8), la Location de
   l'objet choisi au moment du choix, posée par `ChainProcess::finalize()`, ABSENTE hors du Board.

**Ce qui ne monte PAS, et c'est la même règle lue à l'endroit** : le Victory Score (`Aspirant's
Climb`, 194.3.a) et l'occupation de la Facedown Zone (`Bandle Tree`, 107.3.b.1) se DÉRIVENT des
passives du Board à chaque question ; les activations de `Reckoner's Arena` (383.4.g.1) ne sont jamais
inscrites au registre.

**Alternatives écartées** :

- *le Chosen Champion sur `Player`* (un `cardId`) : la désignation se lit comme critère de CIBLE
  (`TargetState::ChosenChampion`), sur une candidate du Trash, et un prédicat de cible ne lit pas le
  joueur ;
- *un compte « déjà déclenché ce tour » clefé (source, joueur) pour la Dreaming Tree* : il compterait
  des départs et non des faits (383.1), et un choix qui n'a pas fait partir la capacité — un Battlefield
  sans contrôleur, par exemple — ne compterait pas. Le lieu noté sur le fait garde le registre comme
  seule source.

## Ce qu'un payload 1.65 signifie

**« *Aucun effet ne dure le temps d'un Combat, aucune carte n'est le Chosen Champion, aucun choix ne
note son lieu.* »** Les deux premières lectures sont **EXACTES** : le compilateur refusait
`modifier:duration:this_combat` et `filter:namedConditions:is_chosen_champion`. La troisième l'est au
sens du registre : `ordinal:filtered_subject:location` était refusé, donc aucun lecteur ne demandait ce
lieu. La relecture **LÈVE** sur une durée inconnue (`EffectDuration::from()`), sur un `chosenChampion`
qui n'est pas `true` (`CardInstance::chosenChampionIn()`) et sur un `chosen_at` qui n'est pas une
Location (`EventFact::accepts()`).

## Conséquences

- `Fortified Position`, `Fiora, Peerless` ×2, `Hallowed Tomb` et `The Dreaming Tree` entrent ;
- une partie montée par un moteur 1.65 et reprise en 1.66 n'a pas de Chosen Champion : `Hallowed Tomb`
  n'y rend rien, le côté sûr ;
- chaque `chosen` du registre porte une clef de plus quand l'objet est sur le Board.
