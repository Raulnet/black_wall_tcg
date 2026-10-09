# Task 119 — DOUBLE (432) et « *deal N to all units at battlefields* » (355.10.b) : deux handlers, un montant lu sur la cible et une population par lieu

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 17 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : un Double est un
`ActiveEffect` arithmétique (477.3) dont le montant est lu à l'application, comme le snapshotting de
la 92 ; un « *each* » par lieu est une population, et une population ne se stocke pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `5d0ae913`, 2026-09-14)

### `effect:double` — 5 cartes à obstacle unique (« Les effets sans handler », 7 nœuds)

| Carte | Le texte | Ce que le Double porte | Autre obstacle ? |
|---|---|---|---|
| `Vi, Hotheaded` (unl-030-219, -a) | *[2][Fury]: Double my Might this turn.* | la Might de la SOURCE | non |
| `Last Stand` (ogn-069-298) | *Double a friendly unit's Might this turn. Give it [Temporary].* | la Might d'une CIBLE | `[Temporary]` accordé (816, 57) — écrit |
| `Dominus` (ven-142-166) | *This turn, double a unit's Might and give it « [X][X]: Ready me ».* | la Might d'une cible | **donner une capacité ACTIVÉE** — à mesurer, probablement refusé par son nom |
| `Lotus Trap` (unl-013-219) | *Choose a unit. Double all damage that would be dealt to it this turn.* | des DÉGÂTS « *would be* » | un **Replacement** (370) — **reste refusée par son nom** |

```
432.1.   Doubling is the act of increasing a numeric attribute by an amount equal to that
         attribute's current value.
432.1.a. This creates an effect that modulates that attribute by that specific amount for the
         duration specified by the Game Effect that instructed the player to perform this action.
432.2.   Doubling is a Limited Action.
```

La 432.1.a dit tout : **un `+X this turn` dont X est la Might COURANTE de l'objet à l'instant de
l'application** — le snapshotting de la 477.3.b que la task-92 a écrit (`EffectExecutor::modify()`
`#snapshot` lit la Might courante par `UnitMight`), avec un montant qui est un `DerivedAmount`
« la Might de la cible » — la 101 a écrit « la Might de la SOURCE » (710) ; ici c'est celle de
l'objet doublé, lue par le même résolveur. Une unité renforcée ensuite garde son +X : c'est ce que
« *that specific amount* » garantit.

### `targeting_effect:deal_damage:each:zone:battlefield` — 5 cartes à obstacle unique

| Carte | Le texte | La population | Issue |
|---|---|---|---|
| `Flurry of Blades` (ogn-133-298) | *Deal 1 to all units at battlefields.* | toutes les unités de TOUS les lieux | entre |
| `Tibbers` (ogs-018-024) | *When you play me, deal 3 to all units at battlefields.* | idem | entre |
| `Unchecked Power` (ogn-123-298) | *Exhaust all friendly units, then deal 12 to ALL units at battlefields.* | idem | entre (l'`exhaust` each est écrit) |
| `Firestorm` (ogs-002-024) | *Deal 3 to all enemy units at A battlefield.* | les unités ennemies d'UN lieu — **lequel ?** | une question (449.1, l'arrêt `Location`) |
| `Alpha Strike` (unl-192-219) | *…deals damage equal to its Might split among enemy units at battlefields.* | une RÉPARTITION | **reste refusée** par son nom (`deal_damage:split`) |

Le refus est nommé au compilateur (`RiftboundEffectCompiler.php:8668-8682`, « *355.10.b contre
355.10.d — voir `#each-sans-zone`* ») : un `each` dont la description dit « *at battlefields* » est
refusé parce que la zone Battlefield n'était pas une population lisible pour un `each`.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/ModifierInstruction.php`, `EffectExecutor::modify()` `#snapshot` (92, 477.3.b) —
  le montant lu à l'application, `ActiveEffect::$amount` ; `Game/Effect/DerivedAmount.php` — la
  Might de la source (101) ; `Game/Layers/UnitMight` ;
- `Game/Effect/ExecutableEffect.php` — la liste fermée des effets exécutables, où `double` entre
  (432) ; `EffectDictionary.json` — `double` (432, « *Doubling* ») ;
