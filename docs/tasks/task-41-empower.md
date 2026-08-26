# Task 41 — Empower (441, 827, 828) : le statut, le mot-clef activé, et l'Empowered Ability

**Cadrée le 2026-08-26, seconde task du troisième plan.** Elle s'appelait « `use_restriction` » dans
le plan validé, et la mesure d'entrée l'a renommée : sur les **62** restrictions d'usage du corpus,
**50 sont `is_empowered`** — « *Use only if I'm Empowered* » n'est pas une garde d'offre, c'est la
moitié d'un mécanisme dont l'autre moitié (`empower`, un effet **sans handler**) n'existe pas. Moteur,
**trois tranches**, un schéma (le statut), zéro CSS, zéro JS attendu.

## Le fait

```
441.1.     Empowering is the act of rendering one or more Game Objects Empowered.
441.1.a.   Empowered is a binary state. A Game Object is Empowered or it isn't.
441.1.c.   If a Game Object is instructed to be Empowered when it is already Empowered, nothing
           additional happens.
441.2.a.   When a Game Object becomes Empowered as a result of the Empower game action, that is an
           event that can … be referenced by game effects and abilities.
441.3.     Empowering is a Limited Action.  (441.3.a : only when directed to by Game Effects.)
827.1.     Empower is an Activated Ability keyword.
827.1.c.1. It is functionally short for "[Cost]: Empower this. Play only if not Empowered."
827.1.b.1. The source game object is not a target of the Empower ability.
828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status, this
           card gains '[Text]'."
828.1.d.   If the Dependent Ability is a Triggered Ability whose condition is "When I become
           Empowered", it will be active and trigger when its source becomes Empowered.
```

C'est le **Buff de la task-23 (tranche 3) rejoué à l'identique** : un état binaire sur l'objet
(441.1.a ↔ 702.3), un geste qui ne fait rien s'il est déjà posé (441.1.c ↔ 426.1.c — et le cri suit
le geste), un événement (441.2.a ↔ `unit_buffed`), et une permission d'exception nommée sans
producteur (441.1.c.1 ↔ 426.1.b.2). Ce qu'il a en plus : le geste est une capacité **activée** par
mot-clef (827.1.c.1), donc le chemin de la task-29 — et `[Equip]` a montré (task-30) qu'un mot-clef
d'activation n'exige aucune ligne de ce chemin quand le compilateur sait lire son effet.

## Mesure d'entrée (2026-08-26, `main`)

- `unsupported_ability: activated:use_restriction` **56 cartes**, 62 restrictions : `is_empowered`
  **50**, « *use only to play spells* » (`purposes`) 4, « *play/activate gear* » 2, `once_per_turn` 2,
  conditions sur un événement (`card_played` ×2, `chosen` ×2) 4.
- `unsupported_effect: empower` — **68 cartes** portent l'effet `empower` (les `[Empower]` de
  Vendetta et quelques sorts), **59** portent `is_empowered`, **55** les deux (le mot-clef et sa
  Dependent Ability sur la même carte, 828.1).
- `unemitted_event` : l'agent compte les écoutantes de « *When I become Empowered* » (828.1.d,
  événement `empowered` ou équivalent dans `EventDictionary.json` — à vérifier, il peut manquer).
- Aucun deck des 36 n'est de Vendetta pour sûr : l'agent mesure lesquels portent une carte
  `[Empower]` avant de choisir la seconde paire de remesure.

## Références

- `Game/Action/Buff.php` (le précédent mot pour mot : `place()` rend un booléen, cri conditionnel,
  `#hors-effectexecutor`), `Game/CardInstance.php` (`$buffed`, `moveTo()` et la 124.1 — un statut
  tombe en quittant le Board), `Game/Trigger/GameEvent.php::UnitBuffed`, `Cleanup` (705 pour le Buff).
