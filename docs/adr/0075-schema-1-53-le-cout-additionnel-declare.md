# ADR 0075 — Schéma 1.53 — la DÉCISION de payer un coût additionnel, portée jusqu'à la capacité qui la lit (356.4.f.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-22
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°2 de la task-143, option A, confirmé d'avance le 2026-09-22 — « a partout »)
**Task** : `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`

## Contexte

```
355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.
356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made the
           choice to pay them in step 2. They use the phrase "as an additional cost" …
356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it. It
           doesn't matter how much the player actually paid.
337.2.     A Unit or Gear … resolves immediately upon finalization.
419.4.a.   Any such triggered abilities trigger when the act of playing the card has been completed
           by the resolution of the card.
```

**Onze cartes du corpus écrivent « *if you paid the additional cost, …* »**, et elles l'écrivent à
**deux endroits** que rien ne rapproche :

- dans l'**effet du sort lui-même** — « *Deal 3 to a unit. If you paid the additional cost, deal 5
  instead* » (`ven-008-166`, `ven-023-166` et son tirage, `ven-169-166`, `unl-140-219`) ;
- dans une **déclenchée de POSE** — « *When you play me, if you paid the additional cost, …* »
  (`sfd-013-221`, `sfd-067-221`, `sfd-109-221`, `unl-052-219`, `ven-083-166`, `ven-120-166`,
  `sfd-160-221`).

La déclaration, elle, vit dans `ChainItem::$choices` (355.15, opaque par contrat depuis la
task-82). Le premier lecteur pourrait la relire sur son propre item ; **le second ne le peut pas** :
un permanent résout dès sa finalisation (337.2), donc l'item a **quitté la Chain** quand la
déclenchée de pose résout, et un sort crie `card_played` à sa résolution (419.4.a), c'est-à-dire au
moment même où il quitte la Chain.

## Décision

**⚖️ n°2 (option A) — un FAIT, et non une relecture de l'item.**
`Boardgame::SCHEMA_VERSION` passe de **1.52 à 1.53**, et `EventFacts` gagne **une clef** :

| Clef | Type | Ce qu'elle dit | Règle |
|---|---|---|---|
| `additional_cost_paid` | `bool` | la DÉCISION de l'étape 2 sur le coût additionnel optionnel de la carte jouée | 356.4.f.1 |

Elle est posée par `PlayCard::begin()` **sur l'item ET sur le cri `card_played`** — un seul endroit
la calcule, deux lecteurs la lisent. La 1.42 avait déjà cette forme pour l'`energy_spent` (444.1) :
un fait daté du pas qui l'a crié, parce que rien ne le relit ensuite.

**L'option B — recopier la déclaration sur la `CardInstance`** est refusée : ce serait un état
d'entrée qui ne sert **qu'à** une déclenchée, qui survivrait au tour, et qui devrait être effacé par
un chemin que personne n'écrirait. La 356.4.f.1 décrit une décision de l'étape 2, pas une propriété
de l'objet posé.

**C'est un BOOLÉEN et jamais un montant**, et la règle l'écrit dans la phrase suivante : « *It
doesn't matter how much the player actually paid.* » Un nombre serait faux deux fois — une remise de
la 356.4.f peut ramener le coût à zéro sans que la décision cesse d'avoir été prise, et un coût NON
standard (357.2) ne se chiffre pas du tout.

## Ce qu'un payload 1.52 signifie

**« *Aucun fait ne dit si un coût additionnel a été payé.* »** C'est la lecture **EXACTE** et non un
défaut, et c'est mesurable dans le code d'avant : le compilateur refusait les **36** nœuds de la
356.2 sans mot-clef par leur nom (`additional_cost:{obligation}:{coût}[:{conséquence}]`), donc
**aucune carte ne pouvait en déclarer un** — et les onze `conditional:named:paid_additional_cost` du
corpus étaient refusés par leur propre nom.

**Un plateau MONTÉ À LA MAIN ne pouvait pas le porter non plus** : `EventFacts::__construct()`
**LÈVE** sur une clef inconnue depuis la 1.42, donc aucun test ne pouvait en écrire une.

## Ce qui NE monte PAS avec elle

**La DÉCLARATION elle-même ne se stocke nulle part de neuf** : elle vit dans `ChainItem::$choices`
sous la clef `additional`, un tableau **opaque** par contrat — la stance de `accelerate` et `repeat`
(task-82), qui n'ont fait monter aucune version.

**Le COÛT ne se stocke pas non plus** : il se **recompile** depuis l'artefact
(`AdditionalCostShape::costOf()`), la stance des 1.31, 1.34, 1.37 et 1.44.

**Aucune clef ABSENTE n'est un `false`** : la clef n'est posée que par une carte qui écrit un coût
additionnel **optionnel**. Absente, la question ne se posait pas ; `false`, le contrôleur a décliné.
Les deux ne font rien, et les distinguer est ce qui permet à une mesure de compter les déclarations.

## Conséquences

- `EventFact::accepts()` refuse un entier sous cette clef comme il refuse un booléen sous
  `excess_damage` : PHP convertit les deux en silence, et un `additional_cost_paid: 1` se relirait
  comme un montant que la 356.4.f.1 interdit ;
- un **nouveau prédicat** entre au dictionnaire fermé des conditions,
  `AdditionalCostWasPaid` — le SECOND de ce dossier à ne poser aucune question au plateau, après
  `EventFactIs` (ADR 0059) ;
- le cri d'un **permanent** part à la pose (419.4.a) et porte le fait sans porter d'Energy ; celui
  d'un **sort** part à sa résolution et porte les deux — le fait vient de l'item, l'Energy de
  l'étape 4 ;
- `PlayCard::begin()` gagne un argument, `carriesOptionalAdditionalCost`, lu de l'offre comme
  `carriesAmbush` et `isNonUnitGear` : `Game/` ne lit aucun corpus (§7.3), donc ce que la carte
  écrit lui arrive en argument.

## Origine

Rédigé pour la task-143, ⚖️ n°2 (option A), confirmé d'avance par Raulnet le 2026-09-22.
