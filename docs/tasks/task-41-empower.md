# Task 41 — Empower (441, 827, 828) : le statut, le mot-clef activé, et l'Empowered Ability

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

---

## Tranche 1 — LIVRÉE (2026-08-27)

### Le résultat, en une phrase

**Aucune colonne ne bouge — 19 / 103 / 1 058 au chiffre près**, et c'était mesurable **avant**
d'écrire une ligne : `unsupported_effect: empower` valait déjà **ZÉRO**. Le cadrage annonçait
« 68 → 0 sur la forme `self` » en supposant que 68 cartes étaient refusées par cet effet ; elles
sont refusées **plus tôt**, et le motif n'a jamais figuré au rapport.

### Ce qui a été écrit

| Pièce | Règle | Ce qu'elle fait |
|---|---|---|
| `CardInstance::$empowered` | 441.1.a, 441.2 | l'état binaire du Board, schéma **1.26** |
| `CardInstance::empower()` | 441.1.b, 441.1.c | pose le statut, et **dit** s'il l'a posé |
| `Game/Action/Empower` | 441.3 | la Limited Action, et le cri **conditionnel au geste** |
| `GameEvent::BecameEmpowered` | 441.2.a, 827.2.a | le **quatorzième** émetteur du moteur |
| `ExecutableEffect::Empower` | 441 | le handler, dixième `case` du vocabulaire écrit |
| `EffectStep::$onSource` | 827.1.b.1 | la **quatrième** façon de porter un objet |
| `projection…units[].empowered` | 441.2 | servi à la garnison **et** à la Base |
| `data-empowered` | — | posé par PRÉSENCE, **aucun pixel** |

### ⚠️ La mesure d'entrée était FAUSSE sur son chiffre principal

Le cadrage écrivait « `unsupported_effect: empower` — **68 cartes** portent l'effet ». Mesuré le
2026-08-27 sur les artefacts : **67 cartes** portent un nœud `empower` (68 **nœuds**, l'une en
portant deux), et **aucune** n'est refusée sous ce motif. Elles butent ailleurs :

| Ce qui les refuse AVANT | cartes |
|---|---|
| `unsupported_ability: activated:use_restriction` (377.2.b — la tranche 2) | **54** |
| `unsupported_keyword` | 3 |
| `targeting_effect` | 3 |
| `trigger_subject_unknown` | 3 |
| `unsupported_node` | 2 |
| `unemitted_event` | 1 |
| `unsupported_effect` (un **autre** effet) | 1 |

Le refus se pose sur la **première** chose qui bloque, et pour ces cartes c'est la restriction
d'usage de leur capacité activée — jamais l'effet. C'est le quatrième « écrit et inatteignable »
du dossier, après `discard`, `buff` et `spend_buff`.

### La FORME du nœud, mesurée

**68 nœuds `empower` sur 67 cartes**, et une seule forme domine :

| `target` | nœuds | Ce que le compilateur en fait |
|---|---|---|
| `determiner: self`, filtre vide, `reference: {role: self}` | **64** | **`onSource`** — 827.1.b.1, ce n'est pas une cible |
| `determiner: a` + `cardTypeIds` | 2 | un ciblage ordinaire de la 355.8 (441.1) |
| `determiner: a` + `cardTypeIds` + `excludes` | 1 | refusé par `requirement()`, par son nom |
| `determiner: a` + `namedConditions` | 1 | idem |

**ÉCART AU CADRAGE, assumé** : le hors-périmètre écarte « *les `empower` à cible autre que `self`* ».
Ils ne sont **pas** refusés par un garde écrit pour eux — ils retombent sur `requirement()`, qui les
accepte ou les refuse **par la forme de leur ciblage**, comme n'importe quel effet. Écrire un refus
les visant aurait demandé une garde que la 441.1 contredit (« *one or more Game Objects* ») et du
code en plus ; laisser la machinerie générale s'appliquer n'en demande aucun. Aucune de leurs quatre
cartes n'entre pour autant.

### Ce qui a bougé dans le rapport — QUATRE cartes changent de motif

Les trois colonnes sont identiques, et le JSON diffère sur **deux** lignes :

| | avant | après |
|---|---|---|
| vocabulaire : `empower` | `sans handler` | **`écrit, inatteignable (355.8)`, règle 441** |
| `unsupported_ability: activated_cost:disempower` | 6 | **2** |
| `unsupported_trigger: filter.excludes` | 2 | **6** |

Les quatre déplacées sont des écoutantes de `became_empowered` — `Soul's Reflection` (ven-151-166,
ven-195-166) et `Matriarch of War` (ven-153-166, ven-196-166). Leur déclencheur était **inerte**
(cas 1 de `#grain-action`), donc le compilateur passait outre et refusait sur la capacité activée
suivante ; il ne l'est plus, donc il refuse **sur le déclenchement**, plus tôt. C'est le cas de
`Fae Dragon` (`#fae-dragon-ne-bouge-pas`) : lever l'inertie d'une carte qui a **deux** obstacles ne
la déplace pas, ça change seulement lequel des deux parle.

**Le compte des déclencheurs neutralisés ne bouge donc pas** (6 → 6) : ces quatre capacités
n'y figuraient pas, leur carte étant refusée de toute façon.

### DIX écoutantes, et c'est ce qui distingue cet émetteur des quatre précédents

`became_mighty` (task-25), `buff_spent` (task-26) et les deux désignations (task-40, tranche 1) sont
entrés dans `GameEvent` **sans aucun auditeur au corpus**. Celui-ci en a **dix**, mesurées sur les
artefacts (828.1.d) : `Apprentice Mage`, `Tail-Cloaked Matriarch`, `Mel, Defiant Soul` ×3, `Kharox`,
`Soul's Reflection` ×2, `Matriarch of War` ×2. Aucune n'entre — mais le cri a des oreilles, ce qui
n'était jamais arrivé.

### Mesuré

- `riftbound:effects:coverage` : **19 / 103 / 1 058**, déclencheurs neutralisés **6**, identiques.
  Seules les deux lignes ci-dessus bougent dans le `--format=json` ;