- `RiftboundEffectCompiler.php:8579-8682` — `#each-sans-zone`, le refus `:each:zone:battlefield` ;
  `Game/Effect/Condition/BoardPopulation.php` (84) — le balayage d'une population par
  `TargetRequirement` ; `RiftboundTargetView` — les candidates d'un `each` à la résolution (56) ;
- `SuspensionStage::Location` (1.34), `RiftboundLocationChoice` (73), `PlayDestinations::forToken()`
  (96 — « *une source de plus n'est pas un genre de plus* ») ;
- `Game/Action/DealDamage` (417) — le geste, par unité.

## Spécification — deux tranches, un commit chacune

### T1 — Double

1. **⚖️ n°1 — Double est un `+X this turn` dont X est lu à l'application** : **option A** —
   `ExecutableEffect::Double` compile en un `ModifierInstruction` de Might dont le montant est un
   `DerivedAmount` **« la Might courante de l'objet modifié »** (une forme de plus, à côté de « la
   Might de la source » de la 101), résolu par `EffectExecutor::modify()` **par cible** (un `each`
   doublerait chaque unité de sa propre Might), et posé en `ActiveEffect` arithmétique (477.3) avec
   la durée de la carte — le snapshotting de la 92 garantit « *that specific amount* » : une unité
   renforcée ensuite garde son +X. Aucun schéma : `ActiveEffect::$amount` porte déjà un entier.
   **Option B** — un `ActiveEffect` « ×2 » relu à chaque calcul : contredit la 432.1.a (« *that
   specific amount* »), et relancerait le point fixe de la 476 sur lui-même.
2. **Lotus Trap** (« *double all damage that would be dealt* ») **reste refusée par son nom** : un
   Replacement de dégâts (370, 437 Prevent est son voisin), sans point d'interception. **Dominus** :
   la moitié « give it *[X][X]: Ready me* » est un accord de capacité ACTIVÉE — à mesurer ; si rien
   ne la lit, la carte reste refusée sur cette moitié, nommée (`grant_ability:activated`), et le
   Double n'aura que trois cartes.
3. Tests : Vi à 3 puis 6, renforcée à +1 après → 7 (pas 8) ; Last Stand double ET donne
   `[Temporary]` ; le +X tombe à la 317.2.c ; un `each` monté à la main double chaque unité de sa
   propre Might.

### T1 bis — « each unit at battlefields »

4. **⚖️ n°2 — la population « *at battlefields* » et le lieu choisi** : **option A** — un `each`
   dont la zone est TOUS les Battlefields entre par la population qu'`RiftboundTargetView` énumère
   déjà pour un `each` (56), bornée aux Locations Battlefield (141.1.a.1, `atBattlefield` :8671) —
   Flurry of Blades, Tibbers, Unchecked Power ; **Firestorm** (« *at A battlefield* ») pose la
   question de la 449.1 par l'arrêt `Location` existant avec un TROISIÈME énumérateur… non : un
   QUATRIÈME (73 le Move, 88 le Play, 96 le token) — les Battlefields du Board, tous, y compris
   ceux qu'on ne contrôle pas — puis le `each` se borne au lieu retenu (`choices['location:{rang}']`,
   relu à l'exécution). « *Une source de plus n'est pas un genre de plus* » : même `kind`, même
   identifiant `location:{rang}:{id}`, même politique `first_location`. **Option B** — refuser
   Firestorm par son nom et n'entrer que les trois « all battlefields » : une question dont l'arrêt
   existe, laissée sous un mot.
5. **Alpha Strike** (« *split among* ») **reste refusée par son nom** (`deal_damage:split`, 417 —
   une répartition est N questions de montant, sans arrêt qui les porte).
6. Tests : Flurry of Blades blesse chaque unité de chaque lieu et aucune à la Base ; Firestorm
   demande le lieu (deux Battlefields = une question, `first_location` prend le premier) et ne
   blesse que les ennemies de ce lieu ; Tibbers part à la pose (419.4.a) ; Unchecked Power
   exhauste avant de blesser (359.3.d).

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/467/636**), la somme close des dix, le
   backlog (`effect:double` disparaît de « sans handler ») ; **deux paires CPU**, 30 parties,
   graines 1..30, `php -d memory_limit=4G` : Lux/Garen (**14-16, 17 270 pas**) et une paire qui
   porte Vi Hotheaded, Last Stand, Tibbers ou Flurry of Blades. 0 gel — un `deal 12 to ALL`
   (Unchecked Power) est le genre de pas qui vide un Board et fait crier N `permanent_killed` :
   le lot de déclenchements de la 383.3.d (`#le-plafond-dordre`, `MAX_ORDERED` = 4) est à
   surveiller.
8. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#le-snapshotting` — une phrase (« Double est
   son second occupant ») ; `#la-destination-dun-token` — le quatrième énumérateur ;
   `make measures-index`.

## Hors périmètre — nommé

- **les Replacements** : Lotus Trap (double des dégâts « would be »), `effect:prevent_damage` (437,
  2 cartes), `effect:replace` (3) — le point d'interception de la 370 ;
- **une RÉPARTITION de dégâts** (Alpha Strike) ;
- **`effect:gain_control`** (4 cartes, 189) — un changement de contrôleur, un chantier à part ;
- **donner une capacité activée** (Dominus), si la mesure la nomme.

---

## Mesures

**Livrée le 2026-09-14**, deux tranches (`bd6fd823` T1, T2 ci-dessous), en worktree sur `bc2934a9`.

### Couverture — `make effects-coverage`, avant / après

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| **avant** (`bc2934a9`) | 81 | 478 | 621 | 4 |
| **après** | **85** | **481** | **614** | 4 |

La référence du cadrage disait `77/467/636` : elle datait de la task-111, et six tranches ont passé
entre-temps. Ce qui est publié ici est le relevé **rejoué sur le worktree**, avant la première
modification.

### La somme close des DIX

| Carte | Issue | Détail |
|---|---|---|
| `Vi, Hotheaded` (unl-030-219) | **entre** | un DOUBLE de sa propre source (355.10.d) |
| `Vi, Hotheaded` (unl-030a-219) | **entre** | la variante, même nœud |
| `Last Stand` (ogn-069-298) | **entre** | `modifier:might:increase:this_turn → modifier:grant_keyword:temporary:permanent` |
| `Dominus` (ven-142-166) | refusée | `unsupported_node: modifier:operation:grant_ability` — **mesuré**, et ce n'est PAS le nom que le cadrage annonçait (`grant_ability:activated`) : le refus tombe sur l'OPÉRATION du `modifier`, avant que sa charge utile soit lue. Le Double de cette carte compile ; c'est sa seconde moitié qui ne se lit pas |
| `Lotus Trap` (unl-013-219) | refusée | `unsupported_effect: double:attribute:none` — un Replacement de dégâts (370), pas une caractéristique d'objet |
| `Flurry of Blades` (ogn-133-298) | **entre** | « *at battlefields* », 355.10.d |
| `Tibbers` (ogs-018-024) | **entre** | idem, à la pose (419.4.a) |
| `Unchecked Power` (ogn-123-298) | **entre** | `exhaust → deal_damage`, l'`each` du coût et celui de l'effet |
| `Firestorm` (ogs-002-024) | **entre** | « *at **a** battlefield* », 355.10.b — la question de la 449.1 |
| `Alpha Strike` (unl-192-219) | refusée | `unsupported_field: deal_damage.source` — **et ce n'est pas `deal_damage:split`** que le cadrage annonçait : la carte fait infliger les dégâts par l'unité choisie, et ce champ-là bute en premier. Voir l'écart ci-dessous |

**Sept entrent, trois restent dehors.** L'arithmétique tient : +4 jouables avec effet (les quatre
sorts), +3 exécutables sans effet (les deux `Vi` et `Tibbers`), −7 refusées.

### Deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | Score | Pas | Gels | `location:` du `each` par lieu | Doubles résolus |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 226** | 0 | 0 (ses 40 `location:` sont des destinations de token) | 0 |
| `Annie Proving Grounds` / `Vi Champion Deck` | **5-25** | 13 747 | 0 | **39** | **162** |
| `Rumble Mecha Zero Battering Ram` / `Kai Sa …` | 5-25 | 14 862 | 0 | 0 | 0 |

La référence attendait **14-16 / 17 270 pas, identique graine par graine**. Le score ne bouge pas ;
**44 pas de moins**, et c'est le correctif `onSource` ci-dessous qui les déplace — mesuré : avant
lui, la même paire rendait 17 270 pas au pas près.

