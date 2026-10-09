# ADR 0063 — Schéma 1.45 — les POCHES FLÉCHÉES du Rune Pool (377.2.b, 429.1, 316.3, 002)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-12
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°2 de la task-104, option A, tranché le 2026-09-12)
**Task** : `docs/tasks/task-104-les-poches-flechees-du-rune-pool.md`

## Contexte

```
166.1.   Each player has a Rune Pool.
316.3. Each player's Rune Pool empties. Any unspent Energy and Power are lost.
377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must
         be true in order to activate the ability in question.
429.1.   Adding is the action of putting resources into a player's Rune Pool.
002.     Card text supersedes rules text.
```

Le Rune Pool de ce moteur porte de l'Energy et du Power **librement dépensables** : rien de ce que
la 166 décrit ne borne un usage. Six cartes du corpus écrivent le contraire — « *[Add] [2]. Use only
to play spells* » (`Lux, Crownguard`), « *Use only to play gear or use gear abilities* » (`Fire
Below the Mountain`), « *Spend this Energy only to play units or activated abilities of units*
» (`Butcher of the Sands`), « *Spend this Energy only during showdowns* » (`Scorn of the Moon`).

**Le règlement n'a AUCUNE règle numérotée pour une ressource à usage borné** : la borne est du texte
de carte (002). Ce que la 377.2.b nomme est l'ACTIVATION (« *must be true in order to activate* »),
or ces phrases bornent la DÉPENSE — la ressource est déjà ajoutée quand la question se pose. Une
poche est donc un **état du Pool** et non une garde de l'offre, et rien ne la redérive.

## Décision

`Player` gagne `pockets[]`, chacune `{purpose, energy, power{domaine: n}, anyPower}` et **clefée par
sa borne**. Un `[Add]` fléché écrit dans une poche, un `[Add]` libre dans le pool comme avant ; la
**316.3 vide les poches avec le reste** ; `AddAbility::stillInPool()` lit la poche de sa capacité ;
la relecture d'une borne inconnue **LÈVE**. Le schéma passe de **1.44 à 1.45**.

**Un payload 1.44 signifie donc « *tout ce que le pool porte est librement dépensable* »**, ce qui
est la lecture EXACTE : le compilateur refusait les deux grammaires de la borne par leur nom
(`activated:use_restriction:purposes`, `add_resource:spend_restriction`), donc aucun plateau
antérieur ne pouvait porter une ressource fléchée.

## Conséquences

- **la clef est ABSENTE quand il n'y a aucune poche**, la stance des `facts` de la 1.42 : un
  snapshot d'une partie sans `[Add]` fléché reste byte pour byte celui d'un moteur 1.44 ;
- **la poche est clefée par sa BORNE et jamais par la carte source** (l'option B du ⚖️ n°2) : ce que
  la carte borne est la ressource, pas la capacité qui l'a produite, donc deux `[Add]` qui flèchent
  la même chose remplissent la même poche. Clefer par carte aurait multiplié les clefs pour la même
  question et fait répondre « non » à un paiement que deux poches couvrent ensemble ;
- **une borne a N clauses et pas une** — un écart NOMMÉ au ⚖️, qui écrivait `purpose: {action?,
  cardTypes?, window?}` au singulier : `Fire Below the Mountain` écrit « *play gear **or use gear
  abilities*** », deux façons de dépenser une **même** poche. `ResourcePurpose` porte donc une liste
  de clauses dont il suffit qu'une admette — deux poches auraient SÉPARÉ la ressource, ce qu'aucune
  carte ne dit ;
- **ce n'est PAS une seconde zone** : la 166.1 ne donne qu'un Rune Pool par joueur, et la 316.3
  n'a pas une ligne de plus à écrire — `clearExpiringResources()` vide les poches avec le reste ;
- **la relecture LÈVE sur une borne inconnue** (`ResourcePurpose::fromArray()`, `PurposeWindow::from()`),
  la stance de `RestrictedPermission::from()` : une poche qu'un moteur plus récent sait borner ne
  doit jamais se relire comme une poche libre, ce qui rendrait dépensable une Energy que la carte
  interdit — c'est-à-dire PLUS que la carte ;
- **`anyPower` est porté et n'a AUCUN producteur**, et c'est dit plutôt que tu : la 163.2.b décrit
  un Power **Universal** que cinq cartes du corpus produisent (« *[Add] [A]* ») et que le
  compilateur refuse par son nom (`add_resource:power_without_domain`). Le champ est écrit parce que
  c'est **là** que ces cartes arriveront — trois d'entre elles flèchent leur Power — et pas parce
  qu'un chemin l'écrit ;
- **l'annulation suit la ressource** (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`) : la garde
  reste la MÊME fonction, `AddAbility::stillInPool()`, qui interroge la poche de sa capacité quand
  elle en a une. Lire le pool libre aurait répondu « non » sur une Energy encore entièrement là ;
- **la projection sert `seats[i].pockets`** aux deux sièges (166.3, un Rune Pool est de
  l'Information Publique), avec la borne en **identifiants** et jamais en phrase. Aucun pixel ne les
  rend — la remontée est dans `src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`.

## Origine

Rédigé pour la task-104 (tranche 2), d'après son ⚖️ n°2.