- `make test` **2 067 → 2 091** (39 490 assertions), `test-suites-check` 2 091 = 1274+217+499+101 ;
- `make stan` [OK] No errors, baseline inchangée ; `make cs` 5 fichiers réécrits puis **0 sur 741** ;
- `js-check` OK, `js-test` **215 verts** (inchangé — `data-buffed` n'a pas de test unitaire, donc
  `data-empowered` n'en gagne pas un) ;
- `make db-e2e` rejoué : les **HUIT** plateaux remontent aux mêmes comptes (462 / 20 / 123 / 15 /
  118 / 17 / 46 / 117) ;
- `riftbound:game:measure` Lux/Garen : **17 / 50 / 31,4 / σ8,7, 18-12, 464 cartes, 2 165 taps,
  27 cibles, 289 résolutions, 13 856 pas**, suite identique graine par graine à la task-40 tranche 3 ;
- seconde paire **`Zed Champion Deck` / `Garen Proving Grounds`** — choisie parce que cette liste
  porte à la fois quatre cartes à effet `empower` **et** une écoutante (`Mel, Defiant Soul`) :
  **identique au chiffre près** avant et après (19,2 / σ2,7, 0-30, 134 cartes, 6 846 pas, 45 choix
  de la 422.1.a). Le « avant » est pris sur le même commit, `src/` et `public/` remisés ;
- base de mesure supprimée.

**⚠️ `make test` rend « OK, but there were issues! » — 3 notices PHPUnit**, toutes dans la suite
`core` et toutes **antérieures à cette tranche** : le même passage sur `main` en rend exactement
trois. Elles ne sont pas introduites ici.

### Écarté nommément

- **`[Empower]` l'activation** (827) et l'**Empowered Ability** (828) — tranches 2 et 3, ⚖️ n°2 ;
- **la 442 (Disempower)** : aucun handler, aucun appelant, et `CardInstance` n'a donc **pas** de
  méthode inverse. Écrire `disempower()` maintenant produirait un geste que rien n'atteint — et la
  symétrie de la 702.2 n'existe pas ici, la 441 et la 442 étant deux Game Actions distinctes ;
- **la 441.1.c.1** (Empower multiple) : nommée sur le champ, sans producteur. Deux nœuds du corpus
  portent `be_empowered_again` et aucun ne compile ;
- **un `became_disempowered`** : `EffectEventMap.json` écrit lui-même que la 441.2.a ne nomme
  l'événement que dans un sens, et l'inventer par symétrie serait la supposition que ce dépôt
  refuse ;
- **`buffed` à la Base** — défaut **antérieur** trouvé en servant `empowered` : la garnison le sert
  depuis la task-23 tranche 3, la Base ne l'a jamais servi. Nommé dans `RiftboundBaseView`
  `#le-buff-manque-ici`, **non corrigé** : il est inatteignable (aucune carte ne compile un `buff`)
  et le corriger déplacerait un payload pour une raison sans rapport avec l'Empower ;
- **la Legend Zone dans la projection** : la 827.1.a met `[Empower]` « *on permanents **and
  legends*** », et `seats[i].legend` est décrite par une autre vue. Elle ne peut pas porter le
  statut aujourd'hui — rien ne l'y pose —, et l'ajouter serait un champ servi sans producteur ;
- **un plateau pré-monté `empower-offert` et son parcours** : le geste est l'**activation** d'un
  `[Empower]`, que la tranche 2 ouvrira. Aucune suite de gestes réels n'atteint le handler
  aujourd'hui (`RiftboundPlayableCardsTest` `#empower-sans-carte`), donc le monter à la main
  éprouverait un plateau que personne ne joue.

### À vérifier au merge

`make js-e2e` et `make js-e2e-full` n'ont **pas** été rejoués. Une seule ligne de JS bouge
(`board.js`, un `data-*` posé par présence), `js-check` et `js-test` sont verts, et `make db-e2e`
remonte les huit plateaux aux mêmes comptes — mais aucun parcours navigateur n'a été passé, et c'est
une prédiction, pas une mesure.

---

## Tranche 2 — LIVRÉE (2026-08-27)

### Le résultat, en une phrase

**`[Empower]` s'active pour de bon — et AUCUNE colonne ne bouge, 19 / 103 / 1 058 au chiffre
près.** Les 50 capacités du corpus voient leur restriction d'usage lue, 35 deviennent offrables, et
**zéro carte n'entre** : leur Dependent Ability `[Empowered]` les retient, ce que la tranche 3
ouvrira. Ce qui bouge est la **lisibilité** — le refus opaque `activated:use_restriction` (56
cartes) disparaît au profit de trois lignes nommées, et 46 cartes tombent sur un motif plus profond.

### Ce qui a été écrit

| Pièce | Règle | Ce qu'elle fait |
|---|---|---|
| `ActivationRestriction` | 377.2.b, 827.1.c.1 | le vocabulaire fermé des conditions d'usage, **une** case |
| `RiftboundEffectCompiler::activationRestriction()` | 377.2.b | la LIT, et refuse les quatre autres formes **par leur nom** |
| `RiftboundActivation::$restriction` | — | elle voyage avec la capacité, comme le coût et les permissions |
| `RiftboundActivations::onBoard()` | 377.2.b | **deux** listes en un balayage : l'offerte et la restreinte |
| `PlayCard::assertUseRestriction()` | 377.2.b | le refus pour qui contourne la liste |
| `RefusalCode::CardAlreadyEmpowered` | 827.1.c.1 | le troisième « déjà » de l'enum, après `Exhausted` et `Readied` |
| `UnplayableLayer::Restricted` | 377.2.b | la **sixième** couche, et la première hors de la main |
| `UnplayableReason::AlreadyEmpowered` | 827.1.c.1 | le motif que le menu imprime |
| `RiftboundSeatGestures::restrictedActivation()` | 377 | l'entrée **grisée** avec son motif |

### La FORME de la restriction, mesurée — et ce n'est PAS `fromKeywordId`

Le cadrage demandait de mesurer « comment l'artefact l'écrit (`fromKeywordId: empower` ? une
`useRestriction` `is_empowered` niée ?) ». **C'est la seconde**, et la première n'existe pas :
`fromKeywordId` n'est posé que sur les **40 `[Equip]`** du corpus, jamais sur un `[Empower]`.

`KeywordAbilityResolver::buildEmpower()` déplie donc la 827.1.c.1 en une forme, la même pour les
cinquante :

```json
{"kind": "use_restriction", "purposes": null, "frequency": null,
 "condition": {"kind": "logical", "op": "not",
   "conditions": [{"kind": "named", "conditionId": "is_empowered",
                   "of": {"determiner": "self", "reference": {"role": "self"}}}]}}
```

**Ce qui identifie la restriction est donc sa forme et non un nom de mot-clef**, et c'est plus sûr :
une carte qui écrirait « *Use only if not Empowered* » en toutes lettres serait lue pareil. C'est
`#equip-zero-ligne` une seconde fois — un mot-clef d'activation est un raccourci d'écriture
(818.1.c.2, 827.1.c.1), et ce qu'il abrège se déplie à la **grammaire**.

**Le SUJET est vérifié et pas seulement la négation** (827.1.b.1, « *The source game object is not a
target of the Empower ability* ») : accepter `not(is_empowered)` sans lire son `of` ferait honorer
« *si CETTE AUTRE unité n'est pas Empowered* » comme une condition sur soi. Un test confronte les
deux bouts sur le corpus entier — ce que le compilateur a lu, et ce que l'artefact écrit.

### Les CINQ formes du corpus, et les quatre qui restent refusées

`activated:use_restriction` comptait **56 cartes** sous un seul mot et en compte **zéro** :

| Forme | Nœuds | Motif | Ce qu'elle demanderait |
|---|---|---|---|
| `logical:not` sur `named:is_empowered` de `self` | **50** | **lue** | rien — la 441.1.a est un état du plateau |
| `purposes` | 6 | `activated:use_restriction:purposes` | la 429.2 généralisée : un usage FLÉCHÉ de la ressource |
| `condition: event_occurred` | 4 | `…:event_occurred` | un journal de tour (⚖️ n°2 de la task-35, sans producteur) |
| `frequency: once_per_turn` | 2 | `…:once_per_turn` | une mémoire de tour sur l'objet |
| aucune des trois clefs | 0 | `…:shape` | écrit d'avance : une restriction qui ne dit rien ne devient pas `null` |

Dix **cartes** restent sous ces motifs (6 + 2 + 2) : les quatre nœuds `event_occurred` et les six
`purposes` se partagent moins de cartes que de nœuds, deux d'entre elles butant plus tôt.

**Un `null` n'est jamais un aveu** : une forme que le compilateur ne sait pas lire **refuse** la
capacité au lieu de rendre « aucune condition ». L'inverse aurait offert un geste que la règle
interdit — le silencieusement-faux que `#tout-ou-rien` refuse.

### Le COÛT — 827.1.c.2, mesuré sur les cinquante

La 827.1.c.2 dit que « *Empower costs may include both resource costs and non-resource costs* », et
les coûts non standard de la task-29 s'appliquent **tels quels** : aucune ligne n'a été écrite pour
eux.

| Forme de coût | Capacités | Servie ? |
|---|---|---|
| ressources (Energy, Power à domaine) | **32** | oui |
| `exhaust:self` | **3** | oui (357.2, task-29 tranche 2) |
| `power_without_domain` | 6 | non — 163.2.b, le Power Universal qu'aucune source ne produit |
| `discard` | 4 | non — 357.2, une Decision Request au milieu de l'étape 4 |
| `costModifiers` | 3 | non — 403.2 / 403.3 |
| `kill:not_self` | 1 | non — la source ne paie pas avec elle-même |
| `cost_choice` | 1 | non — « *Pay EITHER cost* », schéma 2.130 |

**35 offrables sur 50**, donc, et les quinze autres refusées **chacune par son nom** : la tranche
n'a caché aucun refus derrière la restriction qu'elle vient d'ouvrir.

### ⚠️ CE QUI ENTRE : RIEN, et les 46 tombent PLUS PROFOND

Le cadrage annonçait « *attendu : la Dependent Ability (828, tranche 3) retient la plupart* ». Elle
ne retient pas la plupart, elle retient **tout** — et le reste tombe sur son coût :

| Motif qui gagne | Cartes |
|---|---|
| `unsupported_ability: static` (828.1.b.1, le `[Empowered]`) | **+23** |
| `activated_cost:power_without_domain` | +6 |
| `activated_cost:discard` | +4 |
| `activated:cost_modifier` | +3 |
| `unsupported_node: optional` | +3 |
| `activated_cost:disempower` | +2 |
| `unsupported_node: choose`, `: conditional:replaces_previous`, `unsupported_effect: predict`, `activated_cost:kill:not_self`, `activated_cost:cost_choice` | +1 chacun |

Les onze lignes somment exactement **46**, c'est-à-dire les 56 d'avant moins les 10 qui restent sous
un motif de restriction nommé. Les quatre `[Empower]` manquantes (50 − 46) étaient déjà refusées
**avant** leur restriction, par un mot-clef ou un déclencheur.

**`Rhaast, Darkin Scythe` (ven-001-166) est le cas le plus lisible** : `RiftboundPlayableCardsTest`
affirmait `activated:use_restriction` sur elle, et affirme désormais `activated:cost_modifier` — sa
seconde phrase (« *cette capacité coûte [E]3 de moins si vous contrôlez 4 runes ou moins* », 403.2)
était le refus **suivant**, et il n'attendait que la levée du premier.

### Le verdict GRISÉ, et sa borne

`gestures` porte désormais une entrée `activate` **grisée** quand la restriction est le **seul**
obstacle : `{kind: activate, rule: 377, unavailable: {layer: restricted, reason: already_empowered,
rule: 827.1.c.1, detail: null}, abilityIndex: N}`.

**La borne est ce qui empêche ce champ de mentir** (`RiftboundActivations` `#restriction`) : une
capacité **impayable et** restreinte n'a **aucune** entrée. La griser sous « déjà Empowered »
nommerait le second obstacle en taisant le premier, et c'est exactement le motif fabriqué que
`RiftboundSeatGestures` `#jamais-un-verdict-invente` interdit. Un test HTTP le constate sur un
plateau dont les deux obstacles sont posés.

**Et c'est le premier verdict de ce dossier qui ne parle pas d'une carte de la main** — d'où la
sixième couche : `restricted` et non `not_now`, parce que la réponse **ne change pas au pas
suivant**. La 442 (Disempower) existe au règlement et n'a aucun handler, donc un `[Empower]` déjà
activé le reste tant que l'objet est sur le Board. Les confondre enverrait attendre un tour qui ne
changera rien — la distinction que `CostNotRepresentable` a été créée pour tenir.

### ⚠️ LE CODE DU REFUS N'EST PAS SUR L'ENUM, et c'est une contrainte de RECENSEMENT

`ActivationRestriction::rule()` existe et `refusalCode()` **n'existe pas**, ce qui se lit comme une
asymétrie. C'en est une, et elle est imposée par `RefusalCodeTest` : il lit les `throw` du dépôt et
n'y reconnaît un code que s'il y figure **littéralement**. Un site qui l'obtiendrait d'un appel se
recenserait `ANONYMOUS`, c'est-à-dire **hors** du vocabulaire fermé que ce test existe pour tenir.

Le `match` vit donc au seul endroit qui lève, et il est **exhaustif** : une seconde restriction ne
compilera pas tant qu'elle n'aura pas son code. C'est la garantie qu'une méthode sur l'enum aurait
donnée, obtenue sans échapper au recensement — trouvé en écrivant, pas en lisant.

### Mesuré

- `riftbound:effects:coverage` : **19 / 103 / 1 058**, déclencheurs neutralisés **6**, listes de
  corpus **54 / 61** — identiques. Le `--format=json` diffère sur les onze lignes ci-dessus et sur
  rien d'autre ;
- `make test` **2 091 → 2 110** (39 540 assertions), `test-suites-check` 2 110 = 1293+217+499+101 ;
- `make stan` [OK] No errors, baseline inchangée ; `make cs` 1 fichier réécrit puis **0 sur 744** ;
- `js-check` OK, `js-test` **225 verts** (inchangé — la table `REFUSALS` gagne une phrase, pas un
  test) ;
- `make db-e2e` : les **HUIT** plateaux remontent aux mêmes comptes (462 / 20 / 123 / 15 / 118 / 17 /
  46 / 117), aucun checkpoint n'a rougi ;
- `riftbound:game:measure` Lux/Garen : **17 / 50 / 31,4 / σ8,7, 18-12, 464 cartes, 2 165 taps,
  27 cibles, 289 résolutions, 13 856 pas**, suite identique graine par graine à la tranche 1 ;
- seconde paire **`Ambessa Fox And Wolf` / `Garen Proving Grounds`** — la liste du corpus qui porte
  le plus de `[Empower]` distincts (**sept**) : **identique au chiffre près** avant et après
  (18,8 / σ2,4, 0-30, 121 cartes, 6 318 pas, 12 `modifier`). Le « avant » est pris sur le même
  commit, `src/` et `public/` remisés ;
- base de mesure supprimée.

### ⚠️ ET AUCUN PLATEAU PRÉ-MONTÉ `empower-offert`, mesuré avant d'écrire une ligne

Le point 7 du cadrage le conditionnait à « *SI un deck du corpus porte une `[Empower]` exécutable
atteignable par des gestes réels* ». **Aucun ne le fait**, et il y a **trois** raisons dont chacune
suffirait :

1. **aucune carte `[Empower]` n'est exécutable** — les 50 sont refusées, la plupart par leur
   `[Empowered]` (828.1.b.1), donc `RiftboundPlayableCards` ne les offre jamais depuis une main ;
2. **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), et
   `app:e2e:stage` déroule par le vrai moteur — même posée, la capacité ne serait pas prise ;
