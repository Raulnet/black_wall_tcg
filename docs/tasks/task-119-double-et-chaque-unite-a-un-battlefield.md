# Task 119 — DOUBLE (432) et « *deal N to all units at battlefields* » (355.10.b) : deux handlers, un montant lu sur la cible et une population par lieu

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
8. Documentation : ce dossier ; `.agent/moteur.md#le-snapshotting` — une phrase (« Double est
   son second occupant ») ; `#la-destination-dun-token` — le quatrième énumérateur ;
   `make measures-index`.

## Hors périmètre — nommé

- **les Replacements** : Lotus Trap (double des dégâts « would be »), `effect:prevent_damage` (437,
  2 cartes), `effect:replace` (3) — le point d'interception de la 370 ;
- **une RÉPARTITION de dégâts** (Alpha Strike) ;
- **`effect:gain_control`** (4 cartes, 189) — un changement de contrôleur, un chantier à part ;
- **donner une capacité activée** (Dominus), si la mesure la nomme.