La troisième paire est en plus du cadrage, et pour une raison qu'il nomme : c'est celle qui porte
`Unchecked Power`, le « *deal 12 to ALL* » qui vide un Board. **Il est joué 15 fois sur 30 parties**,
et le lot de déclenchements de la 383.3.d **n'a jamais dépassé 3** (`order:0,1,2`, quatre fois, et
uniquement sur `Lux Proving Grounds`) — `MAX_ORDERED` reste à 4 et n'a pas été touché.

### Ce que le Double fait, chiffré

`Vi, Hotheaded` a une Might imprimée de **3**, et les montants posés sur le plateau sont **3, 6, 12
et 24** — l'échelle exacte d'un Double qui relit la Might COURANTE à chaque activation :

| X posé | ce que ça veut dire |
|---|---|
| 3 | première activation du tour — 3 → **6** |
| 6 | seconde — 6 → **12** |
| 12 | troisième — 12 → **24** |
| 24 | quatrième — 24 → **48** |

C'est « *that specific amount* » (432.1.a) vérifié en partie : un `ActiveEffect` « ×2 » relu à chaque
calcul aurait rendu la même valeur quatre fois. **162 activations acceptées sur 30 parties**, dans
27 parties sur 30.

### Le défaut que la mesure a trouvé — `onSource` ne posait RIEN

**C'est la trouvaille de cette task, et elle est ANTÉRIEURE à elle.** La première mesure rendait
**145 activations acceptées de `Vi, Hotheaded` et ZÉRO `activeEffect` de source Vi** dans les
snapshots. Le Double compilait, résolvait, et ne laissait rien.

`EffectExecutor::modify()` lisait sa cible par `onBoard()`, qui ne connaît que la cible **désignée** ;
or un pas `onSource` (355.10.d, « *I get +2 [M] this turn* ») n'en fige aucune, donc `findCard('')`
rendait `null` et la méthode sortait sans poser d'effet. Ni un refus, ni une erreur : une capacité
qui résout sans rien faire.

**Le défaut vaut pour les 103 nœuds `modifier:increase` que la task-56 avait rendus lisibles**, pas
seulement pour le Double — celui-ci l'a rendu *comptable*, en mettant un `onSource` sur le chemin
d'une paire CPU qui le joue 145 fois. Le correctif est d'une ligne : `modify()` passe par
`actedUpon()`, le lecteur **partagé** que `kill` et `empower` emploient déjà pour la même question
(`EffectStep` `#la-quatrieme`). Deux tests le tiennent, dont un daté.

**Aucun test ne le voyait**, et c'est ce qu'il faut en retenir : les tests d'un `modifier` passaient
tous une `targetInstanceId`. Le seul signal possible était une partie réelle.

### Le champ `distribution`, trouvé en passant

`distribution: split` (417, « *deals damage … split among enemy units* ») n'était lu **nulle part** —
ni consommé, ni refusé. Trois nœuds du corpus l'écrivent (`Alpha Strike`, `Kindlebeast` ×2), et un
`each` l'aurait appliqué **en entier à chaque membre**. Il entre dans `UNREPRESENTED_FIELDS` : les
trois cartes restaient refusées par ailleurs, donc **aucun chiffre ne bouge** — ce qui change est
qu'elles le sont par un garde plutôt que par chance.

### Les `qualifiers` — occupant mesuré, correction, test

`TriggerListener::withAlternatives()` et `underEmpoweredStatus()` perdaient `qualifiers` (task-98).
**Zéro occupant au corpus**, mesuré sur les 1 180 artefacts : aucun ne porte à la fois une
restriction `event_qualifier` et une seconde clause de Condition (383.2.a) ou un `[Empowered]`. Aucune
partie n'était donc fausse ; ce qui l'aurait été est la **carte suivante**, dont la capacité aurait
écouté sans sa circonstance — PLUS que la carte, sans une erreur.

`TriggerListenerCopyTest` confronte **chaque champ promu** à **chaque** constructeur dérivé, par
réflexion : un champ ajouté demain entre dans le test sans qu'on y pense. Vérifié dans les deux sens
(le test rougit quand on retire la ligne).