3. **`app:e2e:stage` ne FABRIQUE aucun état** (`StagedScenario` `#rien-nest-fabrique`) : un plateau
   ne naît que d'une suite de gestes qu'une partie réelle produit.

C'est le mur de `marchand-bouge` (task-39), d'`equipement-offert` (task-32) et de `defausse-attendue`
(7b), pour la quatrième fois — et il se raconte de la même façon : le geste est écrit, éprouvé au
moteur, et son cycle entier l'est **sur le chemin HTTP** depuis un plateau monté à la main
(`GameSessionEmpowerTest`, six tests). **Personne ne l'a vu dans un navigateur.** Ce qui le
débloquerait est la **tranche 3**, pas une ligne de code de celle-ci.

**Aucune ligne de JS n'a été écrite pour autant**, et c'est ce que le menu de la task-32 achète : il
lit `gestures`, `gestures` porte l'entrée grisée, donc `context-menu.js` l'affiche tel quel. La
seule ligne de `public/js/` qui bouge est une **phrase** dans la table `REFUSALS` d'`api.js`.

### Écarté nommément

- **l'Empowered Ability** (828) — tranche 3, ⚖️ n°2, et c'est elle qui retient les 50 ;
- **les quatre autres formes de `useRestriction`**, chacune sous son nom : `purposes` demande la
  429.2 généralisée, `once_per_turn` une mémoire de tour, `event_occurred` un journal de tour, et
  la cinquième forme n'existe pas au corpus (elle est écrite d'avance pour ne pas se lire `null`) ;
- **les coûts que la 827.1.c.2 autorise et que la task-29 ne sert pas** — les cinq familles
  ci-dessus, refusées par leur nom depuis la task-29 et **inchangées** ici : cette tranche n'a pas
  écrit une ligne de coût ;
- **une seconde restriction écrite d'avance** : `ActivationRestriction` n'a qu'une case, et le
  `match` de `PlayCard` refusera de compiler le jour où il en faudra une seconde — une case sans
  producteur serait la promesse vide que `RefusalCode` `#codes` interdit ;
- **la 442 (Disempower)** : toujours aucun handler, donc `restricted` ne s'ouvre jamais d'elle-même
  et la couche le dit ;
- **`pendingOn()` ne revérifie PAS la restriction**, comme il ne revérifie pas les coûts non
  standard : entre la déclaration et le paiement rien ne peut l'invalider, et la revérifier ferait
  disparaître un item Pending d'un joueur qui a encore le droit d'y renoncer (444.2.a).

### À vérifier au merge

`make js-e2e` et `make js-e2e-full` n'ont **pas** été rejoués — aucune ligne de logique de JS ne
bouge (une phrase dans une table de traduction), `js-check` et `js-test` sont verts, et `make db-e2e`
remonte les huit plateaux aux mêmes comptes. C'est une prédiction, pas une mesure.

---

## Tranche 3 — LIVRÉE (2026-08-27)

### Le résultat, en une phrase

**SEPT cartes entrent — 19 / 103 / 1 058 → 19 / 110 / 1 051 —, et c'est la première tranche de
cette task à déplacer une colonne.** L'Empowered Ability (828) est la première capacité
**continue** que ce moteur applique : `unsupported_ability: static` descend de **170 à 151**, et
les dix-neuf déplacées se répartissent en sept entrantes, six refus **nommés** et six refus **plus
profonds**. L'arithmétique se referme au chiffre près.

### Ce qui a été écrit

