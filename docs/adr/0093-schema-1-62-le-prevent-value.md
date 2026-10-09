# ADR 0093 — Schéma 1.62 — le Prevent Value (437)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°4 de la task-151, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md`

## Contexte

```
437.1.a.1. Prevent includes any applied Bonus Damage when determining the total damage being prevented.
437.1.b.1. Prevent actions are usually formatted as "Prevent the next X [source] damage that would be
           dealt to a [unit] this turn."
437.2.     When damage is Prevented, it is replaced with an event where it deals that much damage
           reduced by the Prevent Value tracked on the Unit specifically.
437.3.     When damage is dealt this way, reduce the Prevent Value being tracked on the Unit …
437.3.a.   If the Prevent Value is 0 or less, then Prevent is no longer being tracked on the Unit in
           question, and the effect expires.
437.5.     … The damage dealt as a result of that assignment will be affected by the Prevent action.
437.7.     Prevent is a Delayed Replacement Effect.
```

`Ki Barrier` (ven-126-166, « *Choose a unit. Prevent the next 7 damage that would be dealt to it this
turn.* ») et `Unyielding Spirit` (ogn-145-298, « *Prevent all spell and ability damage this turn.* »)
étaient refusées sous `unsupported_effect:prevent_damage`. `BonusDamage` (142) est le mécanisme
symétrique, relu à chaque Deal et jamais stocké ; un Prevent, lui, se CONSOMME (« *the next 7* ») :
il faut un compte qui décroît, et rien sur le plateau ne le redérive.

## Décision

**⚖️ n°4 (option A).** `activeEffects[].operation` gagne la valeur **`prevent`**
(`ModifierOperation::Prevent`, 437.3) et `Boardgame::SCHEMA_VERSION` passe de **1.61 à 1.62**.

| Ce qui change | Où |
|---|---|
| un `ActiveEffect` `prevent` porte la Prevent Value RESTANTE (`amount`, jamais zéro) sur l'unité, pour le tour (317.2.c) | `ModifierOperation::Prevent`, `ActiveEffect`, `ExecutableEffect::PreventDamage` |
| le site des dégâts consomme les Prevent Values dans l'ordre de pose, AVANT la marque et Bonus compris (437.1.a.1), réduit ou retire l'effet (437.3) | `Game/Damage/DamagePrevention`, `Boardgame::replaceActiveEffect()` |
| les trois sites qui marquent des dégâts le lisent : un Deal, une répartition (355.14) et le combat (437.5) — le létal d'une assignation de combat compte la valeur (437.5.a) | `EffectExecutor::dealDamage()`, `::dealSplit()`, `CombatProcess` |
| « *all spell and ability damage this turn* » est une passive RETARDÉE `each` / `ThisTurn` (390.4), lue au même site pour les seuls dégâts de sort ou de capacité (417.6) — **aucun schéma** : la fenêtre est l'entrée `delayedAbilities` qui existe depuis la 86 | `DelayedInstruction::$preventsSpellAndAbilityDamage` |

**Rangée dans la couche `ability`, comme la restriction de la 144** : ce n'est pas une couche de la
477 — aucun lecteur de Might ni de mot-clef ne la voit —, l'effet est porté par un `ActiveEffect`
pour sa durée, et lu là où les dégâts se marquent.

**L'option B — nommer les deux cartes et ne rien écrire — est écartée** : trois listes du corpus les
jouent (`Baron Do Mf Things` ; `Ambessa Fox and Wolf`, `Shen Champion Deck`).

## Ce qu'un payload 1.61 signifie

**« *Aucun dégât n'est prévenu.* »** C'est la lecture **EXACTE** et non un défaut : le compilateur
refusait `prevent_damage`, donc rien ne pouvait poser un Prevent Value. La relecture **LÈVE** sur une
opération inconnue (`ModifierOperation::from()`), et un `prevent` à zéro lève à la construction
(437.3.a).

## Conséquences

- `Ki Barrier` et `Unyielding Spirit` entrent ; « *and ability damage* » n'est **pas** perdu — l'artefact
  porte `includesAbilities` depuis la grammaire 2.130, l'écart que le cadrage anticipait n'existe plus ;
- « *All* » comme Prevent Value (437.1.b.1.b) n'a aucun occupant et reste refusé par son nom
  (`prevent_damage:amount:*`) ; `Counter Strike` (« *the next time … prevent it* ») reste refusée
  plus haut (`would_instead`), et `Esteemed Hierophant` (une catégorie de source par contrôleur,
  `damageSource`) aussi ;
- la Prevent Value ne se dessine nulle part : c'est une remontée consignée
  (`src/Plugin/Riftbound/.agent/plateau.md#une-valeur-de-prevent`).

## Origine

Rédigé pour la task-151, ⚖️ n°4 (option A), confirmé d'avance par Raulnet le 2026-09-23.
