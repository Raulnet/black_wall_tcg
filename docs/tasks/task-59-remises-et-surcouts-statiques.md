# Task 59 — Les remises (356.4) et les surcoûts (356.3) d'une passive : le Total Cost lit le plateau

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-03, QUATRIÈME task du plan 5 — affectée à OPUS** (`opus-moteur`, effort
medium). **Discipline de contexte** : jamais un fichier >400 lignes ni une sortie volumineuse en
entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ; coverage par `--format=json --output=fichier`
+ script filtré ; `make test` par `tail -6`. **Règle transverse** : rejoue la mesure d'entrée ;
contradiction de périmètre → arrêt et rapport. **Sa remesure s'écrit dans `.agent/mesures.md`**
avec un renvoi d'une ligne dans `.agent/moteur.md`.

## Le fait

```
356.     3. Determine Total Cost.
356.1.   Apply base cost modifications in any order.
356.2.   Apply additional costs in any order.
356.3.   Apply cost increases.
356.4.   Apply discounts.
356.4.a. Discounts may be applied by the card being played or by any other card or effect.
356.4.c. Discounts that only apply to a component of the cost will be applied when that component is
         added to the cost of the spell and before any other discounts.
356.4.d. Discounts that apply to the total cost … must be applied after any discount that applies
         only to a component of the cost.
356.4.e. If a discount applies a minimum cost, that minimum applies only to that discount.
356.6.   Energy and Power costs can't be reduced below 0.
```

Le Total Cost existe dans le moteur depuis la task-42 : `PlayCard::complete()` le calcule UNE fois
par `AdditionalCost::totalOn()` (356.2) puis `withAnyPower()` (le surcoût de Deflect, 356.2.a.2).
Les étapes **356.3 et 356.4 n'ont aucun producteur** : un coût est l'imprimé plus les additionnels,
jamais moins. Cette task écrit les deux, dans l'ORDRE de la 356 — les surcoûts avant les remises, les
remises de composante avant celles du total, le plancher 0 de la 356.6 en dernier.

Trois choses que la règle décide d'avance :

- **une remise est une LECTURE du plateau, jamais un état posé** — la 356.4.a en nomme deux
  sources, « *the card being played* » et « *any other card or effect* », et la 131.4 (citée par le
  schéma) la fait réévaluer « *whenever the cost is computed* ». C'est le régime des accords
  continus (`ContinuousGrant` `#derive-jamais-stocke`, tasks 41/43) : **zéro schéma ne monte** ;
- **un seul calcul pour tous les lecteurs**. `RiftboundPlayableCards::costOf()` `#un-seul-site` dit
  déjà que trois lecteurs veulent le même nombre — l'offre, le Process of Play qui paie, l'attente
  `pay` qui publie le reste dû. Une remise lue par l'un et pas par l'autre offrirait une carte que
  le paiement refuserait, ou l'inverse (`#jamais-deux-listes`, `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`) ;
- **une remise qui dépend d'une CIBLE se lit APRÈS l'étape 2** — le précédent exact de Deflect
  (356.2.a.2, task-42 T2) : `Irelia, Graceful` (« *spells that choose me cost less* ») ne se
  chiffre qu'une fois la cible connue. La 355 est l'étape 2, la 356 l'étape 3 : l'ordre est déjà le
  bon.

## Mesure d'entrée (2026-09-03, `main` `c37be79`, coverage 31/180/969, inert 7 — à REJOUER)

Sonde sur les artefacts (`kind: cost_modifier`) et sur le JSON de couverture :

- **62 nœuds `cost_modifier` au corpus**, dont ~30 portés par une capacité `static` sur ~27 cartes —
  c'est le motif `unsupported_ability: static:cost_modifier` **×27**, le troisième plus gros refus
  du rapport. Les autres porteurs ne sont PAS de cette task et restent refusés sous leur nom :
  `spell_effect` (7 — « *This spell's Energy cost is reduced by…* », un `cost_modifier` en PAS d'une
  séquence, `Sky Splitter`), `additional_cost` (7, task-42 T3), `triggered` (2, `Vaults of Helia`
  à `duration: this_turn`), `activated` (7, `activated:cost_modifier`, ⚖️ task-29) ;