| Pièce | Règle | Ce qu'elle fait |
|---|---|---|
| `ContinuousGrant` | 363, 477 | ce qu'une passive accorde à sa source — **dérivé**, jamais stocké |
| `EmpoweredAbility` | 828.1.b.1 | la LECTURE, **une** fonction pour trois consommateurs |
| `RiftboundEffectCompiler::assertDependentAbility()` | 828 | accepte, ou refuse **par le nom** du `[Text]` |
| `TriggerListener::underEmpoweredStatus()` | 828.1.c | l'oreille CONDITIONNELLE |
| `RiftboundTriggerDetector::matches()` | 828.1.c, 383.2.c.1 | la garde, lue sur `selfInstanceId` |
| `PrintedCharacteristics::empoweredGrants()` | 828.1.b.1 | la cinquième question de la couche 0 |
| `LayersResolver::continuousGrants()` | 363, 441.1.a | la **cinquième source**, et la première à traverser les deux couches |
| `KeywordsResolver::grantedByAContinuousAbility()` | 810.3, 822.4 | la troisième origine d'une permission |

**ZÉRO SCHÉMA NE MONTE**, et c'est mesuré plutôt que décidé : un accord continu se **relit** à
chaque calcul, donc rien n'entre dans le snapshot. C'est ce que la task-43 annonce pour toutes les
passives (« *une capacité continue se dérive, elle ne se stocke pas* »), vérifié une première fois.

### La FORME de la Dependent Ability, mesurée

Le cadrage demandait de mesurer « *comment l'artefact écrit `[Empowered] > [Text]`* ». Réponse :
un nœud `static` dont la `condition` est un `named: is_empowered` de sujet `self`, et dont le
`modifier` porte le `[Text]`. **44 Dependent Abilities sur 40 cartes**, toutes au **Rules Text**,
toutes de sujet `self`, toutes de durée `permanent`.

| Enveloppe du `[Text]` | Capacités | Servie ? |
|---|---|---|
| `modifier` seul | **18** | selon la couche |
| `sequence` de `modifier` | **12** | selon la couche |
| `triggered` (828.1.d) | **9** | oui — un écouteur conditionnel |
| `replacement` (158) | 2 | non — `static:empowered:replacement` |
| `activated` (377) | 2 | non — `static:empowered:activated` |
| `cost_modifier` (356.4) | 1 | non — `static:empowered:cost_modifier` |

Et les **40 pas** de `modifier`, aplatis :

| Forme du pas | Nœuds | Servie ? |
|---|---|---|
| `arithmetic:increase:might:self:permanent:constant` | **15** | oui (477.3) |
| `ability:grant_keyword:ganking:self` | **7** | oui (810, `MoveKeyword`) |
| `ability:grant_keyword:assault:self` | **5** | oui (807, `MightKeyword`) |
| `ability:grant_keyword:shield:self` | **2** | oui (814) |
| `ability:grant_keyword:deflect:self` | **8** | non — `unsupported_keyword: grant_keyword:deflect` |
| `ability:restrict_permission:each` | 2 | non — `static:empowered:target:each` |
| `arithmetic:increase:might:each:filtre` | 1 | non — idem |

**`[Deflect]` est refusé par sa FAMILLE et non par une liste tenue ici** : `GrantableKeywords` ne le
connaît pas, donc le motif est celui de partout ailleurs et il tombera avec le lecteur du surcoût de
la 356.2.a.2 (task-42), pas avec une seconde énumération.

<a id="la-828-1-d-na-aucun-producteur"></a>
### ⚠️ LA 828.1.d EST ÉCRITE AU RÈGLEMENT ET LE CORPUS N'EN PORTE AUCUNE

Le cadrage demandait « *un déclenchement (828.1.d — accepté : le listener n'est actif que si
`$empowered`)* », et le brief de la tranche ajoutait « *« When I become Empowered » part une fois,
sur le cri `became_empowered` de la tranche 1* ». **Ce cas n'existe pas.**

Mesuré sur les 1 180 artefacts : les **dix** écoutantes de `became_empowered` que la tranche 1 avait
comptées portent toutes leur déclenchement **à la racine** de `abilities[]`, jamais sous un
`[Empowered] >`. Les cartes l'écrivent ainsi — `Tail-Cloaked Matriarch` (ven-104-166) imprime
« *When I become [Empowered], …* » sur **sa propre ligne**, pas après le chevron — donc leur
capacité est active en permanence et la 828.1.d n'a **rien à excepter**.

Ce que la règle prévoyait est réel et ne se produit pas ici : elle existe parce qu'une Dependent
Ability n'est active *que* pendant l'Empowered, donc un déclenchement sur « *je le deviens* »
arriverait trop tard. **L'écrire d'avance aurait été une branche que rien n'atteint**, ce que la
task-04 a payé une fois.

**Les NEUF déclenchements nichés que le corpus porte écoutent tous autre chose** — `conquered` ×2,
`move_completed` ×1, `permanent_killed` ×2, `gains_attacker_designation` ×3, `attacker|defender` ×1
— et pour eux la condition de la 828.1.c s'applique **sans exception** : c'est
`TriggerListener::$requiresEmpowered` qui la porte, et le contrôle vit dans le détecteur.

<a id="trois-artefacts-incomplets"></a>
### ⚠️ TROIS des SEPT entrantes ont un artefact INCOMPLET, et c'est nommé

`ven-084-166` / `ven-084a-166` (`Ambessa, The Wolf`) impriment « *I have +3 [M] **and can't be
dealt damage unless I'm in combat*** » et `ven-122-166` (`Solari Sunhawk`) « *I have +1 [M] **and
[Deflect 2]*** ». Leurs artefacts ne portent **que la moitié Might**, avec zéro diagnostic et un
`_unparsedContext` vide — le piège que `docs/CARDAST.md` décrit en toutes lettres.

C'est `#en-garde-incomplet` (task-23, tranche 2) pour la seconde fois, et les trois puces de cette
entrée valent mot pour mot :

- **c'est un trou de GRAMMAIRE et non de moteur** — le compilateur lit l'artefact, pas le texte, et
  l'exclure par son nom serait ce que ce dépôt refuse partout ;
- **le moteur applique MOINS que la carte, jamais plus** : les deux clauses perdues sont des
  **protections** (une immunité aux dégâts hors Combat, un surcoût pour être choisie), donc les
  trois unités sont plus faciles à toucher que la carte ne le dit — le côté sûr ;
- **elles sont TROIS et le compte est mesuré** : les 41 autres Dependent Abilities du corpus
  portent exactement autant de pas que leur ligne annonce.

Rien n'est réparé ici, et c'est délibéré : le corriger est un travail de **pipeline** — un site de
`report-gaps`, puis une régénération —, et la tranche 1 de la task-43 est déjà cadrée pour ce genre
de perte (`ModifierGrantParser::trailingClause`).

### Ce qui bouge dans le rapport — DIX-NEUF déplacées, et la somme se referme

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 103 | **110** |
| refusées | 1 058 | **1 051** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_ability: static` | 170 | **151** |
| `static:empowered:target:each` | — | **3** |
| `static:empowered:replacement` | — | **2** |
| `static:empowered:cost_modifier` | — | **1** |
| `unsupported_keyword: grant_keyword:deflect` | 0 | **1** |
| `targeting_effect: kill:filter:statComparisons` | 3 | **6** |
| `unsupported_node: choose` | 42 | **43** |
| `unsupported_node: repeat` | 9 | **10** |
| listes de corpus | 54 / 61 | **60 / 67** |

**19 = 7 entrantes + 6 refus `static:empowered:*` + 6 refus plus profonds.** Aucune carte ne sort.

### Les SEPT entrantes, nommées

| Carte | Ce que son `[Empowered] >` accorde | Couche |
|---|---|---|
| `Shadow Fiend` (ven-014-166) | « *I have [Assault 3]* » | 477.2 |
| `Covert Informant` (ven-057-166) | « *When I move, draw 1* » | un ÉCOUTEUR (828.1.d) |
| `Brutal Hunter` (ven-070-166) | « *I have +2 [M] and [Ganking]* » | les DEUX |
| `Ambessa, The Wolf` (ven-084-166, ven-084a-166) | « *I have +3 [M]* » ⚠️ artefact incomplet | 477.3 |
| `Kinkou Lifeblade` (ven-093-166) | « *I have +1 [M] and [Ganking]* » | les DEUX |
| `Solari Sunhawk` (ven-122-166) | « *I have +1 [M]* » ⚠️ artefact incomplet | 477.3 |

**SIX des sept entrent dans les deux listes de corpus** (54/61 → 60/67, l'ÉCART reste **7**) :
`Brutal Hunter` coûte **3 Energy + 1 Power Body** à la pose, et les runes **Mind** du balayage ne
produisent pas ce domaine (164.2.b) — le motif du **paiement** pour la dixième fois. Et l'écart
survit une sixième fois : ni un `[Empower]` (827, une capacité **activée**) ni une passive (363) ne
cible à la pose.

### Les VINGT-HUIT qui restent, chacune sous son nom

Les 28 autres `[Empower]` du corpus ne sont pas entrées, et le motif est mesuré carte par carte :
**19** butent sur leur **coût** avant d'atteindre leur `[Empowered]` (les quinze familles de la
tranche 2), **6** sur leur `[Text]` sous une ligne `static:empowered:*` nommée, **1** sur
`grant_keyword:deflect`, et **2** sur un nœud de leur seconde phrase (`choose`, `repeat`).

### Mesuré

- `riftbound:effects:coverage` : **19 / 110 / 1 051**, déclencheurs neutralisés **6**, listes de
  corpus **60 / 67** ;
- `make test` **2 110 → 2 149** (39 618 assertions), `test-suites-check` 2 149 = 1332+217+499+101 ;
- `make stan` [OK] No errors, baseline inchangée ; `make cs` **0 fichier sur 748** ;
- `make rules-check` vert aux QUATRE gardes, `docs/rules-citations.md` régénéré ;
- `make db-e2e` : les **HUIT** plateaux remontent aux mêmes comptes (462 / 20 / 123 / 15 / 118 /
  17 / 46 / 117), aucun checkpoint n'a rougi ;
- `riftbound:game:measure` Lux/Garen : **17 / 50 / 31,4 / σ8,7, 18-12, 464 cartes, 2 165 taps,
  27 cibles, 289 résolutions, 13 856 pas**, suite identique graine par graine à la tranche 2 ;
- seconde paire **`Zed Champion Deck` / `Garen Proving Grounds`** — celle de la tranche 1, reprise
  parce qu'elle porte **deux** des sept entrantes au MainDeck : **0-30 → 4-26**, 134 → **201**
  cartes, 6 846 → **7 772** pas, neuf graines sur trente qui changent de longueur. Le « avant » est
  pris sur le même commit, `src/` remisé. Détail : `.agent/mesures.md#duree-cpu-41-3` ;