- La task-29 : `PlayCard::activate()`, `RiftboundActivations`, `ActivationPermission`,
  `RiftboundPlayableCards` `#le-cout-d-une-activation` ; la task-30 tranche 2 (`[Equip]` sans une
  ligne au chemin d'activation, `#equip-zero-ligne`, `fromKeywordId`).
- `RiftboundEffectCompiler` : le refus `activated:use_restriction`, `namedConditions`, et la façon
  dont un `static` conditionnel est refusé (828.1.b.1 est un `static` « *while Empowered* »).
- `.agent/database.md` (schémas 1.17 `buffed`, 1.19 `lastObservedMight`), `docs/tasks/task-23-…`
  tranche 3, `task-26-spend-buff.md`.

## Spécification — trois tranches

### Tranche 1 — le statut et le geste (441)

1. **`CardInstance::$empowered`** (booléen, 441.1.a), schéma **1.24** (ou le suivant libre au
   moment d'écrire — la 40 en prend peut-être un) : sérialisé, tombe à `null`/`false` en changeant de
   zone (124.1, comme `buffed` et `damage` — l'agent vérifie que la 441.2 « *on the board* »
   l'impose). Lecture ancienne exacte : rien ne pouvait empower.
2. **`Game/Action/Empower`** (441.3, Limited Action) : rend `true` si le statut a été posé, `false`
   sinon (441.1.c) ; le handler d'effet `empower` (`unsupported_effect: empower` → exécutable) sur la
   forme `target: self` d'abord (827.1.b.1 : la source n'est pas une cible), les autres formes
   refusées par leur nom.
3. **`GameEvent::Empowered`** (441.2.a, 827.2.a), cri **conditionnel au geste** comme `unit_buffed` ;
   écoutantes re-classées et nommées (828.1.d).
4. **Projection** : `empowered` servi à côté de `buffed` sur les cartes décrites (Base et
   garnison), `data-empowered` posé par présence dans `cards.js` — **aucun pixel**, la remontée
   `#unite-blessee` gagne un cinquième état, nommé dans `.agent/plateau.md`.
5. Tests : le geste, l'idempotence (441.1.c), le cri qui suit le geste, la chute en quittant le
   Board, la sérialisation dans les deux sens.

### Tranche 2 — `[Empower]`, la capacité activée (827)

1. **827.1.c.1 lu comme la 818.1.c.2** : `[Empower] [Cost]` est une capacité activée dont l'effet
   est `empower self` et dont la restriction intrinsèque est « *Play only if not Empowered* » —
   donc `use_restriction` **est** ce que ce mot-clef porte, et l'accepter ici est le point 2.
2. **`useRestriction` à condition `is_empowered` / « not Empowered »** lu par l'offre
   (`RiftboundActivations`) : une capacité dont la restriction n'est pas satisfaite **n'est pas
   offerte** (377.2.b), et le refus pour qui contourne la liste cite la règle. Les quatre autres
   formes (`purposes`, `once_per_turn`, événement) restent refusées **par leur nom** — `once_per_turn`
   demanderait une mémoire de tour, `purposes` la 429.2 généralisée (`add_resource`).
3. **Le coût** : 827.1.c.2 (ressources et non-ressources) — les coûts non standard de la task-29
   s'appliquent tels quels ; l'agent mesure les formes de coût des 68 `[Empower]`.
4. **Ce qui entre** : les `[Empower]` dont la Dependent Ability compile (tranche 3) — l'agent
   publie le compte. **Un siège CPU n'active jamais** (`#never-activates`) : la remesure Lux/Garen
   est attendue identique, et c'est la task-44 qui donnera un producteur CPU.

### Tranche 3 — l'Empowered Ability (828)

1. **828.1.b.1 est un `static` conditionnel** : « *While I have the Empowered status, this card
   gains [Text]* ». Trois formes à mesurer : un **déclenchement** (828.1.d — accepté : le listener
   n'est actif que si `$empowered`, dans `RiftboundTriggerDetector::source()`), un **modifier** de
   Might (une source du `LayersResolver` conditionnée au statut — la task-43 en écrit la
   généralisation, celle-ci n'écrit que la condition `is_empowered` sur `self`), un **mot-clef**
   accordé (idem, couche Ability).
2. Ce que le `[Text]` demande d'autre est refusé par son nom, et compté.
3. Tests : la Dependent Ability inactive avant, active après ; un déclenchement « *When I become
   Empowered* » qui part une fois.

## Décisions ⚖️ — TRANCHÉS

**TRANCHÉS le 2026-08-26 (Raulnet) : n°1 = A (le statut sur `CardInstance`, comme `buffed`), n°2 = A (statut et geste, puis l'activation, puis l'Empowered Ability).**

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — où vit le statut.** **A (recommandée)** : sur `CardInstance`, comme `buffed` — la 441.1.a
en fait un état binaire de l'objet, la 441.2 le borne au Board, et §7.3 l'autorise (une **entrée** du
calcul, pas une statistique dérivée). **B** : un `ActiveEffect` — faux : il expirerait à la 317.2.c,
et 441.1.c serait intenable (une liste accepte deux entrées).

**⚖️ n°2 — l'ordre des tranches 2 et 3.** **A (recommandée)** : le statut et le geste d'abord
(tranche 1), l'activation ensuite, la Dependent Ability en dernier — chaque tranche est mesurable
seule (la 1 par un sort qui empower, la 2 par l'offre, la 3 par le corpus). **B** : la 3 avant la 2 —
des cartes entrent plus tôt dans la couverture mais rien ne peut les empower en partie.

## Mesure de fin

`use_restriction` 56 → **≤ 6** (les quatre formes hors périmètre, nommées) ; `unsupported_effect:
empower` 68 → 0 sur la forme `self` ; les colonnes de `effects:coverage` par tranche ; schéma
1.24 (ou suivant) ; `make test` +N, stan, cs, suites ; Lux/Garen identique (aucun `[Empower]`, et un
CPU n'active pas) ; une seconde paire choisie pour une carte `[Empower]` **si un deck en porte** ;
`db-e2e` 7 plateaux inchangés attendus ; un plateau pré-monté `empower-offert` et son parcours si
un deck le permet (le menu de la task-32 offre l'activation tel quel).

## Hors périmètre — nommé

`once_per_turn` (une mémoire de tour), `purposes` (« *use only to play spells* », la 429.2
généralisée — task `add_resource`), les conditions d'événement (`card_played`, `chosen` — un
journal de tour, le ⚖️ n°2 de la task-35 rouvert un jour), la 441.1.c.1 (Empower multiple, sans
producteur), les `empower` à cible autre que `self` (la 355.5.b, task-40 tranche 3), le producteur
CPU de l'activation (task-44).