- **les formes STATIQUES, par `appliesTo`** (champ requis du `CostModifierNode`) :
  `own_play_cost` — la carte se remise elle-même depuis la MAIN (356.4.a « *the card being
  played* ») : à montant fixe sous condition (`Noxus Hopeful` `has_played_card_this_turn`, `Monch`
  existence, `Concentrate`/`Master Yi` comparaison, `Void Drone`, `Keeper of Law`), ou à montant
  DÉRIVÉ par `countedBy` (`Rhasa`, `Jaull-Fish`, `Plaza Guardian`, `Shadowblade Lurker` — un
  `count` d'objets du plateau ; `Battering Ram` — un `event_count` de cartes jouées ce tour ;
  `Daisy!` — `tag_coverage`) ;
  `matching_play_cost` — un permanent du Board remise (ou SURTAXE) les cartes d'autrui qui
  correspondent à `appliesToFilter` : `Eager Apprentice` (spells amis, `is_at_battlefield`,
  **`minimumCost`** — l'exemple de la 356.4.e), `Herald of Scales` (tag Dragon), `Ornn's Forge`
  (gear non-token), `Applied Researchers` (`is_empowered`), `Stargazer` (`hasKeywordIds: flow`),
  `Mystic Vortex` (reactions, `is_in_showdown`), `Sandswept Tomb`, `Irelia, Graceful`
  (`namedConditions: targets_me`), et DEUX qui **augmentent** : `Vex, Cheerless` (amis −, ennemis +,
  `is_in_combat`) et `Helm of Suppression` (spells ennemis +) — `direction: increase`, la 356.3 ;
  `optional_additional_costs_paid` — `Ezreal, Prodigy` ×3 (la 356.4.c le cite en exemple) ;
  `ability_activation_cost` — `Piltovan Forge`, `Risen Altar` (des passives sur le coût
  d'ACTIVATION d'autres cartes) ; `matching_keyword_additional_cost` — `Marai Spire` ;
- **le lecteur de coût est UNIQUE côté offre** (`CardCost::printed()` n'a qu'un appelant hors
  tests, `RiftboundPlayableCards::costOf()`) et UNIQUE côté paiement (`PlayCard::complete()`), mais
  ce sont **deux sites** qui lisent chacun l'imprimé : c'est là que la task pose son calcul.
  `PaymentSolver::options()`/`isPayable()` reçoivent un `CardCost` et n'ont pas à changer ;
- **le balayage des passives amies existe** (`LayersResolver::friendlyGrants()` `#chaque-ami`,
  task-43 T2 : Base, Legend Zone, garnisons du contrôleur) et il ne regarde que le siège de la
  carte visée — une SURTAXE ennemie (`Helm`, `Vex`) demande de balayer AUSSI le Board d'en face,
  ce qu'aucune source du résolveur ne fait aujourd'hui.

## Références