- base de mesure supprimée.

**⚠️ `make test` rend « OK, but there were issues! » — 3 notices PHPUnit**, toutes **antérieures**
à cette tranche et déjà nommées par les tranches 1 et 2.

### Écarté nommément

- **la 828.1.d**, faute de producteur au corpus (`#la-828-1-d-na-aucun-producteur`) — l'oreille
  conditionnelle sert les neuf **autres** déclenchements, ce qui est le cas réel ;
- **un `[Text]` sur `each`** (3 nœuds) : « *Your units that are Empowered have +2 [M]* » demanderait
  de balayer le plateau à chaque lecture de Might, c'est-à-dire la task-43 et non celle-ci ;
- **`replacement` (158), `activated` (377), `cost_modifier` (356.4)** — trois sortes de capacité que
  ce moteur n'applique nulle part, refusées sous leur propre nom ;
- **`[Deflect]`**, par sa famille et non par une liste tenue ici ;
- **une durée sur une passive** : la 363 n'en prévoit pas, donc toute autre que `permanent` est
  refusée d'avance — aucune du corpus n'en porte, et le refus garde la règle ;
- **la 442 (Disempower)** : toujours aucun handler, donc un accord continu ne s'éteint que par la
  124.1 (un changement de zone) ;
- **la réparation des trois artefacts incomplets**, qui est un travail de pipeline
  (`#trois-artefacts-incomplets`).

### ⚠️ ET AUCUN PLATEAU PRÉ-MONTÉ `empower-offert`, pour la CINQUIÈME fois

Le point 6 du brief le conditionnait à « *une carte qui entre ET un deck du corpus qui la porte
atteignable par des gestes réels* ». La première moitié est enfin remplie — sept cartes entrent —
et la seconde ne l'est **toujours pas**, pour **deux** raisons dont chacune suffirait :

1. **un siège CPU n'active JAMAIS** (`FirstPlayThenFirstMovePolicy` `#never-activates`), et
   `app:e2e:stage` déroule par le vrai moteur. Le `[Empower]` d'une carte posée ne serait donc
   jamais activé, donc le statut jamais posé, donc l'Empowered Ability jamais active ;
2. **`app:e2e:stage` ne FABRIQUE aucun état** (`StagedScenario` `#rien-nest-fabrique`) : un plateau
   ne naît que d'une suite de gestes qu'une partie réelle produit.

**`Ambessa Fox And Wolf` porte bien les cartes** — mesuré, dont `Ambessa, The Wolf` (ven-084-166),
l'une des sept entrantes —, donc ce n'est plus le corpus qui borne : c'est la **politique**. C'est
exactement ce que la tranche 2 avait écrit (« *ce que cette tranche ouvre se compte en clics
humains, pas en graines* »), et ce qui le débloquera est la **task-44**, pas une ligne de code de
celle-ci.

Le geste est écrit, éprouvé au moteur (`RiftboundEmpoweredAbilityTest`, `LayersResolverTest`,
`KeywordsResolverTest`, `RiftboundTriggerDetectorTest`, `BecameMightyTest`) et son cycle entier
l'est sur le chemin HTTP depuis un plateau monté à la main (`GameSessionEmpowerTest`) — et
**personne ne l'a vu dans un navigateur**.

### À vérifier au merge

