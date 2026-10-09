# ADR 0067 — Schéma 1.47 — le Power UNIVERSEL du Rune Pool (163.2.b)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-14
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 et n°2 de la task-112, options A, tranchés le 2026-09-14)
**Task** : `docs/tasks/task-112-le-power-universel.md`

## Contexte

```
163.2.a. Power has a Domain.
163.2.b. Universal Power … may be spent as Power of any Domain.
166.1.   Each player has a Rune Pool.
316.3.   Each player's Rune Pool empties. Any unspent Energy and Power are lost.
429.1.   Adding is the action of putting resources into a player's Rune Pool.
```

Quatre textes du corpus ajoutent un Power **universel** — `[Add] [A]` —, dix cartes au total :
`Daughter of the Void` ×3 et `Fire Below the Mountain` ×2 (fléchés, 377.2.b), les deux tokens `Gold`
(libres, payés d'un `kill`), `Jhin, Murderous Artist` ×2 (une Energy **et** un universel, par une
déclenchée) et `Honeyfruit`. C'était la **famille de tête** du backlog des mécaniques.

**La moitié du chemin était déjà écrite, et c'est ce qui rend la montée petite** :
`AddAbility::poolKey()` rendait `universal` depuis la task-33, et `RunePocket::$anyPower` était
sérialisé depuis la task-104 **sans producteur** — le champ avait été posé là où ces cartes
arriveraient. Ce qui manquait n'était pas la lecture du nœud mais **un endroit où le crédit
atterrisse et un chemin pour en repartir** : le compilateur refusait donc `add_resource:
power_without_domain` en disant vrai.

**Ce que le Power universel N'EST PAS** : le `[A]` d'un **coût** (135.2.e.5, « *can be paid by Power
of any Domain* »), qui est `CardCost::$anyPower` et que la task-102 a ouvert. Celui-ci est le `[A]`
d'une **ressource**, l'autre moitié du même symbole. Les deux ne se rencontrent qu'au paiement.

## Décision

**⚖️ n°1 (option A) — une COLONNE de plus dans `Player::$powerPool`**, sous la clef
`AddAbility::UNIVERSAL_POWER` (`universal`), celle que `poolKey()` rendait déjà : un `[Add] [A]`
entre par le **même** chemin qu'un `[Add] [Fury]`, et `AddAbilities::add()` n'a pas une ligne de
plus. Le schéma passe de **1.46 à 1.47**.

L'option B — un champ `universalPower` à côté — aurait écrit à deux endroits une ressource que la
163.2.b range parmi les Power, et aurait demandé une branche à chacun de ses six lecteurs.

**Une poche fléchée porte le sien dans `anyPower`**, et c'est le champ de la 1.45 qui trouve son
producteur. La poche l'**adresse par la même clef** que les domaines (`powerAvailable()`,
`addPower()`, `takePower()`), donc aucun appelant ne branche sur « est-ce universel » — le porter
dans `$power` l'aurait écrit à deux places dans le même objet.

**⚖️ n°2 (option A) — il paie EN DERNIER**, après le Power du domaine demandé et après les poches
applicables (054, task-104), **et aucune question n'est posée**. C'est la ressource la plus libre du
pool : la dépenser avant un Power de domaine priverait le contrôleur d'un choix futur sans rien lui
rendre — le raisonnement de « les poches d'abord » lu dans l'autre sens, une poche passant en
premier parce qu'elle ne peut payer que ceci. « Une question à réponse unique ne se pose pas » :
l'option B (laisser le contrôleur choisir, 444.2.c) aurait ajouté une attente sans occupant et
demandé une politique de plus à chaque siège CPU.

**Un payload 1.46 signifie donc « *aucun Power universel n'a jamais été ajouté* »**, ce qui est la
lecture **EXACTE** et non un défaut : le refus du compilateur interdisait à tout plateau antérieur
d'en porter un, et `anyPower` valait `0` partout.