### Tests, stan, cs

| | avant | après |
|---|---|---|
| `make test` | 3 222 tests, 59 643 assertions | **3 239 tests, 59 775 assertions** |
| `make stan` | propre | propre |
| `make cs` | propre | propre |
| `make test-suites-check` | OK | OK (3 239 = 1 282 + 1 316 + 507 + 134) |

### Les écarts au cadrage, nommés

1. **Un schéma CardAst monte — 2.161 → 2.162.** Le cadrage tenait le ⚖️ n°2 pour une affaire de
   moteur ; elle ne l'était pas. Le docblock `#each-sans-zone` le disait déjà mot pour mot (« *ce
   qui le débloque est la grammaire, pas le moteur* ») : l'artefact écrivait le **même** nœud de
   zone pour « *at battlefields* » et « *at a battlefield* ». La grammaire, elle, lisait déjà les
   deux dans deux branches distinctes — la plurielle lexe en OBJECT, la singulière en ZONE —, donc
   ce qui manquait était d'**écrire** la différence : `ZoneRefNode.allLocations`, émis sur la seule
   forme plurielle. **4 artefacts changent**, les 63 autres pas d'un octet. Le schéma de PLATEAU,
   lui, ne bouge pas : `ActiveEffect::$amount` porte déjà l'entier snapshotté et la Location retenue
   n'est stockée nulle part.
2. **`double` n'entre PAS dans `ExecutableEffect`.** L'inventaire du cadrage l'y mettait ; le ⚖️ n°1
   option A dit qu'il compile en `ModifierInstruction`, et les deux ne peuvent pas être vrais à la
   fois — cet enum est la liste des Game Actions **à handler**, et un `modifier` n'en est pas une.
   Conséquence à lire : le refus `unsupported_effect: double ×5` **disparaît** de la couverture (le
   chiffre comparable), mais `effect:double` **reste** dans la source « vocabulaire des effets sans
   handler » du backlog, qui interroge `ExecutableEffect::handlerFor()`. Le cadrage annonçait sa
   disparition ; elle n'a pas eu lieu, et la corriger demanderait de changer ce que « handler » veut
   dire dans deux services de mesure — hors périmètre.
3. **Les noms de deux refus ne sont pas ceux que le cadrage prévoyait** : `Dominus` bute sur
   `modifier:operation:grant_ability` et non sur un `grant_ability:activated`, `Alpha Strike` sur
   `deal_damage.source` et non sur un `deal_damage:split`. Les deux restent refusées, et par un nom
   — c'est ce que le ⚖️ demandait.
4. **Le lieu retenu ne passe pas par `choices['location:{rang}']`.** Le cadrage le supposait ; ce
   n'était pas nécessaire : la réponse **fait le geste** (la stance de `createTokenAtChosenLocation()`
   et de `moveToChosenLocation()`), donc le lieu vit dans l'appel et rien n'a besoin d'être stocké.
5. **Un correctif hors cadrage a été livré** — `onSource` ci-dessus. Il n'est pas un élargissement
   de périmètre mais la condition pour que le ⚖️ n°1 existe en partie : sans lui, `Vi, Hotheaded`
   résout 145 fois et ne double jamais rien.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#le-snapshotting` — le Double est le **second occupant** de la 477.3.b, et la
  432.1.a emploie les mêmes mots (« *that specific amount* ») ;
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-token` — le **quatrième énumérateur** derrière l'arrêt de la
  449.1, et le premier dont la réponse ne soit pas une destination ;
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive` — une **quatrième lecture**, et la seule qui se fasse par
  CIBLE.

## Hors périmètre — ce qui reste dehors après cette task

- les **Replacements** (`Lotus Trap`, `effect:prevent_damage`, `effect:replace`) ;
- une **RÉPARTITION** de dégâts (`Alpha Strike`), désormais refusée par un garde nommé ;
- **donner une capacité ACTIVÉE** (`Dominus`), mesuré : `modifier:operation:grant_ability` ;
- `effect:gain_control` (4 cartes, 189) ;
- un `each` borné à un Battlefield porté par un `modifier` (477.3) et non par une Game Action : il
  garde son refus, **zéro occupant au corpus**, et le moteur applique moins que la carte plutôt que
  davantage.