`make js-e2e` et `make js-e2e-full` n'ont **pas** été rejoués — **aucune ligne de JS ni de CSS ne
bouge** (la tranche n'ajoute ni geste, ni champ de projection, ni motif de refus servi), et
`make db-e2e` remonte les huit plateaux aux mêmes comptes. C'est une prédiction, pas une mesure.

---

## Bilan de la task-41 — ce qu'elle laisse

### Les trois tranches, en un tableau

| | Ce qu'elle écrit | Ce que la couverture fait |
|---|---|---|
| **1** — le statut et le geste (441) | `CardInstance::$empowered` (schéma 1.26), `Game/Action/Empower`, `GameEvent::BecameEmpowered`, le handler | **rien** — 19 / 103 / 1 058, et le motif visé valait déjà zéro |
| **2** — `[Empower]` activé (827) | `ActivationRestriction`, l'offre, le verdict grisé, la sixième couche | **rien** — mais 56 refus opaques deviennent trois lignes nommées et 46 refus plus profonds |
| **3** — l'Empowered Ability (828) | `ContinuousGrant`, `EmpoweredAbility`, la cinquième source, l'oreille conditionnelle | **SEPT cartes entrent** — 19 / 110 / 1 051 |

**Deux tranches sur trois n'ont déplacé aucune colonne, et chacune pour une raison différente** —
c'est ce que ce dossier apprend de mieux : un refus se pose sur la **première** chose qui bloque,
donc lever un motif ne fait entrer une carte que s'il était le seul.

### Ce qu'elle laisse à la TASK-43 (les capacités `static`)

- **`ContinuousGrant` est nommée pour elle** : la classe décrit la forme d'une passive (363) et non
  la condition qui l'active, donc les 38 « *I have +X [M]* » et les 28 « *I have [Assault]* » sans
  chevron s'y rangent tels quels. Ce qui changera est la **condition** que le résolveur lit, jamais
  cette classe ;
- **la cinquième source du `LayersResolver` est écrite et bornée à `self`** : ce que la 43 ajoutera
  est le balayage de plateau qu'un `each` demande (« *Other friendly units have +1 [M] here* »),
  c'est-à-dire la **seconde** source qui ait besoin du plateau après le Might Bonus ;
- **`unsupported_ability: static` vaut 151** et non 146 : le compte du cadrage de la 43 est daté
  d'avant la tranche 2 de cette task, qui y a fait tomber 23 cartes, et d'avant celle-ci, qui en a
  retiré 19. Son tableau de formes est donc à **re-mesurer** avant sa tranche 2 ;
- **trois artefacts incomplets sont nommés et non réparés**, et ils appartiennent à sa tranche 1 :
  `ven-084-166`, `ven-084a-166`, `ven-122-166` — la même famille de perte que le « *here* » des
  cinq cartes qu'elle a déjà cadrées.

### Ce qu'elle laisse à la TASK-44 (activer dans le score)

- **le premier chiffre que ce statut déplacera lui appartient** : les trois remesures CPU vs CPU de
  cette task rendent zéro, et la cause finale est toujours la même — `#never-activates`. Un
  `[Empower]` est une capacité **activée**, donc rien de ce que les trois tranches écrivent n'est
  atteignable par une politique d'aveu ;
- **le plateau pré-monté `empower-offert` et son parcours** en dépendent de la même façon : le mur
  n'est plus le corpus (sept cartes entrent, dix decks en portent) mais la politique ;
- **et la mesure sera lisible**, ce qui n'était pas acquis : un `[Empower]` coûte des ressources et
  rend une unité durablement plus grosse, donc c'est exactement le genre de coup qu'un vecteur de
  poids peut apprendre à préférer — ou pas, et le chiffre le dira.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="empower-remesure"></a>
**ET RIEN NE BOUGE LE 2026-08-27 — task-41, tranche 1, le statut EMPOWERED (441).**
19 / 103 / 1 058 au chiffre près, déclencheurs neutralisés **6**, les deux listes de corpus à
54 et 61. C'est le second émetteur du dossier à ne déplacer aucune colonne après `buff_spent`
(`#spend-buff-remesure`), et son motif n'est celui d'aucun des précédents.

**⚠️ LE CADRAGE ANNONÇAIT « `unsupported_effect: empower` 68 → 0 » ET CE MOTIF VALAIT DÉJÀ
ZÉRO.** Mesuré avant d'écrire une ligne : **67 cartes** portent un nœud `empower` (68 nœuds,
l'une en portant deux) et **aucune** n'est refusée sous ce nom — elles butent **plus tôt** :

| Ce qui les refuse AVANT | cartes |
|---|---|
| `activated:use_restriction` (377.2.b — ce que la tranche 2 lira) | **54** |
| `unsupported_keyword` | 3 |
| `targeting_effect` | 3 |
| `trigger_subject_unknown` | 3 |
| `unsupported_node` | 2 |
| `unemitted_event` | 1 |
| `unsupported_effect` (un **autre** effet) | 1 |

Un refus se pose sur la **première** chose qui bloque, et pour ces 67 cartes c'est la
restriction d'usage de leur capacité activée — jamais leur effet. C'est le quatrième « écrit
et inatteignable » du dossier après `discard`, `buff` et `spend_buff`, et le premier dont le
motif soit « refusé plus tôt » plutôt que « refusé plus profond ».

**CE QUI BOUGE DANS LE RAPPORT tient en deux lignes**, et le `--format=json` ne diffère nulle
part ailleurs :

| | avant | après |
|---|---|---|
| vocabulaire : `empower` | `sans handler` | **`écrit, inatteignable (355.8)`, règle 441** |
| `unsupported_ability: activated_cost:disempower` | 6 | **2** |
| `unsupported_trigger: filter.excludes` | 2 | **6** |

<a id="quatre-changent-de-parole"></a>
**QUATRE CARTES CHANGENT DE MOTIF SANS CHANGER DE CAMP, et le mouvement est neuf** : ce n'est
ni « plus profond » ni « plus juste » — c'est **plus tôt**. `Soul's Reflection` (ven-151-166,
ven-195-166) et `Matriarch of War` (ven-153-166, ven-196-166) écoutent `became_empowered` ;
leur déclencheur était **inerte** (cas 1 de `#grain-action`), donc le compilateur passait
outre et refusait sur la capacité activée suivante. Il ne l'est plus, donc il refuse **sur le
déclenchement**, qu'il rencontre avant.

C'est le cas de `Fae Dragon` (`#fae-dragon-ne-bouge-pas`) répété quatre fois : lever l'inertie
d'une carte qui a **deux** obstacles ne la déplace pas, ça change seulement lequel des deux
parle. Et le compte des déclencheurs neutralisés ne bouge donc pas — ces quatre capacités n'y
figuraient pas, leur carte étant refusée de toute façon.

<a id="dix-oreilles-sans-carte"></a>
**⚠️ ET C'EST LE PREMIER ÉMETTEUR SANS AUDITEUR QUI A DES OREILLES.** `became_mighty`
(task-25), `buff_spent` (task-26) et les deux désignations (task-40, tranche 1) sont entrés
dans `GameEvent` sans qu'une seule capacité du corpus ne les écoute. Celui-ci en a **dix**
(828.1.d) — `Apprentice Mage`, `Tail-Cloaked Matriarch`, `Mel, Defiant Soul` ×3, `Kharox`,
`Soul's Reflection` ×2, `Matriarch of War` ×2 — et **aucune n'entre**, parce qu'aucune n'a le
déclenchement pour seul obstacle. Le cri existe, il est entendu par personne, et ce n'est pas
faute d'auditeurs : c'est faute de cartes qui compilent.

<a id="use-restriction-remesure"></a>
**ET RIEN NE BOUGE NON PLUS À LA TRANCHE 2 — task-41, `[Empower]` la capacité ACTIVÉE (827)
et la condition d'USAGE (377.2.b).** 19 / 103 / 1 058 au chiffre près, déclencheurs
neutralisés **6**, listes de corpus **54 / 61**. C'est la seconde tranche d'affilée de cette
task à ne déplacer aucune colonne, et **par une raison différente** de la première : là, le
motif visé valait déjà zéro ; ici il en valait 56 et il tombe à zéro **sans qu'une carte
n'entre**.

**CE QUI BOUGE EST LA LISIBILITÉ, pour la quatrième fois de ce dossier** — après
`unsupported_ability: activated` (task-29, dix familles), `conditional` (task-35, huit lignes)
et son `existence` (tranche 2, quatre de plus). `activated:use_restriction` comptait **56
cartes** sous un seul mot et en compte **ZÉRO** :

| | avant | après |
|---|---|---|
| `activated:use_restriction` | **56** | **0** |
| `activated:use_restriction:purposes` | — | **6** |
| `activated:use_restriction:once_per_turn` | — | **2** |
| `activated:use_restriction:event_occurred` | — | **2** |
| `unsupported_ability: static` | 147 | **170** |
| `activated_cost:power_without_domain` | 3 | **9** |
| `activated_cost:discard` | 2 | **6** |
| `activated:cost_modifier` | 4 | **7** |
| `unsupported_node: optional` | 27 | **30** |
| `activated_cost:disempower` | 2 | **4** |
| `unsupported_node: choose` | 41 | **42** |
| `unsupported_node: conditional:replaces_previous` | 6 | **7** |
| `unsupported_effect: predict` | 10 | **11** |
| `activated_cost:kill:not_self` | 2 | **3** |
| `activated_cost:cost_choice` | — | **1** |

Les onze lignes de refus PLUS PROFOND somment exactement **46** — les 56 d'avant moins les 10
qui restent sous un motif de restriction nommé. Les quatre `[Empower]` manquantes sur les 50
étaient déjà refusées **avant** leur restriction, par un mot-clef ou un déclencheur.

<a id="la-dependent-ability-retient-tout"></a>
**⚠️ ET LE CADRAGE DISAIT « LA PLUPART » LÀ OÙ LA MESURE DIT « TOUT ».** Il annonçait que « *la
Dependent Ability (828, tranche 3) retient la plupart* » des `[Empower]` : elle en retient
**vingt-trois** (`static` +23), et les vingt-trois autres tombent sur leur **coût** (827.1.c.2)
ou sur un nœud de leur second texte. Aucune carte n'entre, donc, et ce n'est pas un échec —
c'est ce que « refuser sur la première chose qui bloque » produit quand on lève un refus qui
n'était pas le seul.

**35 des 50 capacités sont OFFRABLES**, ce qui est le vrai résultat de la tranche : leur coût
compile (32 en ressources, 3 en `exhaust:self`), donc un plateau qui les porte les offre. Les
quinze autres sont refusées **chacune par son nom** — 6 `power_without_domain` (163.2.b), 4
`discard`, 3 `cost_modifier` (403.2), 1 `kill:not_self`, 1 `cost_choice` —, donc la tranche ne
cache aucun refus derrière la restriction qu'elle vient d'ouvrir.

<a id="la-forme-decide-pas-le-mot-clef"></a>
**⚠️ ET CE QUI IDENTIFIE LA RESTRICTION EST SA FORME, JAMAIS `fromKeywordId`.** Le cadrage
hésitait entre les deux ; la mesure tranche — ce champ n'est posé que sur les **40 `[Equip]`**
du corpus et **jamais** sur un `[Empower]`. `KeywordAbilityResolver::buildEmpower()` déplie la
827.1.c.1 en un `logical: not` sur un `named: is_empowered` dont le sujet est `self`, et c'est
cette forme que le compilateur lit.

C'est plus sûr qu'un nom de mot-clef, et c'est `#equip-zero-ligne` une seconde fois : une carte
qui écrirait « *Use only if not Empowered* » en toutes lettres serait lue pareil. **Le SUJET
est vérifié avec la négation** (827.1.b.1) — l'accepter sans lui ferait honorer « *si CETTE
AUTRE unité n'est pas Empowered* » comme une condition sur soi, et un test confronte les deux
bouts sur le corpus entier.

**Le verdict GRISÉ est le premier de ce dossier qui ne parle pas d'une carte de main** : une
activation dont la restriction est le **seul** obstacle est servie dans `gestures` avec son
motif (`already_empowered`) sous une **sixième** couche, `restricted`. Elle n'est pas `not_now`
parce que la réponse ne change **pas** au pas suivant — la 442 (Disempower) n'a aucun handler,
donc un `[Empower]` activé le reste tant que l'objet est sur le Board. Détail et borne :
`.agent/routing.md`, et `docs/tasks/task-41-empower.md` « Tranche 2 ».

<a id="la-forme-du-nud-empower"></a>
**LA FORME DU NŒUD EST MESURÉE, et une seule domine** : **64 des 68** nœuds écrivent
`target: {determiner: self}` avec un filtre vide — la forme que la 827.1.c.1 décrit (« *[Cost]:
Empower **this*** ») et que la 827.1.b.1 déclare **ne pas être une cible**. Le pas compilé
porte donc `onSource` et **aucune** `requirement` (`EffectStep` `#la-quatrieme`), quatrième
façon de désigner l'objet sur lequel une instruction agit.

Les quatre autres nœuds disent `determiner: a` avec un filtre, et **ils ne sont refusés par
aucune garde écrite pour eux** : la 441.1 empowere « *one or more Game Objects* », donc ils
retombent sur `requirement()` comme n'importe quel ciblage — deux passent la forme, deux sont
refusés par leur nom (`excludes`, `namedConditions`). C'est un **écart au hors-périmètre**,
assumé : écrire un refus les visant aurait demandé du code que la règle contredit.

<a id="empowered-ability-remesure"></a>
**ET 19 ET 110 DEPUIS LE 2026-08-27 — task-41, tranche 3, l'EMPOWERED ABILITY (828).** C'est
la première tranche de cette task à déplacer une colonne, et la **sixième** façon de bouger
ces chiffres après l'émetteur, l'applicateur, l'artefact réparé, la classification et le
prédicat de plateau : une capacité **CONTINUE**.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 103 | **110** |
| refusées | 1 058 | **1 051** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_ability: static` | 170 | **151** |
| `static:empowered:target:each` | — | **3** |
| `static:empowered:replacement` | — | **2** |
| `static:empowered:cost_modifier` | — | **1** |
| `unsupported_keyword: grant_keyword:deflect` | 0 | **1** |
| `targeting_effect: kill:filter:statComparisons` | 3 | **6** |
| `unsupported_node: choose` | 42 | **43** |
| `unsupported_node: repeat` | 9 | **10** |
| liste jouable, plateau vide | 54 | **60** |
| liste jouable, une unité au Battlefield | 61 | **67** |

**DIX-NEUF cartes quittent `static`, et la somme se referme au chiffre près** : **7** entrent,
**6** tombent sous une ligne `static:empowered:*` **nommée**, **6** sur un motif plus profond.
Aucune ne sort.

| Ce qui entre | Ce que son `[Empowered] >` accorde | Couche |
|---|---|---|
| `Shadow Fiend` (ven-014-166) | « *I have [Assault 3]* » | 477.2 |
| `Covert Informant` (ven-057-166) | « *When I move, draw 1* » | un ÉCOUTEUR (828.1.d) |
| `Brutal Hunter` (ven-070-166) | « *I have +2 [M] and [Ganking]* » | les DEUX |
| `Ambessa, The Wolf` (ven-084-166, ven-084a-166) | « *I have +3 [M]* » | 477.3 |
| `Kinkou Lifeblade` (ven-093-166) | « *I have +1 [M] and [Ganking]* » | les DEUX |
| `Solari Sunhawk` (ven-122-166) | « *I have +1 [M]* » | 477.3 |

**SIX des sept entrent dans les deux listes de corpus** (54/61 → **60/67**) : `Brutal Hunter`
coûte 3 Energy + 1 Power **Body** à la pose, que les runes **Mind** du balayage ne produisent
pas (164.2.b) — le motif du paiement pour la dixième fois. **L'ÉCART reste 7** : ni un
`[Empower]` (827, une capacité **activée**) ni une passive (363) ne cible à la pose, donc les
six entrent des deux côtés — la septième fois de suite qu'il survit à un mouvement.

<a id="la-cinquieme-source"></a>
**LA CINQUIÈME SOURCE DU RÉSOLVEUR, et la première à traverser les DEUX couches.** Les quatre
précédentes n'en touchaient qu'une chacune ; un même `[Empowered] >` peut accorder « *+1 [M]*
» (477.3) **et** « *[Ganking]* » (477.2), et c'est le **type** qui les sépare — un
`MoveKeyword` ne peut pas entrer dans une somme de Might, ce que le ⚖️ n°1 de la task-28
achète depuis (`GrantableKeyword` `#pas-de-predicat`).

**Le régime est celui du Might Bonus** (⚖️ n°1 de la task-30) : une source **relue** à chaque
calcul, jamais un `ActiveEffect` posé — donc **ZÉRO SCHÉMA NE MONTE**, ce qui est la première
vérification de ce que la task-43 annonce pour toutes les passives. Le motif est un cran plus
fort ici que là-bas : `ActiveEffect` `#pas-d-attribut` écrit qu'une **condition** « *se
réévalue, donc elle demande que quelque chose la relise à chaque lecture* », et c'est
exactement ce que le statut fait — il tombe au changement de zone (441.2, 124.1) sans qu'aucun
chemin n'ait à retirer quoi que ce soit.

**Elle ne relance PAS le point fixe de la 476**, et un test le mesure par l'espion plutôt que
par la valeur : un accord continu ne dépend d'aucune valeur calculée — sa condition est un
booléen de l'objet (441.1.a), pas une Might.

<a id="duree-cpu-41-1"></a>
#### Ce que le statut Empowered y a changé — remesuré le 2026-08-27 (task-41, tranche 1)

**RIEN, sur les DEUX paires**, et le second zéro est celui qui coûte le plus cher à obtenir.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-40 tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| task-41 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out. Aucun des deux decks ne porte de carte à `empower` — preuve de non-régression.

**LA SECONDE PAIRE EST CHOISIE POUR DEUX RAISONS À LA FOIS**, ce qui n'était pas arrivé :
`Zed Champion Deck` porte **quatre** cartes à effet `empower` (`Kinkou Lifeblade`,
`Mel, Defiant Soul`, `Punching Poro`, `Shadow Fiend`) **et** une écoutante de `became_empowered`
(`Mel, Defiant Soul`). Elle exerce donc les deux moitiés de la tranche sur la même liste.
L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris sur le même commit, `src/` et
`public/` remisés.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | choix 422.1.a |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,2** / σ2,7 | 0 / 30 | 134 | 478 | 6 846 | 45 |
| après | 17 / 30 / **19,2** / σ2,7 | 0 / 30 | 134 | 478 | 6 846 | 45 |

**Identique au chiffre près**, suite comprise. Et ce zéro-là se lit précisément, parce que la liste
porte réellement les deux moitiés :

- **les quatre cartes à `empower` ne sont pas offertes** — elles sont refusées avant leur effet
  (`#empower-remesure`), donc elles ne pouvaient rien déplacer ;
- **`Mel, Defiant Soul` écoute pour de bon**, et son cri a désormais un émetteur — mais sa carte
  reste refusée, donc l'écoute ne s'installe jamais.

**Ce que ça dit, et c'est la dix-septième fois que ce dossier l'écrit** : une mesure CPU vs CPU est
d'abord une mesure de ce que le corpus laisse jouer. Ici elle vaut comme **preuve de
non-régression** — une Game Action, un handler et un émetteur de plus n'ont bougé aucune partie — et
elle ne pourra rien dire de plus tant que la tranche 2 n'aura pas ouvert `use_restriction`.

**Et même alors, un siège CPU n'activera pas** (`FirstPlayThenFirstMovePolicy`
`#never-activates`) : le premier chiffre que ce statut déplacera demandera un `CardScorer`, donc la
task-44. C'est la seconde cause, et elle suffirait à elle seule.