## Conséquences

- **la version monte pour ce qu'un payload peut PORTER, et non pour ce qu'une relecture
  refuserait** : `powerPool` est une table `clef => nombre` dont `Player::fromArray()` ne lève sur
  aucune clef — il n'y a jamais eu de vocabulaire fermé à franchir ici, à la différence de
  `ResourcePurpose::fromArray()` (1.45) ou de `GameEvent::from()` (1.46). C'est l'[ADR 0024](0024-la-task-30-ne-fait-pas-monter-la-version.md)
  lu à l'endroit : un champ posé **sans** écrivain ne fait pas monter la version, un champ qui gagne
  son écrivain la fait monter ;
- **ce n'est PAS une seconde zone** : la 166.1 ne donne qu'un Rune Pool par joueur, et la 316.3 le
  vide en entier — `clearExpiringResources()` écrase `powerPool` et n'a pas une ligne de plus ;
- **la couverture le compte en RENFORT de la couleur demandée, jamais à sa place** :
  `CardCost::coveredBy()` accepte `pool[domaine] + pool[universel] >= power`, et `array_sum()`
  portait déjà l'universel pour la part sans couleur (809.1.c.1). La lecture et le geste ne peuvent
  pas diverger, les deux appliquant le même ordre ;
- **`PaymentSolver` le traite en COLONNE et jamais en domaine** : `payableDomains()` en aurait fait
  un domaine de plus, sur lequel une répartition de la 809.1.c.1 se serait échouée faute de source.
  Il est donc retiré de la table par domaine puis réintroduit à deux endroits — colonne de
  répartition pour la part sans couleur, renfort de la part colorée à hauteur de ce que la première
  n'a pas pris —, et l'énumération couvre tous les partages. **Un désaccord entre le solveur et la
  couverture serait une carte offerte que la pose refuserait**, ce qui est le seul défaut qu'une
  ressource fongible puisse produire ;
- **aucune SOURCE du corpus n'alimente cette colonne, et c'est mesuré** : une source est une carte de
  la Base qu'on épuise pour un `[Add]` (357.1.a), or deux des quatre cartes sont des **Legends**
  (jamais à la Base), les deux `Gold` demandent un `kill` en plus de l'épuisement et
  `RiftboundActivatedAdds` les écarte pour ça, et `Jhin` ajoute par une **déclenchée**. Le filtre du
  solveur est écrit pour être juste, pas parce qu'un occupant l'exerce ; ce qui l'atteint réellement
  est le **pool** ;
- **la projection sert la colonne sous son nom** (166.3) — `seats[i].powerPool.universal`, et
  `pockets[].power` porte la sienne. Ce n'est **pas** la clef `power` d'un `pay.detail`, dont le
  vocabulaire fermé reste celui des domaines : là on dit ce qui reste à PAYER, ici ce qu'on TIENT.
  **Aucun pixel ne la rend** (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`) ;
- **l'annulation suit la ressource** : `AddAbility::stillInPool()` interroge la poche de sa capacité
  et y adresse `universal` comme un domaine — la garde de `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`
  n'a pas une ligne de plus ;
- **un `[Add]` dont le domaine est une chaîne VIDE reste refusé**, sous un nom à lui
  (`add_resource:power_domain_empty`) : c'est une couleur que la grammaire a perdue, et la confondre
  avec l'absence de couleur crediterait un universel là où la carte imprime un domaine. **Zéro
  occupant au corpus** ;
- **le `[A]` d'un coût de base de déclenchée garde son refus** (`cost_gated:optional:power_without_domain`,
  `cost_gated:resolution:power_without_domain`) : c'est un **coût**, pas une ressource, et
  `optionalCostOf()` ne lit pas la colonne `anyPower` que `activationCost()` additionne depuis la
  task-102. Le nom reste, la justification change.

## Origine

Rédigé pour la task-112 (tranche 1), d'après ses ⚖️ n°1 et n°2.
