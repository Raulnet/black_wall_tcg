# ADR 0080 — Schéma 1.57 — l'état Stunned lu au moment du fait (423.1.a, 359.3.e.13)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°4 de la task-148, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`

## Contexte

```
423.1.a.    Stunned is a binary state. A Unit is Stunned or it isn't.
359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect can
            "look back" at its characteristics before it changes zones.
124.1.      … An object that changes zones becomes a new object with no memory of its previous
            existence.
```

`Solari Shrine` (ogn-072-298) écrit « *When you kill a stunned enemy unit, you may exhaust this to
draw 1* ». `CardInstance::moveTo()` remet `stunned` à zéro au changement de zone (124.1), et le
détecteur regarde APRÈS le Cleanup : l'unité tuée est déjà au Trash quand la question se pose, donc
le prédicat répondait `false` par construction. Le compilateur le savait et refusait la combinaison
sous `filter.namedConditions:is_stunned:looks_back` depuis la task-80
(`SubjectCondition` `#ce-qui-tombe`), en nommant ce qui la débloquerait : « *un instantané des
attributs dans `EmittedEvent`, c'est-à-dire une montée de schéma* ». La 1.53 a mis un booléen dans
la charge utile (`additional_cost_paid`) : un fait binaire mesuré y a sa place.

## Décision

**⚖️ n°4 (option A) — le fait NOTE l'état.** `EventFacts` gagne `stunned` (423.1.a), posé par le
site unique du Kill (`Kill::announce()`, les DEUX causes de la 428.1.a) AVANT le déplacement — la
stance du « *would* » de la 421.4 — sur le cri `permanent_killed`. `Boardgame::SCHEMA_VERSION`
passe de **1.56 à 1.57** : `EventFact::from()` LÈVE sur une clef inconnue, donc un payload peut
désormais porter ce qu'un moteur plus ancien ne saurait pas relire.

| Ce qui change | Où |
|---|---|
| `stunned`, un BOOLÉEN posé `true`, ABSENT quand l'objet n'était pas Stunned | `EventFact` `#stunned` |
| le Kill le pose avant `moveTo()` | `Kill::announce()` |
| le look-back le relit quand l'objet a quitté le Board | `SubjectCondition::admits()` `#note-par-le-fait` |
| le compilateur cesse de refuser `is_stunned` sur `permanent_killed` — et seulement sur lui | `SubjectCondition::isRecordedByTheFact()` |

**La charge utile décrit la SOURCE du fait** : le détecteur ne la passe au prédicat que pour cette
instance-là, jamais pour un participant.

**`buffed` (705) reste NOMMÉ et non écrit** : zéro occupant au corpus sur un fait de look-back, et
un champ qu'aucune carte ne lit n'entre pas.

**L'option B — rien, la carte dehors avec sa raison — est écartée** : le chantier était cadré par
son propre refus depuis la task-80.

## Ce qu'un payload 1.56 signifie

**« *Aucune mort n'a été notée Stunned.* »** C'est la lecture **EXACTE** et non un défaut : le
compilateur refusait toute capacité qui aurait lu cet état au look-back, donc aucun moteur 1.56 n'en
avait besoin — et aucun ne l'a écrit.

## Conséquences

- `Solari Shrine` entre ;
- la clef est **ABSENTE** partout ailleurs, et la relecture **LÈVE** sur une valeur qui n'est pas un
  booléen (`EventFact::accepts()`) ;
- **aucun lecteur de plateau ne change** : `TargetState::Stunned` continue de lire l'instance, et
  seul un objet hors du Board se lit dans le fait.

## Origine

Rédigé pour la task-148, ⚖️ n°4 (option A), confirmé d'avance par Raulnet le 2026-09-23.