<a id="duree-cpu-41-2"></a>
#### Ce que `[Empower]` la capacité activée y a changé — remesuré le 2026-08-27 (task-41, tranche 2)

**RIEN, sur les DEUX paires**, et le second zéro est le plus surdéterminé de tout ce dossier — trois
causes indépendantes, chacune suffisante.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CHOISIE POUR LA DENSITÉ**, et c'est une première dans ce dossier : les huit
choix précédents nommaient **une** carte, celui-ci nomme une **liste** — `Ambessa Fox And Wolf` est
le deck du corpus qui porte le plus de `[Empower]` **distincts** (sept sur les cinquante ; dix decks
sur 36 en portent au moins une). L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris
sur le même commit, `src/` et `public/` remisés.

| `Ambessa Fox And Wolf` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **18,8** / σ2,4 | 0 / 30 | 121 | 450 | 6 318 | 12 (`modifier` 12) |
| après | 17 / 30 / **18,8** / σ2,4 | 0 / 30 | 121 | 450 | 6 318 | 12 (`modifier` 12) |

Suite identique graine par graine des deux côtés.

**Les trois causes, et chacune suffirait :**

1. **aucune carte `[Empower]` n'entre** (`#use-restriction-remesure`), donc aucune n'est offerte
   depuis une main et aucune n'arrive sur le Board par une suite de gestes ;