`PlayCard::complete()` `#la-356` (le Total Cost, étape 3), `AdditionalCost::totalOn()`
`#un-seul-calcul`, `CardCost` (`printed()`, `withAnyPower()`, `isRepresentable()`, `coveredBy()`),
`RiftboundPlayableCards::costOf()` `#un-seul-site` et `#le-cout-d-une-activation`,
`RiftboundPaymentAction` / l'attente `pay` (`detail {energy, power, anyPower}` — le reste-à-payer
lit le total, `.agent/routing.md`), `PassiveAbility` (`friendlyGrantsIn()`, `PREFIX 'static:'`,
`#lordre-des-refus` — c'est là que `static:cost_modifier` est nommé), `ContinuousGrantShape`,
`FriendlyGrant` (trois prédicats), `LayersResolver::friendlyGrants()` `#chaque-ami` et
`boardObjectsOf()`, `PrintedCharacteristics::friendlyGrants()` (l'interface par laquelle `Game/`
lit une passive compilée sans lire le corpus), `RiftboundTargetChoice::committedSurchargeOn()`
(le surcoût de Deflect calculé après les cibles — le modèle d'un coût qui dépend de l'étape 2),
`BoardPredicate` (task-35, les conditions nommées qu'un plateau sait honorer), `AffectedObjects`
(task-56, compter des objets décrits), `.agent/mesures.md#la-356-2-na-aucun-occupant` (la task-42
T3 : « *qui écrit le montant* »). Règles : 356 entière, 131.4, 363, 740.1.a, 809.1.c (le précédent).

## Spécification

1. **⚖️ n°1 (tranché par la règle) — un `CostResolver` sous `Game/`, le pendant du
   `LayersResolver` pour la 356.** `of(board, seat, printedCost, item?)` rend le Total Cost en
   suivant les étapes DANS L'ORDRE : 356.1 (aucun producteur, rien), 356.2 (l'existant —
   `AdditionalCost::totalOn()` + le surcoût de Deflect), **356.3** (les `increase`), **356.4** (les
   `decrease` : composante avant total — 356.4.c/d —, chaque `minimumCost` borné à SA remise —
   356.4.e), puis le plancher 0 de la 356.6 sur chaque composante. `PlayCard::complete()` et
   `RiftboundPlayableCards::costOf()` l'appellent TOUS DEUX, et `costOf()` cesse d'être « l'imprimé
   et de nulle part ailleurs » — réécrire `#un-seul-site` pour dire que le site unique est
   désormais le résolveur, avec les deux appelants nommés. L'attente `pay` publie le reste dû du
   TOTAL résolu (elle le fait déjà par `complete()`). **Zéro schéma** : rien n'est posé, tout est
   relu — un test tient qu'une remise dont la source meurt entre l'offre et le paiement fait
   REFUSER le paiement (358.2, `assertCovers()`), plutôt que de payer un prix qui n'existe plus.
2. **DEUX sources, lues par le même résolveur** : (a) la carte jouée elle-même (356.4.a, première
   moitié) — sa passive `own_play_cost` est compilée depuis SON artefact et s'applique depuis la
   main ; (b) les permanents du Board (356.4.a, seconde moitié) — un balayage sur le modèle de
   `#chaque-ami`, MAIS sur les DEUX Boards, parce qu'une surtaxe est écrite par l'adversaire (`Helm
   of Suppression`) et qu'un filtre `controller: enemy` se lit relativement à la SOURCE (740.1.a).
   Le balayage lit les passives compilées par `PrintedCharacteristics` (une méthode de plus sur
   l'interface, `costModifiers(CardInstance)`, la forme de `friendlyGrants()`), jamais le corpus.
3. **Ce qu'un `CostModifier` compilé porte** : la direction (356.3/356.4), le montant par
   composante (`reductionPerMatch` est un `ResourceCostNode` ou une liste — Energy, Power d'un
   domaine, ou Power sans domaine = le `anyPower` de la task-42 T2, relu dans l'autre sens), le
   `minimumCost`, et un PRÉDICAT d'application : le filtre de la carte visée (`appliesToFilter` :
   type, tag, contrôleur relatif, mot-clef — la lecture que `requirement()`/`targetTypes()` fait
   déjà d'un `TargetNode`), et la condition de la passive (`BoardPredicate`, task-35 : `is_at_
   battlefield`, `is_in_combat`, `is_in_showdown`, `is_empowered`, existence, comparaison — chacune
   acceptée si un plateau sait l'honorer, refusée PAR SON NOM sinon). `has_played_card_this_turn`
   (`Noxus Hopeful`) et `event_count: card_played` (`Battering Ram`) demandent un COMPTEUR de tour
   que le plateau ne porte pas : mesurer si `Boardgame` en a un ; sinon refuser par leur nom — un
   compteur de plus est une montée de schéma qui se justifie seule, pas en passant.
4. **Montants DÉRIVÉS** : `countedBy: count` d'objets décrits (`Rhasa` : « *for each friendly
   unit at a battlefield* ») se lit par `AffectedObjects` (task-56, le MÊME évaluateur que les
   candidates) au moment du calcul — accepté ; `tag_coverage` (`Daisy!`) et `event_count` refusés
   par leur nom sauf occupant trivial. Un montant `stat_ref` (Might d'un objet) est une lecture du
   résolveur de couches PENDANT un calcul de coût : refusé par son nom (`static:cost_modifier:
   amount:stat_ref`), la dépendance 478 n'ayant aucun producteur.
5. **`optional_additional_costs_paid` (`Ezreal`)** remise un coût additionnel DÉCLARÉ (356.4.c
   l'exemplifie) : c'est le seul cas où la remise porte sur la 356.2 et non sur l'imprimé — donc
   elle s'applique à la composante de `[Accelerate]` (task-42 T1) AVANT le total. Accepter si le
   flux le donne gratuitement (une composante de plus dans `AdditionalCost`) ; refuser par son nom
   sinon. `matching_keyword_additional_cost` (`Marai Spire`, 1 carte) : refusé par son nom.
6. **`ability_activation_cost` depuis une passive** (`Piltovan Forge`, `Risen Altar`) : le coût
   d'une activation est lu par `RiftboundPlayableCards` `#le-cout-d-une-activation` et payé par le
   MÊME `complete()` (task-29) — si le résolveur s'y branche sans une branche de plus, accepter ;
   sinon refuser par son nom `static:cost_modifier:appliesTo:ability_activation_cost` et le dire.
   `activated:cost_modifier` (une activation qui remise SON propre coût, ⚖️ task-29) reste dehors.
7. **L'offre reste VRAIE** : une carte dont le total résolu est payable est offerte, une carte
   dont l'imprimé l'était et dont une surtaxe ennemie le rend impayable ne l'est plus — et le
   verdict `unplayable` le dit sous `not_payable` (le total, pas l'imprimé). `gestures` et
   `unplayable` lisent le même résolveur par construction (ils lisent l'offre).
8. **Refus par leur nom**, tête pour tête après la task : `static:cost_modifier:appliesTo:{x}`,
   `:condition:{nom}`, `:countedBy:{kind}`, `:amount:stat_ref`, `:direction:{x}` si une forme
   inattendue, `:duration:this_turn` (le seul `triggered` à durée, hors périmètre).

### Mesures de fin

Coverage avant/après avec la somme close des **27** (entrantes + nommés + plus profond) ; les deux
listes de corpus (le balayage a des runes Mind seules — une remise en Energy peut faire ENTRER une
carte qu'un Power retenait ? non : une remise ne change pas le domaine ; mesurer quand même) ;
`inert` ; vocabulaire du rapport identique (aucun `effectId`). **Un test par étape de la 356** :
composante avant total (356.4.c/d), minimum par remise (356.4.e), plancher 0 (356.6), surtaxe
avant remise (356.3 puis 356.4), source morte entre offre et paiement. `game:measure` Lux/Garen
graine par graine + une paire qui JOUE une remise (balayer les 36 listes contre les entrantes —
`Void Drone`, `Noxus Hopeful`, `Eager Apprentice` sont des candidates) ; publier le nombre de coûts
remisés et surtaxés par partie. `make test`/`test-suites-check`/`stan` (baseline inchangée)/`cs`/
`rules-check`/**`db-e2e`** (un coût qui baisse fait poser une carte un tour plus tôt — re-dériver
si un plateau diverge, précédent task-56). Documentation : dossier, **`.agent/mesures.md`**
(`#duree-cpu-59`, `#remises-remesure`) + renvoi `.agent/moteur.md` (l'entrée « modificateurs de
coût » du contrat d'état), `.agent/routing.md` (le `detail` de `pay` sert un total RÉSOLU),
`CLAUDE.md` racine (bloc `effects:coverage`), `RiftboundPlayableCards` `#un-seul-site`.

## Hors périmètre — nommé

Le `cost_modifier` en PAS d'une séquence (`Sky Splitter`, 7 sorts — un montant `stat_ref` lu à la
résolution, 359.3.d) ; `activated:cost_modifier` (7, ⚖️ task-29) ; `additional_cost` (task-42 T3,
`#qui-ecrit-le-montant`) ; `Vaults of Helia` (un surcoût `this_turn` posé par un déclenchement —
c'est un `ActiveEffect` de coût, une NATURE de plus) ; la 356.1 (« *for [Cost]* », `alternate_play_
cost` 15) et la 356.5 ; les compteurs de tour (`has_played_card_this_turn`, `event_count`) sauf
occupant existant ; tout JS/CSS (le reste-à-payer servi change de nombre, pas de forme).

## LIVRÉE — 2026-09-04

`CostResolver` est écrit, l'offre et le paiement l'appellent tous les deux, et le motif opaque
`unsupported_ability: static:cost_modifier` (27 cartes) est remplacé par **treize lignes nommées**.

**Coverage : 32 / 180 / 968 → 32 / 183 / 965**, `inert` **7 inchangé** (`unit_stunned` ×6,
`card_seen_while_looking` ×1). Les deux listes de corpus passent de **92 / 101** à **94 / 103**,
l'**ÉCART restant 9** pour la dix-huitième mesure.

**ZÉRO SCHÉMA** : `Boardgame::SCHEMA_VERSION` reste **1.30**. Une remise se relit à chaque calcul
(131.4) exactement comme un accord continu (`ContinuousGrant` `#derive-jamais-stocke`), donc il n'y
a rien à sérialiser — et un test le mesure plutôt que de le promettre
(`test_a_discount_whose_source_dies_stops_applying`).

**AUCUNE GRAMMAIRE TOUCHÉE** : `AstAssembler::SCHEMA_VERSION` reste **2.153**, `CardAst.schema.json`
n'a pas bougé d'un caractère, et les artefacts régénérés sont identiques. Tout ce que cette task
lit — `appliesTo`, `direction`, `reductionPerMatch`, `minimumCost`, `countedBy`, `appliesToFilter` —
était déjà écrit et n'avait **aucun lecteur côté moteur**.

### La somme close des 27, au chiffre près

**27 = 3 entrantes + 24 refusées PAR LEUR NOM**, et **aucune** refusée plus profond : le motif
opaque était le seul obstacle de ses 27 cartes, donc rien n'a changé de catégorie.

| Motif après | Cartes | Ce qu'il faudrait |
|---|---|---|
| *(entrante)* | **3** | — |
| `static:cost_modifier:condition:existence` | 4 | une existence que `BoardPredicate` sache honorer (il n'en connaît que deux, 740.2.a et 108.3) |
| `static:cost_modifier:appliesTo:optional_additional_costs_paid` | 3 | remiser un coût **additionnel** (356.4.c) et non l'imprimé — `Ezreal, Prodigy` ×3 |
| `static:cost_modifier:condition:logical` | 3 | un `xp` comparé, dont `Player::$xp` n'a aucun écrivain |
| `static:cost_modifier:countedBy:event_count` | 2 | un compteur de tour que `Boardgame` ne porte pas |
| `static:cost_modifier:countedBy:zone` | 2 | compter au **Trash** — `AffectedObjects` n'énumère que le Board (107.1.d) |
| `static:cost_modifier:filter:hasKeywordIds` | 2 | un filtre par mot-clef, qu'aucune `TargetRequirement` ne lit |
| `static:cost_modifier:reduction:choice` | 2 | « *[1] **ou** [A] de moins* » — le joueur tranche, et aucune attente ne pose cette question au calcul du coût |
| `static:cost_modifier:appliesTo:ability_activation_cost` | 1 | remiser le coût d'**activation** d'un autre objet |
| `static:cost_modifier:condition:named:has_played_card_this_turn` | 1 | le même compteur de tour |
| `static:cost_modifier:filter:namedConditions` | 1 | un `is_mighty` dans le compte |
| `static:cost_modifier:filter:tags` | 1 | un filtre par tag (`Herald of Scales`, Dragon) |
| `static:cost_modifier:filter:targetsFilter` | 1 | `Irelia, Graceful` — « *spells that choose me* », une remise qui dépend de la CIBLE |
| `static:cost_modifier:step:conditional` | 1 | `Helm of Suppression` : une séquence qui mêle un `cost_modifier` à un `conditional` |
| **Total** | **27** | |

### Les trois entrantes

| Carte | Ce qu'elle écrit | Où elle entre |
|---|---|---|
| `ogn-084-298` **Eager Apprentice** | « *While I'm at a battlefield, the Energy costs for spells you play is reduced by [1], to a minimum of [1]* » — **l'exemple que la 356.4.e prend elle-même** | exécutable **et** dans les deux listes de corpus |
| `ven-064-166` **Plaza Guardian** | « *je coûte [1] de moins pour chaque gear ami* » — un montant DÉRIVÉ, compté par le même évaluateur que les candidates d'un ciblage (355.10.d) | exécutable **et** dans les deux listes |
| `sfd-146-221` **Vex, Cheerless** | « *While I'm in combat, friendly spells cost [E]1 less…, and enemy spells cost [E]1 more* » — la **356.3 et la 356.4 sur la même carte** | exécutable seulement |

`Vex, Cheerless` est absente des deux listes de corpus pour le motif du **paiement**, pour la
dix-huitième fois : elle coûte 5 Energy **+ 1 Power** d'un domaine que les runes Mind du balayage ne
produisent pas (164.2.b).

### Écarts au cadrage, nommés

- **le cadrage annonçait « ~30 nœuds sur ~27 cartes » ; le corpus en porte 38 sur 31.** Les quatre
  cartes de l'écart sont refusées AVANT ce motif (`static:conditional` ×2, `replacement` ×1,
  `static:empowered:cost_modifier` ×1), donc le motif comptait bien 27 — les deux nombres décrivent
  deux populations différentes ;
- **`optional_additional_costs_paid` (`Ezreal`) est REFUSÉ et pas accepté** (spec §5, seconde
  branche) : le flux ne le donne pas gratuitement — les trois nœuds portent `reductionIsChoice`,
  donc ils buteraient de toute façon sur la question que ce moteur ne pose pas ;
- **`ability_activation_cost` est REFUSÉ** (spec §6, seconde branche) : s'y brancher demandait une
  seconde entrée dans le résolveur (le coût d'une activation se lit dans le TEXTE, 403.1.a, et pas
  sur les colonnes du corpus), donc une branche de plus et pas zéro ;
- **TROIS `BoardPredicate` sont écrits et pas quatre** : `is_at_battlefield` (141.1.a.1),
  `is_in_showdown` et `is_in_combat` (343.1 / 464.1, un seul fichier à deux étiquettes).
  `is_empowered` n'a **aucun occupant** dans cette famille — son unique nœud (`ven-055-166`) est
  refusé plus tôt sous `static:empowered:cost_modifier` —, donc l'écrire aurait été une machinerie
  sans entrée ;
- **la 356.4.c/d n'a AUCUN occupant à départager** : les 38 nœuds statiques du corpus portent tous
  sur une **composante** nommée (Energy, ou Power d'un domaine), et aucun ne remise « le coût
  total ». L'ordre écrit est donc celui des remises **entre elles** (plancher d'abord), que la
  356.4.c.1 laisse libre et que l'exemple de la 356.4.e départage ;
- **le cadrage disait « une remise ne change pas le domaine, donc les listes ne bougeront pas » —
  et elles bougent de deux.** Il avait raison sur le domaine et tort sur la conclusion : ce qui les
  fait bouger n'est pas le prix, c'est que **la carte compile**. Une passive de coût qui refusait sa
  carte entière l'empêchait d'être offerte quel que soit son prix.

### Hors périmètre, inchangé

`activated:cost_modifier` (7 cartes, ⚖️ task-29), le `cost_modifier` en pas d'une séquence
(`spell_effect`, 7), `additional_cost` (7, task-42 T3), `Vaults of Helia` (`triggered` à
`duration: this_turn`), la 356.1 et la 356.5, les compteurs de tour, et tout JS/CSS — le
reste-à-payer servi change de **nombre**, jamais de forme.

## Mesures

<a id="remises-remesure"></a>
### Les remises (356.4) et les surcoûts (356.3) d'une passive — trois entrantes, somme close (task-59, 2026-09-04)

Mesure d'entrée REJOUÉE sur `main` `4981482` (et non sur le `c37be79` du cadrage) :

| | avant | après |
|---|---|---|
| compilent un effet | 32 | **32** |
| exécutables sans rien exécuter | 180 | **183** |
| refusées | 968 | **965** |
| déclencheurs neutralisés (`inert`) | 7 | **7** |
| listes de corpus (plateau vide / une unité) | 92 / 101 | **94 / 103** |
| ÉCART entre les deux listes | 9 | **9** |
| `unsupported_ability: static:cost_modifier` | 27 | **0** |

Le vocabulaire du rapport ne bouge d'**aucune ligne** : aucun `effectId` n'entre ni ne sort, et les
seules clefs qui changent dans `--format=json` sont les treize lignes nommées ci-dessus.

**Les 24 refusées ne changent PAS de catégorie** — elles restent toutes sous
`unsupported_ability`, ce qui est ce qu'on attend d'un motif qui se scinde : aucune n'était refusée
deux fois, donc aucune ne peut tomber plus profond.

<a id="duree-cpu-59"></a>
### La remesure CPU contre CPU : la paire de référence BOUGE, et pour la première fois par un PRIX (task-59)

`riftbound:game:measure`, 30 parties, graines 1..30, `deck_plan` des deux côtés.

| | Lux / Garen (référence) | | Vex / Lux (une paire qui JOUE une remise) | |
|---|---|---|---|---|
| | avant | après | avant | après |
| demi-tours (min/max/moy/σ) | 17 / 34 / 23.5 / σ4.5 | **17 / 40 / 23.7 / σ4.9** | 17 / 41 / 25.1 / σ6.6 | **17 / 36 / 21.9 / σ4.3** |
| victoires | 21 – 9 | **24 – 6** | 0 – 30 | **0 – 30** |
| cartes jouées | 506 | **539** | 399 | **411** |
| taps (`add:`) | 2 433 | **2 502** | 1 863 | **1 818** |
| choix de cible | 55 | **57** | 25 | **37** |
| pas au total | 12 378 | **12 645** | 11 540 | **10 489** |
| Burn Out | 0 | 0 | 0 | 0 |

**La paire de référence bouge parce qu'elle PORTE la remise**, ce qui n'était pas prévu : sur les 36
listes du corpus, **trois** portent une entrante — `lux_proving_grounds` et `viktor_champion_deck`
portent `Eager Apprentice`, `vex_champion_deck` porte `Vex, Cheerless` — et `Lux Proving Grounds`
**est** le deck 1 de la paire de référence. C'est la première fois qu'une task de ce dossier déplace
la paire de référence par un **prix** et non par un effet : les 33 cartes de plus jouées sont des
sorts que la remise d'`Eager Apprentice` rend payables un tour plus tôt.

**La seconde paire raccourcit les parties de 3,2 demi-tours et resserre l'écart-type** (σ6.6 → σ4.3),
avec 12 cartes jouées de plus par le siège qui remise. Le score ne bouge pas (0–30 des deux côtés) :
`Vex Champion Deck` perdait déjà toutes ses parties, et ce n'est pas la surtaxe qui l'en sort.

**COMBIEN DE COÛTS SONT RÉELLEMENT TOUCHÉS — sonde jetable, posée puis retirée** (le motif de la
task-42 T3 et de la task-52 T2) : un compteur dans `CostResolver::apply()`, une mesure, la sonde
retirée. Sur 30 parties, un modificateur s'applique **224 fois** sur la paire de référence (**7,5 par
partie**) et **642 fois** sur la seconde (**21,4 par partie**). Ce sont des applications de
modificateur et non des cartes remisées : une même carte est chiffrée plusieurs fois par tour, par
l'offre puis par le paiement.

<a id="linteraction-index-manque-a-un-worktree-frais"></a>
### Un worktree frais ne sait pas jouer un plan de deck, et ce n'est pas une régression (task-59)

Trouvé en montant l'environnement de cette task : `Resources/Knowledge/InteractionIndex.json` est un
artefact **généré et non suivi**, comme `Resources/Knowledge/CardAst/`. Un worktree frais ne le porte
donc pas, et **quinze tests d'API rougissent** (`DeckChainsControllerTest`) pendant que
`riftbound:game:measure` refuse toute paire dont le playbook nomme une chaîne — « *Deck X carries no
chain … It does carry: nothing at all* ».

**Mesuré des deux côtés** : les quinze échecs sont identiques au commit de base `4981482`, donc
aucun n'est imputable à cette task ; `php bin/console riftbound:index:build` (1 180 cartes, 67 clefs
`provides`, 51 `requires`) les fait tous disparaître et rend `make test` **entièrement vert**
(2 321 tests, 41 606 assertions). C'est la **seconde** dépendance non suivie qu'un worktree doit
reconstruire avant de mesurer, après les artefacts CardAst — et la seule qui se manifeste par des
tests rouges plutôt que par un `skip`.

## Journal des .agent

### Le Total Cost, tel que `.agent/moteur.md` l'énonce désormais

L'entrée « **les modificateurs de coût** (356.1, 356.3, 356.4, 356.5) » de la liste « écarté
nommément » disait que les quatre étapes étaient sans producteur. Deux d'entre elles en ont un, donc
l'entrée est réécrite au présent — elle ne nomme plus que la **356.1** et la **356.5** — et une
section neuve porte ce que le résolveur fait (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`).

### Le `detail` de l'attente `pay`, dans `.agent/routing.md`

Sa ligne disait « *le reste-à-payer du Total Cost (356), donc l'imprimé plus les coûts additionnels
déclarés* ». Elle dit désormais « **RÉSOLU** » : l'imprimé, plus les additionnels (356.2), plus les
surcoûts (356.3), moins les remises (356.4), borné à zéro (356.6). **Aucune clef ne bouge** — c'est
le **nombre** qui change, et un client qui lirait le coût de la carte taperait une rune de trop ou
de moins.
