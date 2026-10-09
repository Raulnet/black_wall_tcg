# ADR 0051 — Schéma Boardgame 1.38 — `delayedAbilities`, une capacité SANS SOURCE que le plateau porte (390)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-06
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-86 (option A), confirmé par Raulnet le 2026-09-06
**Task** : `docs/tasks/task-86-les-capacites-retardees.md`

## Contexte

La 390 décrit une capacité qui « *specifies a window of applicability during which they are
active* ». Le corpus en porte **19 nœuds `delayed`** (12 cartes au premier obstacle) et **8 nœuds
`delayed_ability`** (3 cartes), et le compilateur les refusait tous d'un mot.

```
390.    Delayed Abilities are a type of Ability that specifies a window of applicability during
        which they are active.
390.4.  Delayed Passive Abilities are Passive Abilities that are applicable only during a
        specified window of time. The time that the Delayed Passive Ability applies will be
        recognized in the effect that initiates it.
317.2.c. Insert "3d. All "this turn" effects expire simultaneously."
```

Ce qu'elles ont toutes en commun est ce qui a rendu le ⚖️ nécessaire : une capacité retardée **n'a
aucune source sur le Board**. Le sort qui l'a créée a fini de résoudre et sa carte est au Trash,
donc aucun balayage de plateau — celui du résolveur de couches, celui du coût, celui de l'état
d'entrée — ne saurait dire qu'elle attend.

## Décision

### 1. Une LISTE sur `Boardgame`, jamais une quatrième sorte d'`ActiveEffect` (option A)

`Boardgame::$delayedAbilities` porte une entrée par capacité retardée en attente, avec son compteur
de pose. Le schéma monte à **1.38**, et un payload 1.37 se lit « *aucune capacité retardée n'est en
attente* » — la lecture **EXACTE** et non un défaut : le compilateur refusait `delayed` par son nom,
donc rien ne pouvait en inscrire une.

**L'option B — un `ActiveEffect` de sorte `delayed` — est refusée** : un effet actif est une
**couche** (477) posée sur un objet et lue dans une somme, avec un `instanceId` et un `amount` qui
n'auraient ici aucun sens. Une capacité retardée n'est posée sur rien et ne change aucune
caractéristique : elle attend un fait.

### 2. Ce qui est stocké est une RECETTE, jamais un `CompiledEffect`

L'entrée porte l'**adresse** du nœud (`EffectAddress` — un `cardId`, une section, un rang de
capacité, les choix figés de la 355.15) plus le **rang** du pas qui l'a inscrite ; l'effet se
**rejoue** en recompilant. C'est la stance des schémas 1.31, 1.34 et 1.37 appliquée à une capacité
plutôt qu'à un arrêt : une compilation est une fonction pure de ces coordonnées, donc sérialiser un
effet compilé aurait été une seconde vérité à tenir d'accord avec l'artefact.

**Trois choses ne se redérivent pas et sont donc portées** : le **contrôleur** (740.1.a — le siège
dont la résolution a posé l'entrée), la **fenêtre** et le **quantificateur** (le premier dit quand
elle tombe, le second si elle est encore là), et l'objet **lié** quand la carte écrit « *when **it**
dies* ».

### 3. La fenêtre tombe à la 317.2.c, et le quantificateur `first` se consomme à l'usage

`this_turn` est la seule fenêtre écrite (17 des 19 nœuds ; les deux autres n'en disent aucune et
sont refusés par leur nom). Elle se referme au **3d** du ménage de fin de tour, au même pas que les
effets « *this turn* » (317.2.c) et que le Stun (423.1.a.2) — le règlement met les trois gestes au
même endroit, et ce sont trois mécaniques distinctes.

Une entrée `first` quitte le plateau **dès qu'elle a servi**, et le seul moment où l'on sache
qu'elle vient de servir est celui de sa lecture : l'état d'entrée la consomme là où il s'applique,
la remise dans le seul chemin qui **paie** (`PlayCard::complete()`) et jamais dans `totalFor()`, que
l'offre appelle pour chiffrer sans jouer.

### 4. La relecture LÈVE sur une valeur inconnue

`DelayedWindow::from()` et `DelayedQuantifier::from()` — la stance de `SuspensionStage::from()` :
une fenêtre qu'un moteur plus récent sait tenir ne doit pas se relire comme celle du tour, et un
« *the second time* » ne doit pas se relire comme un « *the next* ».

## Conséquences

- **quatrième état porté parce que rien ne le redérive**, après `pendingTriggers` (1.24),
  `activeEffects` (1.16) et `turnLedger` (1.35) — et celui dont le motif est le plus net ;
- **une TROISIÈME nature d'instruction** (`DelayedInstruction`) à côté de la Game Action (408-444)
  et de l'effet de couche (473-480) : elle ne touche à rien, elle inscrit une attente ;
- **`CompiledEffect` gagne son adresse** — optionnelle, lue par le seul pas de la 390, et jamais
  sérialisée : un appelant interne (le Combat, le Cleanup) fabrique des pas qu'aucun artefact ne
  porte, et un `delayed` sans adresse LÈVE plutôt que de s'inscrire sans recette ;
- **une inscription NICHÉE est refusée par son nom** (une branche de `conditional`, le `then` d'un
  `cost_gated`) : son rang ne serait relisible par personne ;
- **la 390 nomme trois sortes, cette tranche en écrit UNE** — la passive retardée (390.4). Un
  déclencheur retardé (390.2) est refusé `delayed:trigger:{event}`, et un Replacement retardé
  (390.3) tombe **dans ce compte** faute d'un champ de grammaire qui enregistre le « *instead* ».

## Corps

Le raisonnement complet, la somme close des 12 cartes et les remesures CPU vivent dans
`docs/tasks/task-86-les-capacites-retardees.md`, section « Mesures ».

## Origine

Rédigé pour la task-86, tranche 1 — le ⚖️ n°1 du cadrage, confirmé par Raulnet le 2026-09-06.
