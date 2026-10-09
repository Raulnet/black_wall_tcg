# ADR 0082 — Schéma 1.59 — la couche Trait : une Might POSÉE (477.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°4 de la task-149, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`

## Contexte

```
477.       Layers are applied in the following order:
477.1.         1. Trait-Altering Effects
477.1.a.1. … Example: A spell reads "A unit's Might becomes 4 this turn." The unit's Might is set
           to 4 in this layer.
480.       … timestamp …
```

`EffectLayer` n'avait que `Ability` et `Arithmetic`, et `LayersResolver` aucune branche Trait : le
compilateur refusait `modifier:layer:trait` par son nom. Trois textes du corpus POSENT une Might —
`Convergent Mutation` (ogn-108-298, « *increase its Might to the Might of another friendly unit* »),
`Dragon Form` (ven-116-166, « *its Might becomes 5 this turn* ») et `Dame the Despoiler`
(ven-079-166, « *set my Might to the Might of a unit at my battlefield* »).

## Décision

**⚖️ n°4 (option A) — une QUATRIÈME sorte d'`ActiveEffect`.** `EffectLayer` gagne `trait` et
`ModifierOperation` gagne `set_trait` (l'identifiant que la grammaire écrit), à côté de
l'arithmétique, du mot-clef accordé (1.18) et de la permission retirée (1.36).
`Boardgame::SCHEMA_VERSION` passe de **1.58 à 1.59**.

| Ce qui change | Où |
|---|---|
| la couche Trait POSE la base, avant les couches 2 et 3 | `LayersResolver::traitLayer()` `#la-couche-trait` |
| deux effets qui posent : la DERNIÈRE posée gagne (480, l'ordre de la liste) | `#la-derniere-posee-gagne` |
| le nombre est ARRÊTÉ à l'application (constante, ou Might courante d'un référent désigné) | `EffectExecutor::modify()`, `RiftboundEffectCompiler` `#la-couche-trait` |
| « *another friendly unit* » devient une SECONDE désignation posée avant | `#le-referent-est-une-designation` |
| une passive qui poserait une Might reste refusée (`layer:trait`) | `ContinuousGrantShape` |
| l'effet expire à la 317.2.c comme tout « *this turn* » | inchangé |

**Rien d'autre ne se stocke** : le nombre posé est un fait arrêté, comme le montant snapshotté de la
477.3.b. Aucune recette n'est relue, donc le point fixe de la 476 n'est pas relancé.

**L'option B — laisser la 477.1 sans producteur — est écartée** : trois textes et trois
impressions en dépendent.

## Ce qu'un payload 1.58 signifie

**« *Aucune Might n'est posée.* »** C'est la lecture **EXACTE** et non un défaut : le compilateur
refusait `modifier:layer:trait`, donc aucun moteur 1.58 n'a posé d'effet de cette couche. La
relecture **LÈVE** sur une couche ou une opération inconnue (`EffectLayer::from()`,
`ModifierOperation::from()`).

## Conséquences

- `Convergent Mutation`, `Dragon Form` et `Dame the Despoiler` entrent ;
- « *increase … TO* » est lu comme une POSE : un référent plus faible fait BAISSER la Might — écart
  nommé (`#increase-to`), zéro occupant mesuré ;
- `become_copy_of` (477.1.b) garde son refus par son nom (`modifier:trait:operation:become_copy_of`).

## Origine

Rédigé pour la task-149, ⚖️ n°4 (option A), confirmé d'avance par Raulnet le 2026-09-23.