2. **un siège CPU n'active JAMAIS** (`FirstPlayThenFirstMovePolicy` `#never-activates`) — même posée
   par un montage, la capacité ne serait pas prise ;
3. **et ce que la tranche RETIRE de l'offre ne concerne aucune décision de ce moteur** : une
   activation restreinte est un geste qu'aucune politique ne prenait.

**Ce que ça vaut est une preuve de non-régression, et rien d'autre** : un vocabulaire de plus, un
refus de plus et une septième clef d'offre n'ont bougé aucune partie. La cause 2 est la même que
celle des tranches 2 et 3 de la task-29 et de toute la task-30 — ce que cette tranche ouvre se
compte en **clics humains**, pas en graines, et le premier chiffre qui bougera demandera un
`CardScorer` (task-44).

<a id="duree-cpu-41-3"></a>
#### Ce que l'Empowered Ability y a changé — remesuré le 2026-08-27 (task-41, tranche 3)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des sept cartes que la tranche
ouvre — mesuré sur les deux listes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranches 1 et 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CELLE DE LA TRANCHE 1, REPRISE POUR LA LIRE À L'ENVERS**, et c'est ce qui
rend l'attribution propre : `Zed Champion Deck` porte **deux** des sept entrantes au **MainDeck**
(`Kinkou Lifeblade` ×3, `Shadow Fiend` ×2), là où les deux autres decks porteurs les ont en
Champion Zone ou en Sideboard. L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris
sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | choix 422.1.a | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,2** / σ2,7 | **0 / 30** | 134 | 478 | 6 846 | 45 | 49 |
| après | 17 / 30 / **19,5** / σ2,5 | **4 / 26** | **201** | **685** | **7 772** | **79** | **89** |

`deal_damage` 4 → **10**, `draw` 45 → **79**.

**UN DECK QUI PERDAIT SES TRENTE PARTIES EN GAGNE QUATRE**, et c'est le troisième plus gros
déplacement d'issue du dossier après Assault/Shield (`#duree-cpu-23`) et Ambush
(`#duree-cpu-28-2b`). La cause se lit dans une colonne : **soixante-sept cartes jouées de plus** —
cinq exemplaires que `Zed Champion Deck` ne pouvait pas poser la veille, à 2 et 3 Energy, donc
posables tôt et souvent. **Neuf graines sur trente** changent de longueur, vingt et une sont
identiques.

**⚠️ ET CE QUE LA MESURE NE MONTRE PAS EST L'ESSENTIEL DE LA TRANCHE.** Les 79 choix de la 422.1.a
et les 79 pioches viennent des **coûts de base** de la task-39, pas de l'Empower : un siège CPU
**n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), donc aucun `[Empower]`
n'est activé, donc **aucun statut n'est posé de toute la mesure** et **aucune Empowered Ability ne
s'applique**. Ce qui bouge est le **nombre de cartes jouables**, et rien d'autre.

C'est la phrase des dix-huit remesures précédentes dans sa forme la plus nette : une mesure CPU vs
CPU est d'abord une mesure de ce que le corpus laisse jouer — et ici elle mesure **l'entrée** de
sept cartes sans pouvoir dire un mot de ce qu'elles font une fois Empowered. **Le premier chiffre
qui dira ça appartient à la task-44.**

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La cinquième source du résolveur est CONDITIONNELLE — déménagé de `.agent/moteur.md`

<a id="la-cinquieme-source-est-conditionnelle"></a>
**⚠️ IL A UNE CINQUIÈME SOURCE DEPUIS LE 2026-08-27, ET C'EST LA PREMIÈRE CAPACITÉ CONTINUE**
(task-41, tranche 3) : l'Empowered Ability de la 828.1.b.1 — « *While I have the Empowered
status, this card gains [Text]* ». Ce que le paragraphe de la 315.2.a.1 nommait depuis la
task-04 (« *un effet **continu** attend une **passive exécutable*** ») a donc un producteur,
**borné à une seule condition** : `is_empowered` sur `self`, c'est-à-dire un booléen de
l'objet (441.1.a) et jamais une lecture du plateau.

Trois choses la distinguent des quatre autres, et chacune décide de ce que la task-43 pourra
réutiliser :

- **elle traverse les DEUX couches à la fois** — un même `[Empowered] >` accorde « *+1 [M]* »
  (477.3) et « *[Ganking]* » (477.2), et c'est le **type** qui les sépare (⚖️ n°1 de la
  task-28) ;
- **elle ne stocke RIEN** : `ContinuousGrant` `#derive-jamais-stocke` applique le régime du
  Might Bonus (⚖️ n°1 de la task-30), donc **zéro schéma ne monte** — la première vérification
  de ce que la task-43 annonce pour toutes les passives ;
- **elle ne relance pas le point fixe de la 476**, parce qu'elle ne dépend d'aucune valeur
  calculée. Un test le mesure par l'espion (`RecordingCharacteristics`) plutôt que par la
  valeur.

**Ce qu'elle laisse à la task-43 est le balayage de plateau** : les trois nœuds du corpus qui
disent `each` (« *Your units that are Empowered have +2 [M]* ») sont refusés sous
`static:empowered:target:each`, et ce serait la **seconde** source à avoir besoin du plateau
après le Might Bonus. Détail : `#empowered-ability-remesure`.

### Une entrée GRISÉE de plus au menu, sans une ligne de JS — déménagé de `.agent/plateau.md`

<a id="un-geste-grise-sans-une-ligne-de-js"></a>
**La task-41 (tranche 2, 2026-08-27) rend une ENTRÉE GRISÉE de plus au menu sans écrire une ligne de
JS** — l'activation d'un `[Empower]` dont la source l'est déjà (377.2.b, 827.1.c.1). **Zéro ligne de
logique, zéro ligne de CSS** : la seule ligne de `public/js/` qui bouge est une **phrase** dans la
table `REFUSALS` d'`api.js`, pour le `422` qu'un joueur récolterait en contournant la liste.

C'est la troisième fois de ce dossier qu'une tranche moteur ouvre quelque chose que le front sait
déjà rendre, après le coût de base de la task-39 et la cible d'une capacité de la task-40 — et pour
la même raison : `context-menu.js` n'énumère rien, il lit `gestures`, et `gestures` porte l'entrée
avec son `unavailable`. Ce que le serveur ajoute est **un motif de plus dans un vocabulaire fermé**,
et le menu l'imprime sans le traduire.

Deux choses valent d'être retenues :

- **c'est le premier motif de ce vocabulaire qui ne parle pas d'une carte de MAIN.** Les onze autres
  répondent de `RiftboundPlayableCards::verdicts()` ; celui-ci répond d'une **activation**,
  c'est-à-dire d'un geste sur une carte déjà posée. Le vocabulaire est resté le même plutôt que d'en
  ouvrir un second — le client imprime l'identifiant, donc deux listes de motifs pour un même champ
  seraient deux choses à tenir d'accord ;
- **une SIXIÈME couche, et elle change ce qu'une spécification devra dessiner** : `restricted` n'est
  pas `not_now`. `.agent/frontend.md` renvoie déjà l'affichage d'un motif au design
  (`#pourquoi-pas-jouable`), et cette couche ajoute une nuance à ce qu'il devra distinguer — un
  refus qui s'ouvre **au pas suivant** et un refus qui ne s'ouvre **jamais de lui-même** ne se
  dessinent pas pareil, exactement comme `not_payable` et `cost_not_representable`.

**⚠️ ET AUCUN PLATEAU PRÉ-MONTÉ NE PORTE CE GESTE, mesuré avant d'écrire une ligne de spec.** Trois
raisons, chacune suffisante : aucune carte `[Empower]` du corpus n'est exécutable (leur Dependent
Ability les retient, tranche 3), un siège CPU n'active jamais (`#never-activates`), et
`app:e2e:stage` ne **fabrique** aucun état. C'est le mur de `marchand-bouge` (task-39),
d'`equipement-offert` (task-32) et de `defausse-attendue` (7b) pour la **quatrième** fois — le geste
est écrit, son cycle entier est éprouvé sur le chemin HTTP depuis un plateau monté à la main
(`GameSessionEmpowerTest`), et **personne ne l'a vu dans un navigateur**. Les trois précédents ont
été débloqués par une tranche ultérieure.
