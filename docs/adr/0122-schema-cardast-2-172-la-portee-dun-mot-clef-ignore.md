# ADR 0122 — Schéma CardAst 2.172 — la portée « here » d'un mot-clef ignoré

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-194 (plan 30, VEN 1/8), sans ⚖️ — le champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`

## Contexte

```
815.1.b. [Tank] is functionally short for "I must be assigned lethal damage before any other unit with the same
         controller as me that does not have [Tank] during the Combat Damage step."
815.1.c. It alters how players can elect to assign combat damage during combat.
826.4.   [Backline] alters how players can elect to assign combat damage during combat.
```

`Dune Surfer` (ven-004-166) imprime « *You ignore [Tank] while assigning combat damage **here**.* » La grammaire
(`StaticAbilityParser::tryParseIgnoreKeyword()`) écrivait le mot-clef ignoré et le sujet, et perdait « *here* » — une
**limite connue** que son docblock nommait (« *Revisit if a third card makes the scope question concrete* »). Le moteur
exécute désormais cette passive (`IgnoreAssignmentKeywordShape`) : la lire sans portée l'appliquerait à tous les
Battlefields, c'est-à-dire PLUS que la carte. `Heisho, Shell of the World` (ven-158-166) porte la même perte.

Aucun schéma d'ÉTAT ne monte avec la task : le nom imprimé (119), les domaines (164.1), les dégâts marqués (417.1.b) et
les dégâts reçus ce tour (au registre du tour) se relisent tous de ce qui est déjà stocké ou du corpus.

## Décision

**CardAst 2.172** : `ModifierEffectNode.locationScope`, OPTIONNEL, valeur fermée `here` — la valeur que
`TriggerAmplifierNode.locationScope` porte déjà pour le même mot. Émis par le seul `ignore_keyword` dont la clause dit
« *here* » ; tout autre nœud `modifier` reste octet pour octet inchangé. Deux artefacts changent (`ven-004-166`,
`ven-158-166`), aucun autre (comparaison liaisons canonisées).

Le moteur lit la portée : « *here* » borne l'exemption au Battlefield de la source (`LayersResolver`
`#ignorer-a-lassignation`), son absence la donne partout.

## Conséquences

- `Dune Surfer` entre ; `Heisho` garde son refus (`[Deflect]` n'est pas un mot-clef d'assignation), mais sa portée est
  désormais écrite pour le jour où le coût de Deflect la lira.
- Un artefact 2.171 se lit « ***la clause ne dit pas « here »*** » — lecture fausse pour les deux cartes ci-dessus, d'où
  la régénération complète (`riftbound:ast:generate`), qui est la discipline de toute montée de grammaire.
