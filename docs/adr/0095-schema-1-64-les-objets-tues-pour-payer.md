# ADR 0095 — Schéma 1.64 — les objets tués pour payer un coût additionnel « any number »

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : opus-moteur, sous le cadrage de la task-156 (n°3, aucun ⚖️ ouvert) — un schéma nommé par le brief (« *s'il en faut un, c'est 1.64 avec l'ADR 0095* »)
**Task** : `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`

## Contexte

```
355.13.   If a card specifies that a player chooses "any number" or "up to" some number of Game
          Objects to be affected, they may choose any number of available targets, including zero.
356.4.f.  Discounts can reduce additional costs, including to 0.
357.2.    In addition, pay any non-standard Cost summed in step 3 in any order.
```

`Commander Ledros` (ogn-231-298) : « *As you play me, you may kill any number of friendly units as an
additional cost. Reduce my cost by [Order] for each killed this way.* » La remise dépend du NOMBRE
d'objets tués, et ce nombre n'est écrit nulle part au moment où le Total Cost se rechiffre : l'arrêt
de la 1.44 (`SuspensionStage::ActivationCost`) qui fait désigner les objets se referme AVANT le
paiement du pool (`closeActivationCost()`), et `PlayCard::complete()` recalcule le prix APRÈS, au site
unique (`CostResolver::totalFor()`). Aucune donnée du plateau ne le redérive — les objets sont au Trash
parmi d'autres.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.63 à 1.64** : les `choices` d'un item de la Chain gagnent les
clefs **`additional_kill:{rang}`** → `instanceId`, une par objet tué pour payer, écrites par
`PlayCard::killForCost()` et comptées par `ChainItem::killedForAdditionalCost()`. Le Total Cost
multiplie la remise par ce compte (`CardAdditionalCost::$reducesPerKill`).

**Pas une clef `target:`** : la 355.10.c dit qu'un coût ne cible pas (« *As an additional cost to play
me, kill a friendly unit* doesn't target anything »), donc ni la 809 ni un « *can't be chosen* » ne
s'y appliquent, et la table des cibles ne doit pas les voir.

**L'alternative écartée — faire choisir le NOMBRE à l'étape 2 dans l'identifiant de la forme
(`additional:{n}`)** : l'⚖️ n°1 de la task-143 a posé UNE clef de déclaration, `additional`, et un
nombre dans l'identifiant en ferait autant qu'il y a de candidates ; il faudrait aussi le stocker.

## Ce qu'un payload 1.63 signifie

**« *Aucun objet n'a été tué pour payer.* »** C'est la lecture **EXACTE** : le compilateur refusait
`additional_cost:optional:kill:cost_modifier`, donc rien ne pouvait écrire ces clefs. La relecture
**LÈVE** sur une valeur qui ne nomme pas une instance (`ChainItem::fromArray()`).

## Conséquences

- `Commander Ledros` entre ; l'arrêt s'ouvre sur une question par candidate et l'entrée `keep` de la
  436.1.a (réemployée, règle 355.13) permet de s'arrêter à tout moment, zéro compris ;
- la forme déclarée se chiffre, à l'offre, au prix de la forme nue (personne n'est encore mort) : une
  carte payable SEULEMENT en tuant n'est pas offerte — le moteur offre moins que la carte (ADR 0006) ;
- `Kraken Hunter` (« *for each buff you spend* », que la grammaire écrit « *for each friendly* ») et
  `Atakhan` (deux remises liées) restent refusés par leur nom.
