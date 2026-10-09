# ADR 0079 — Schéma 1.56 — la cible d'une capacité RETARDÉE s'arrête sans source (355.5.b, 392)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-147, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`

## Contexte

```
392.    … the effect is executed regardless of whether the source of the Delayed Ability is still
        on the board or not.
355.5.b Abilities that target choose their targets when they are added to the chain …
```

Le plateau porte une capacité retardée SANS source depuis le schéma 1.39
([ADR 0054](0054-schema-1-39-un-chain-item-sans-source.md)) : `ChainItem::$instanceId` est `null`
pour elle seule, et `ChainItem::sourceInstanceId()` LÈVE « *aux endroits où elle ne peut pas
arriver* ». Ce qui la tenait hors de ces chemins était le refus de compilation
`delayed:applied:suspends:{effet}` — un arrêt de RÉSOLUTION est clefé par l'instance de l'item
suspendu.

**La task-142 a ouvert un chemin que ce refus ne couvre pas** : `Targon's Peak` (ogn-289-298,
« *When you conquer here, ready 2 runes at the end of this turn* ») inscrit une retardée dont
l'effet DÉSIGNE deux runes. La question se pose à l'**étape 2** (355.5.b), avant la finalisation,
par `PlayCard::openTriggeredTarget()`, qui construisait une `SuspendedResolution` clefée par
`sourceInstanceId()`. Mesuré : `Jinx Champion Deck Origin` / `Lee Sin Champion Deck`, graine 3,
`LogicException: Rule 392` — la mesure s'arrêtait et les 27 graines suivantes ne se jouaient pas.

## Décision

**⚖️ n°1 (option A) — la lire.** `SuspendedResolution::$instanceId` devient **nullable pour un seul
arrêt** : la CIBLE (`SuspensionStage::Target`) d'une capacité retardée. C'est la stance exacte de
`ChainItem::$instanceId` (1.39) — l'item se retrouve par sa RECETTE, et `Chain::oldestPending()` le
rend sans instance. `Boardgame::SCHEMA_VERSION` passe de **1.55 à 1.56**, parce que
`SuspendedResolution::fromArray()` ne savait pas relire un `null` : `jsonSerialize()` l'aurait
filtré et la relecture aurait lu une clef absente. Une valeur de plus dans un champ existant monte
comme une clef de plus (ADR 0023).

| Ce qui change | Où |
|---|---|
| `instanceId` nullable, **TOUJOURS écrit** dans la frame (`null` compris) | `SuspendedResolution` `#sans-source` |
| la construction LÈVE sur un `null` posé sur un autre arrêt que `target` | le constructeur |
| la relecture LÈVE sur une frame muette devant un item Pending qui a une source | `Boardgame::fromArray()` |
| dix lecteurs sur des arrêts qu'une retardée n'atteint jamais passent par `sourceInstanceId()` | `SuspendedResolution::sourceInstanceId()`, jumeau de `ChainItem` `#la-source-garantie` |

**Rien d'autre ne bouge** : l'énumérateur de cibles lit la contrainte par
`ChainItem::effectAddress()` `#ladresse`, déjà écrit pour la compilation, et la projection servait
déjà `source: {instanceId: null, cardId, name: null}` pour une retardée qui cible (task-90).

**L'option B — refuser à la compilation (`delayed:trigger:targets`) — est écartée** : elle retirait
`Targon's Peak` alors que le moteur SAIT désigner deux runes ; c'était un défaut de plomberie, pas
une lecture manquante.

## Ce qu'un payload 1.55 signifie

**« *Toute frame nomme son item.* »** C'est la lecture **EXACTE** et non un défaut :
`openTriggeredTarget()` levait sur un item sans source, donc aucun moteur 1.55 n'a écrit de frame
sans instance. Une frame 1.55 porte toujours la clef, et elle est relue telle quelle.

## Conséquences

- `PlayCard::openTriggeredTarget()` passe `$item->instanceId` au lieu de `sourceInstanceId()` ;
- `ChainItem::sourceInstanceId()` garde son refus partout ailleurs, et son docblock nomme l'étape 2
  comme la seule exception ;
- `MeasuredSeedReplayTest` rejoue la graine 3 de la paire mesurée jusqu'à sa conclusion ;
- **aucun chiffre de couverture ne bouge** : `Targon's Peak` était déjà exécutable depuis la
  task-142 — c'est ce qui la faisait lever.

## Origine

Rédigé pour la task-147, ⚖️ n°1 (option A), confirmé d'avance par Raulnet le 2026-09-23.
