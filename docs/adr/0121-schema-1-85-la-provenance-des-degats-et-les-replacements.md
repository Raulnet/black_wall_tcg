# ADR 0121 — Schéma 1.85 — la provenance des dégâts marqués, et le doublement des dégâts reçus

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-193 (plan 29, reliquat d'UNL 3/3), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`

## Contexte

```
142.4.b.   Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's Might.
142.4.c.   Some effects may alter this amount. … Elder Dragon's passive ability reads "Any amount of your
           damage is enough to kill enemy units." This alters the Lethal Damage value for enemy units that
           have damage marked by you.
369.1.     A Replacement Effect can usually be identified by the presence of the terms "as," "would," or
           "instead."
370.1.b.   When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions
           or events, or the qualifying instruction with another instruction.
465.2.c.5. When assigning damage in this way, replacement effects that would apply to the resulting damage
           are considered to apply to the assignment instead. … Lotus Trap, doubling the damage dealt to them.
```

Deux cartes d'UNL butaient sur un fait que l'état ne portait pas :

- `Elder Dragon` — « *Any amount of your damage is enough to kill enemy units* » : `CardInstance::$damage` était un
  nombre sans provenance, et la 142.4.c lit QUI a marqué les dégâts. Rien ne le redérive une fois le dégât marqué.
- `Lotus Trap` — « *Double all damage that would be dealt to it this turn* » : un Replacement de dégâts pour le tour,
  posé par la résolution d'un sort et lu à chaque dégât qui suit — un effet actif d'une sorte que l'état ne connaissait
  pas.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.84 à 1.85**, un seul numéro pour la task :

- **`damagedBy`** sur l'instance (`CardInstance` `#marque-par`) — la liste triée des sièges dont des dégâts sont
  marqués sur l'unité, ABSENTE quand elle est vide. Écrite aux trois sites qui marquent des dégâts (le Deal et la
  répartition : le contrôleur de l'item ; le Combat : le siège qui assigne), vidée quand les dégâts tombent à zéro
  (418.1) ou que l'objet change de zone (124.1). La règle lit un siège, jamais un montant par siège : rien de plus
  n'est stocké.
- **`double_damage`**, une opération d'effet actif (`ModifierOperation` `#double-damage`) — couche Ability, montant
  0, durée du tour, jamais consommée ; lue au site du Prevent (`DamagePrevention` `#doubler`).

Et sans champ d'état : la passive d'`Elder Dragon` est RELUE à chaque question (363) — `LethalDamageOverrideShape`,
`PrintedCharacteristics::killsEnemiesWithAnyDamage()`, `UnitMight::killedByAnyDamageOf()` — aux trois sites du létal :
`LethalDamage` (142.4.b, 323.5) et l'assignation de Combat (465.2.c.5). Le Prevent s'applique avant le doublement ;
l'ordre de la 372 n'est pas demandé (écart nommé de la task).

Côté CardAst, **2.171** : `attribute: incoming_damage` sur le `double` de « *damage that would be dealt to it* », et
`perLocation` sur une sélection « *up to one … at each location* » (355.13, 141.1.a.1 — `TargetRequirement`
`#un-par-lieu`).

Un payload 1.84 se lit « ***personne n'a marqué ces dégâts, aucun dégât n'est doublé*** », lecture EXACTE : le
compilateur refusait les deux cartes, et aucune passive lue alors ne demandait la provenance. La relecture **LÈVE** sur
une provenance qui n'est pas une liste de sièges, et sur une opération inconnue (`ModifierOperation::from()`).

## Conséquences

- Tout dégât marqué porte désormais son siège dans le payload de l'instance — une clef de plus dans les parties où des
  unités sont blessées, qu'aucun lecteur d'avant ne lit.
- Un dégât marqué par un siège qui ne contrôle aucune passive de létal ne change rien : le létal reste celui de la
  142.4.b.
- `Zilean, Time Mage` (« *once each turn* », 371.1) n'entre pas : le compte d'applications par tour que le cadrage
  prévoyait sous ce numéro n'est pas écrit, ni le compte de dégâts d'un item de `Dancing Grenade`.
- **la relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`, `AbilitySection::from()`,
  `GrantableKeywords::from()`, `TriggeredKeyword::from()`, `GameEvent::from()`, `AlternatePlayCost::from()`,
  `RestrictedPermission::from()`, `ZoneId::from()`, `ModifierOperation::from()`, `ResourcePurpose::fromArray()`,
  `PurposeWindow::from()`, `ContinuationKind::from()`) : un snapshot écrit par un moteur plus récent n'est jamais lu à
  moitié.
