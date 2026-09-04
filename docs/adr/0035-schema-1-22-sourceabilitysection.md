# ADR 0035 — Schéma Boardgame 1.22 — un rang seul a cessé d'être une ADRESSE

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par la règle 136 et le schéma CardAst 2.151
**Task** : `docs/tasks/task-30-attach-equipment-might-bonus.md`

## Contexte

L'artefact porte DEUX listes de capacités et les deux se numérotent à partir de zéro, donc `sourceAbilityIndex: 0` désigne deux capacités différentes de la même carte.

## Décision

Le Chain Item porte de LAQUELLE des deux listes son rang parle.

## Conséquences

- `Sacred Shears` est le cas réel : résoudre l'un pour l'autre attacherait un gear là où il faut piocher, SANS ERREUR ET SANS TRACE.
- C'est la leçon que la couche de DIAGNOSTIC avait déjà payée (`DiagnosticNode::$section`) : le seul champ de ce payload dont la justification vienne d'un AUTRE schéma que le sien.
- Le champ est TOUJOURS écrit, et la relecture LÈVE sur une valeur inconnue.

## Corps

La **1.22** (task-30, tranche 3, 2026-08-25) a ajouté `sourceAbilitySection` sur chaque
`ChainItem` — **de LAQUELLE des deux listes de capacités de sa source ce rang parle** (136, voir
`AbilitySection` `#un-rang-ne-suffit-plus`). Elle est arrivée avec le premier item que ce moteur
pose depuis la section 136 : l'Effect Text d'une carte **attachée** écoute pour le compte de son
porteur (718.3), et la 136.2.b le rend inactif autrement.

**Elle est stockée parce qu'un rang seul avait cessé d'être une ADRESSE.** L'artefact porte deux
listes depuis le schéma CardAst **2.151** (`abilities` et `effectTextAbilities`) et les deux se
numérotent à partir de zéro, donc `sourceAbilityIndex: 0` désigne deux capacités différentes de la
même carte. `Sacred Shears` (sfd-172-221) est le cas réel : son `abilities[0]` est son `[Equip]`,
son `effectTextAbilities[0]` est le déclenchement qui pioche — résoudre l'un pour l'autre
attacherait un gear là où il faut piocher, **sans erreur et sans trace**.

**C'est la leçon que la couche de DIAGNOSTIC avait déjà payée** : `DiagnosticNode::$section` existe
depuis la task-20 pour cette raison exacte, et `src/Plugin/Riftbound/CLAUDE.md` l'écrit — « *an
`abilityIndex` alone stopped being an address* ». Le moteur ne l'apprend qu'ici parce qu'il
n'atteignait pas la seconde liste avant la task-30. C'est le seul champ de ce payload dont la
justification vienne d'un **autre** schéma que le sien.

Un payload 1.21 se lit **`rules_text` partout**, et c'est la lecture EXACTE plutôt qu'un défaut : le
moteur ne lisait que `abilities` — `RiftboundEffectCompiler` `#ecoute` et le test qui s'appelait
alors `EffectTextIsNotCompiledTest` le tenaient l'un et l'autre —, donc tout rang écrit dans un 1.21
parle de cette liste-là.

**Le champ est TOUJOURS écrit**, comme `awaitsController` et pour la même raison : un item-carte et
un item de capacité du Rules Text disent la même chose par ce champ, donc une clef absente serait
une seconde façon d'écrire `rules_text`. Et la relecture **LÈVE** sur une valeur inconnue
(`AbilitySection::from()`), la stance de `GrantableKeywords::from()` avant elle.

## Origine

`.agent/database.md` (lignes 1049–1076), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
