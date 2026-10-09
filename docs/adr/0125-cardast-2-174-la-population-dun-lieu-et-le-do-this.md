# ADR 0125 — CardAst 2.174 — la population exacte d'un lieu, et le « *do this* » d'un Reflexive Trigger

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-199 (plan 30, VEN rangs 114 à 132), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de CardAst pour la task, et **aucun** schéma d'état (aucune valeur stockée de plus).
**Task** : `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`

## Contexte

```
170.11.a. Battlefields can be "occupied." This means they have a Unit present.
198.1.    Locations include the Battlefields and the Bases.
364.3.a.  Conditional Passive Abilities can be recognized by the occurrence of "if" or "while" as part of the
          statement of the ability.
387.1.    Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one of the following:".
387.2.    … If no condition is present in the ability then the Reflexive Trigger will always be added to the Chain.
388.1.    A new ability is created and added to the chain as a Pending Item.
```

Trois textes lisent une **population exacte** d'un lieu, et la grammaire en perdait la moitié :

- `Disciple of Shen` (ven-117-166) — « *I have [Shield 3] while I'm at a battlefield with exactly one other unit you
  control.* » : le « *while* » n'était pas réclamé (aucune forme ne commençait par « *I'm* »), donc l'accord était
  PERMANENT dans l'artefact — plus que la carte ; le moteur le refusait (`static:target:self`).
- `Sacred Protector` (ven-129-166) — « *I don't deal combat damage unless I'm at a battlefield with …* » : le « *unless*
  » gardait un nœud `unresolved`.
- `Keeper of Law` (ven-119-166) — « *I cost [2][Order] less if you control a battlefield with exactly two units there.* »
  : « *with exactly two units there* » était jeté (journalisé `existenceQualifier`), la remise valait pour tout
  Battlefield contrôlé.

Et `Kharox` (ven-114-166) écrit « *Then you may do this: Choose a unit in their trash and play it, ignoring its cost.*
» : « *do this* » ne laissait aucune trace dans l'artefact (un `optional` ordinaire), donc rien ne distinguait le
Reflexive Trigger de la 387.1 d'une instruction résolue dans la capacité.

## Décision

**CardAst 2.174**, un seul numéro pour la task :

- « *I'm at a battlefield with exactly N <objets>* » se lit en DEUX clauses, telles qu'imprimées : `named
  is_at_battlefield` sur la source **et** l'existence comptée `exactly N` « *here* » (`zone: battlefield, location:
  self`) que `Shen` écrit déjà (`InEffectConditionParser::tryParseSourceAtBattlefieldWithCount()`). Aucun champ ne
  s'ajoute ; `Hand Hammer` (ven-027-166) retrouve la même condition dans son Effect Text.
- **`SelectorFilterNode.containsCount`** `{determiner: exactly, amount}` — COMBIEN d'objets décrits par
  `containsFilter` occupent la case (170.11.a). Émis seulement avec un `containsFilter` et un compte imprimé : un
  artefact (`Keeper of Law`).
- **`OptionalEffectNode.reflexive: true`** — « *you may do this:* » (387.1). Émis seulement quand il vaut `true` :
  deux artefacts (`Kharox`, `Wild Claw`).

`Hungry Wolf` (ven-125-166) change d'artefact sans champ neuf : « *Use only if you've chosen an enemy unit this turn
and only once each turn* » est un `UseRestrictionNode` portant ses DEUX champs (`condition` et `frequency`), là où la
grammaire en faisait un troisième pas d'effet.

**Aucun schéma d'état ne monte** : les lectures nouvelles (le contrôle d'une case et ses occupants, la population sous
l'enveloppe `[Empowered]`, la branche réflexe sans condition, le Trash d'en face d'une Limited Action) se relisent du
plateau ou se recompilent ; `ChainItem::$reflexiveBranch` (schéma 1.68) porte déjà la branche posée.

## Conséquences

- 7 artefacts changent : `ven-027-166`, `ven-089-166`, `ven-114-166`, `ven-117-166`, `ven-119-166`, `ven-125-166`,
  `ven-129-166` ; `report-unresolved` 84 → 83 (l'aveu de `Sacred Protector`), `report-unparsed` identique.
- Un Reflexive Trigger posé par un SORT n'a pas de rang de capacité à relire : `Wild Claw` garde un refus, désormais
  sur le « *it* » de sa branche (`empower:determiner:self`).
- **Nommer** une carte ou un tag (762, `Fallen Feline`, `The List`) n'est pas écrit : la valeur nommée demanderait un
  arrêt de résolution, un énumérateur sur un vocabulaire, une politique CPU et un champ d'état — un schéma d'état et
  un ADR à eux, nommés au refus `name_tag`.
