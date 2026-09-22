# Task 80 — le SUJET d'un déclenchement est un OBJET filtré : `role:none`, `filter.controller`, `matches_filter`, `excludes`

**Cadrée le 2026-09-05, DEUXIÈME task du plan 9 (après la 79) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec recommandation,
deux tranchés par la règle.** Zéro JS/CSS, zéro schéma : rien n'est stocké, un filtre se relit au
plateau à l'instant du fait.

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

Le backlog met en tête, à obstacle unique, **quatre lignes qui sont UNE question** : « *de quel
objet parle ce déclenchement, et à qui appartient-il ?* ».

| motif (`main e57ca3c8`) | première | seul obstacle | ce que le nœud écrit |
|---|---|---|---|
| `unsupported_trigger: filters` | 33 | **31** | `trigger.filters[]` — **18** `matches_filter` (l'objet de l'événement doit avoir un type / un contrôleur) + **17** `ordinal_occurrence` (**task-75**, à retirer d'ici) |
| `unsupported_trigger: role:none` | 20 | **20** | `trigger.reference` absent : l'acteur n'est pas un joueur, c'est **l'objet** — « *When **a friendly unit** dies* », « *When **an enemy unit** attacks a battlefield you control* », « *When **a unit** moves from here* » |
| `unsupported_trigger: filter.controller` | 9 | — | `subject.filter.controller: friendly|enemy` — « *When you kill a stunned **enemy** unit* », « *When an **enemy** unit here dies* » |
| `unsupported_trigger: filter.excludes` | 6 | — | « *When **another** friendly unit dies* », « *a unit **other than me*** » |

Ce sont **~55 cartes** (variantes comprises), toutes refusées parce que le détecteur compare un
**siège** (`RiftboundTriggerDetector::matches()` `:718` — `controllerIndex !== event->seatIndex`)
là où la carte parle d'un **objet** dont le contrôleur se lit **relativement à la source**
(740.1.a). La task-71 a fermé le vocabulaire du sujet (`object`, `location`, `direction`,
`restrictions`) et n'a compilé du `filter` que `cardTypeIds` et `statComparisons`
(`RiftboundEffectCompiler` `#filtre`) : cette task compile le **reste du filtre** et le **rôle
absent**, sans rouvrir la grammaire.

```
383.4.a. [le sujet d'un déclenchement — ce à quoi le fait est arrivé]
740.1.a. "Friendly" and "enemy" are relative to the controller of the source …
189.     Control [le contrôleur d'un permanent]
```

**Ce que `role:none` veut dire, mesuré** : 213 déclenchements du corpus n'ont **aucune** référence
de joueur, et 193 compilent quand même — le compilateur **aplatit** un rôle niché quand le sujet
est `self` (`#role-niche`) : « *When **I** attack* » a pour acteur la source. Les **20** refusés
sont ceux dont le sujet est **`filtered` ou `any`** sans rôle : la question « *qui* » n'a pas de
réponse en siège, elle en a une en **objet**.

## Mesure d'entrée (à rejouer)

Coverage et backlog **après la 79** ; les quatre lignes du tableau avec leurs cartes ; les 18
`matches_filter` par forme (`of: event_param card` × `cardTypeIds` spell/unit/gear, `of:
target_binding`, `controller: friendly`) ; les 20 `role:none` par événement écouté
(`permanent_killed`, `move_completed`, `gains_attacker_designation`, `became_mighty`…) ; les 9
`filter.controller` et les 6 `excludes` idem ; `game:measure` Lux/Garen (référence) et **une
paire qui porte `Vanguard Helm`, `Spectral Centaur` ou `Nine-Tailed Fox`** (à trouver au `grep`).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:210` `MATCHABLE_ROLES =
  [controller, self]` ; `:1544` le refus `role:{none}` ; `:1507-1509` le refus `filters` en bloc ;
  `:1854` `#role-niche` et `triggerRole()` ; `:2150-2215` `#filtre` — les deux champs évalués,
  `EVALUATED_FILTER_FIELDS`, le refus `filter.{champ}` par nom (`:2187`, `:2207`) ; la table du
  docblock : « *`excludes` : lisible, et aucune des deux cartes concernées n'a d'effet exécutable
  de toute façon* » — **à remesurer**, la 73 et la 78 ont fait entrer des effets depuis ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php:684-718` `matches()` —
  **le** site : compare `source.controllerIndex` au `seatIndex` de l'événement ; `:773`
  `atABattlefield()`, `:814` `underTheRightCircumstances()` (task-71 T3, les deux circonstances) ;
  `:236` `collect()` ; `hunted()` `:627-651` — « *MY controller* » lu sur le **participant** : le
  précédent d'un déclenchement dont l'acteur est un objet ;
- `src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php:83` — `seatIndex`, `sourceInstanceId`,
  `participantInstanceIds` : **ce qu'un filtre d'objet a à lire**, et ce qu'il n'a pas (le type d'une
  carte se relit du corpus par `cardIdOf()`, le contrôleur par `CardInstance::controllerIndex()`) ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` — `cardTypeIds`, `controller`
  (`TargetController` friendly/enemy relatif à un siège), `tag` : **le même prédicat** qu'une cible
  (`#jamais-deux-listes` — un filtre de sujet et un filtre de cible sont la même phrase, `#filtre`
  le dit déjà pour `cardTypeIds`) ; la task-76 y ajoute `state` ;
- `docs/tasks/task-71-le-sujet-des-declenchements.md` — les sept familles, la G (« *sujet
  COMPOSÉ* », 20 cartes) nommée non forcée ; `TriggerNode.subject` (schéma 2.155/2.156).

## Spécification — trois tranches, un commit chacune

### T1 — `role:none` : l'acteur est l'OBJET, et le contrôleur se lit sur lui (740.1.a)

1. **Tranché par la règle** : quand `reference` est absent et que le sujet est `filtered`/`any`, le
   déclenchement part pour **tout** événement dont un participant satisfait le sujet, **quel que
   soit le siège** de l'événement — « *When a unit moves from here* » (Back-Alley Bar) part pour
   une unité adverse comme pour la sienne. `matches()` ne compare le siège **que** si un rôle le
   demande ; sinon il demande au sujet. Un `MATCHABLE_ROLES` gagne `none` **explicitement** (pas un
   `default`), et le refus `role:{autre}` (`opponent` 3, `self_or_teammate` 5, `any_player` 1,
   `each_player` 1…) reste par son nom — **`opponent` entre s'il coûte une ligne** (le siège ≠ la
   source, 740.1.a) : 3 cartes, le dire.
2. **Le contrôleur d'un participant** (`filter.controller: friendly|enemy`, 9 cartes) se lit sur
   `CardInstance::controllerIndex()` **relativement à `source.controllerIndex`** (740.1.a), par le
   prédicat de `TargetRequirement` (`TargetController`) et non par une seconde comparaison ; un
   participant qui a quitté le Board (mort) se lit **au look-back** (808.1.d.3, `GameEvent::
   looksBack()`) — c'est le cas de « *When you kill a stunned enemy unit* » (Solari Shrine, avec la
   76) et de « *When an enemy unit here dies* » (Nasus, avec « *here* » déjà compilé par la 71).
3. **⚖️ n°1 — un événement à PLUSIEURS participants** (un Combat qui tue trois unités, un `burn`
   de trois cartes) : **option A (recommandée)** — le déclenchement part **une fois par participant
   qui satisfait le filtre** (383.1 : « *when X happens* » — trois morts sont trois faits ; c'est ce
   que `Vanguard Helm` « *When a buffed friendly unit dies, buff another* » veut dire, et la 383.1.b
   ne concerne que les « *Nth time* » de la 75) ; **option B** — une fois par événement : refusée,
   elle ferait perdre deux Buffs sur trois. Test à deux morts simultanées dont une seule est
   `buffed`.

### T2 — `filters[]: matches_filter` (18) et `excludes` (6)

4. **Tranché par la règle de `#jamais-deux-listes`** : un `matches_filter` sur `event_param: card`
   (« *When you play a **spell*** », « *When a **unit** you control dies* ») est un **filtre de sujet
   écrit à l'ancienne** — la même phrase que `subject.filter`, produite par une grammaire d'avant la
   71. Le compilateur le **lit comme un sujet** (même `TargetRequirement`, même évaluation), sans
   régénérer les artefacts ni toucher la grammaire ; un `matches_filter` sur `target_binding` (une
   liaison vers un pas d'effet) ou sur `event_param` autre que `card`/`unit` reste refusé **par son
   nom** (`filters:matches_filter:of:{role}`). Les `ordinal_occurrence` sont la 75 : s'ils y sont
   déjà écrits, rien ; sinon ils restent refusés sous **leur** nom et plus sous `filters`.
5. **`excludes`** (« *another* », « *other than me* ») : le participant ≠ la source
   (`selfInstanceId`), une ligne ; `excludes` vers autre chose que `self` refusé par son nom.
6. **⚖️ n°2 — `filter.namedConditions`** (5 cartes : `is_mighty`, `is_token`, `is_stunned`) —
   **option A (recommandée)** : `is_stunned` et `is_exhausted` par la 76 (déjà écrits si la 76 est
   mergée), `is_token` par `CardInstance::isToken()` (schéma 1.28, une ligne), **`is_mighty`
   nommé non écrit** (709, une lecture de Might au look-back que la 25 a bornée) ; **option B** :
   tout ou rien — refusée.

### T3 — la mesure

7. Coverage et backlog : les quatre lignes vers zéro ou vers leur motif suivant, **somme close par
   carte** (~55) ; ce que le docblock `#filtre` affirmait (« *aucune des deux cartes … d'effet
   exécutable* ») **remesuré** et réécrit au présent.
8. `game:measure` Lux/Garen graine par graine (attendu : identique — dire si une liste porte une
   entrante) ; la paire de la mesure d'entrée : déclenchements partis par événement et **par
   participant** (le chiffre du ⚖️ n°1), et une partie qui gèle serait un défaut de la T1 (un
   déclenchement qui part sur l'événement de l'adversaire est un pas de plus sur **son** tour —
   `pendingTriggers` et la 383.3.d le portent depuis la 40, vérifier).
9. Documentation : ce dossier ; `.agent/moteur.md` (§ « Les déclenchements » : `role:none` n'est plus
   un refus, le tableau des sept familles de la 71 au présent, `#filtre` du compilateur — trois
   champs évalués de plus) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close, `MATCHABLE_ROLES` +1 (ou +2), `EVALUATED_FILTER_FIELDS` +2 ou
+3, listes de corpus, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make
db-e2e`, backlog.

## Hors périmètre — nommé

- **`role:self_or_teammate`** (5), **`any_player`/`each_player`** (2) — des rôles de Mode à
  équipes, vides en Duel : à écrire comme `controller` avec le motif dit ;
- **la famille G de la 71** (« *When you play me OR when I hold* », 20 cartes) — une scission de
  phrase ;
- **`is_mighty`** (709) au look-back ;
- **`matches_filter` sur une liaison** (`target_binding`, 7 nœuds) — un filtre sur le résultat d'un
  pas d'effet, pas sur un participant ;
- tout JS/CSS.

---

## Livrée — 2026-09-06

Trois tranches, trois commits, zéro JS/CSS, **zéro schéma** (rien n'est stocké : un filtre se relit
au plateau à l'instant du fait, comme le cadrage l'annonçait).

| Tranche | Ce qui entre | Ce qui reste refusé, par son nom |
|---|---|---|
| T1 | `role:none` (l'acteur est l'objet, 383.4.a), `role:opponent`, `filter.controller` (740.1.a), un déclenchement par objet du fait | `role:nested`, `role:none:reference_differs`, `filter.controller:{autre}`, `role:self_or_teammate`/`any_player`/`each_player` |
| T2 | `filters[]: matches_filter` lu comme un sujet, `filter.excludes` (« *another* »), `filter.namedConditions` pour `is_token`/`is_stunned`/`is_exhausted`/`is_buffed` | `filters:matches_filter:of:{rôle}` / `:param:{clef}` / `:differs` / `:twice` / `:on:{objet}`, `filter.excludes:{autre}`, `filter.namedConditions:{prédicat}` et `:{prédicat}:looks_back` |
| T3 | la mesure | — |

<a id="mesures"></a>
## Mesures

### Couverture des effets — `make effects-coverage`

| Passage | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| entrée (après la 79) | 46 | 240 | 894 |
| après T1 | 46 | **247** | **887** |
| après T2 | 46 | **260** | **874** |

**`46` ne bouge pas, et c'est attendu** : un sujet de déclenchement ne fait exécuter aucune
instruction à la résolution de la carte (383.3). Ce que la task déplace est la colonne du milieu.

### Le tableau du cadrage était DÉDUIT, et le relevé le corrige sur trois points

Le § « Le fait » annonçait « **~55 cartes** (variantes comprises) ». Le relevé (`make
mechanics-backlog GAME=riftbound --format=markdown`, une carte par ligne) en donne **49** au seul
obstacle, et **la ligne `filter.excludes` est celle qui diffère** : 6 en « première » mais **2** au
seul obstacle, les 4 autres butant plus haut. Deux autres écarts :

- **`role:none` vaut 21 et non 20** (21 au seul obstacle, 26 nœuds sur 21 cartes) ;
- **une CINQUIÈME famille entre sans figurer au tableau** : `role:opponent`, 6 nœuds sur 4 cartes,
  que le cadrage nommait « *s'il coûte une ligne* » sans la compter. Elle coûte une ligne, et **3
  de ses cartes quittent la colonne des refusées** — dont l'unique entrante de la T1.

### Somme close — les 20 cartes qui quittent le backlog, et les 29 qui changent de motif

`app:mechanics:backlog` avant/après, carte par carte. **767 → 755 cartes au backlog**, et le compte
des refusées de la couverture (894 → 874) est exactement les 20 sorties.

| Sortie du backlog (20) | Famille d'entrée |
|---|---|
| `ogn-158-298`, `ogn-158a-298` (Volibear, Imposing), `unl-085-219` (Sumpworks Map) | `role:opponent` |
| `unl-068-219` (Spectral Centaur), `unl-129-219` (Vicious Snapjaws) | `role:none` |
| `ogn-091-298`, `ogn-103-298`, `unl-109-219`, `unl-149-219`, `unl-149a-219`, `ven-183-166`, `unl-183-219`, `unl-227-219`, `unl-227-star-219` | `filters:matches_filter` |
| `ogn-059-298`, `ogn-261-298`, `ogn-306-298`, `ogn-306-star-298` | `filter.controller` |
| `ogn-139-298` (Cithria of Cloudfield), `ven-121-166` (Reluctant Leader) | `filter.excludes` |

Les **29 autres** tombent sur un motif suivant, chacun nommé — et le plus instructif est qu'aucun
n'est un motif inventé pour l'occasion :

| Motif d'arrivée | Cartes |
|---|---|
| `filter.namedConditions:is_at_my_battlefield` | 3 (Nasus ×3) |
| `filter.namedConditions:is_stunned:looks_back` | 1 (Solari Shrine) |
| `filter.namedConditions:is_buffed:looks_back` | 1 (Vanguard Helm) |
| `trigger_subject_unknown:filtered/unrecorded` | 3 (Nine-Tailed Fox ×3) |
| `trigger_subject_unknown:unrecorded/any` | 1 (Ripper's Bay) |
| `unsupported_node:cost_gated:optional:exhaust` | 3 (Grand Duelist ×2, Altar of Memories) |
| `unsupported_node:conditional:comparison` | 4 (Virtuoso ×3, Revna) |
| `unsupported_trigger:direction:from` | 2 (Back-Alley Bar, Stealthy Pursuer) |
| `unsupported_trigger:filter.lacksTags` | 2 (Viktor, Leader ×2) |
| `unsupported_trigger:role:any_player` | 2 (Abandoned Hall, Star Spring) |
| `targeting_effect:ready:determiner:self` | 2 (Fiora, Worthy ×2) |
| `unsupported_node:optional:move` | 2 (Vex, Mocking ×2) |
| les six restants | un motif chacun (`ordinal:filtered_subject`, `restriction:designation`, `condition`, `cost_gated:optional:banish`, `cost_gated:optional:composite`, `modifier:determiner:self`) |

**`ordinal:filtered_subject` avait ZÉRO occupant et en a UN** — `Wraith of Echoes` (ogn-118-298),
exactement ce que la task-75 avait prévu en posant ce garde après `filter()`. Le refus était écrit
pour un jour qui est arrivé.

### La liste jouable — `RiftboundPlayableCardsTest`

**131 → 138** (plateau vide) et **144 → 151** (une unité au Battlefield), **l'écart reste 13** : un
sujet de déclenchement ne cible rien, donc les sept entrantes entrent des deux côtés.

| Entrante | Ce que la tranche a lu |
|---|---|
| `unl-085-219` (Sumpworks Map) | `role: opponent` — T1 |
| `ogn-091-298`, `ogn-103-298`, `unl-109-219` | `matches_filter` qui redit le sujet |
| `ogn-139-298` | `excludes: {role: self}` |
| `unl-068-219`, `unl-129-219` | `excludes` **et** `filter.controller` |

**La somme close du `you may` monte de 47 à 49** — deux écoutantes de plus retombent sur leur
`optional:move`, la **quatorzième** montée de ce compteur et la seconde due au sujet.

### Le cadrage de la task-25 avait RAISON, et il a fallu la 80 pour le voir

`test_the_four_became_mighty_listeners_are_refused_again` affirmait que les quatre écoutantes de
`became_mighty` butaient sur `role:none` **et non** sur ce que la task-25 avait prédit
(`cost_gated`, un `exhaust:self`). `role:none` ayant cessé d'être un refus, elles butent désormais
**exactement** là : `cost_gated:optional:exhaust` pour les deux `Grand Duelist`,
`targeting_effect:ready:determiner:self` pour les deux `Fiora, Worthy`. La leçon vaut dans les deux
sens — **un refus nomme la marche du dessus, jamais la seule qui reste.**

<a id="cpu-80"></a>
### Remesures CPU contre CPU — `riftbound:game:measure`, 30 parties, graines 1..30

**Le cadrage attendait « identique graine par graine » sur la paire de référence, et c'est FAUX** :
`Lux Proving Grounds` joue **trois** `Ravenbloom Student` (ogn-103-298), une des sept entrantes.
Le relevé est publié tel quel.

| Paire | Passage | Victoires | Pas | Cartes jouées | Résolutions | Burn Out |
|---|---|---|---|---|---|---|
| Lux PG / Garen PG | avant | 24-6 | 12 645 | 539 | 351 | 0 |
| Lux PG / Garen PG | **après** | **24-6** | **13 230** | **600** | **390** | 0 |
| Lux Infinite Combo / Garen PG | avant | 0-30 | 10 676 | 367 | 268 | 3 |
| Lux Infinite Combo / Garen PG | **après** | **0-30** | **11 388** | **432** | **355** | 2 |

**Aucune issue ne bouge sur les deux paires** — 24-6 et 0-30 des deux côtés —, et ce qui bouge est
ce que le moteur **fait** : +585 pas et +39 résolutions sur la première, +712 et +87 sur la seconde.
`modifier:might:increase:this_turn` passe de 19 à **57** sur la paire de référence, ce qui est
`Ravenbloom Student` qui part enfin. **Aucune partie ne gèle** : 30/30 terminées partout, ce qui est
le garde que la T1 demandait (un déclenchement parti sur l'événement de l'adversaire est un pas sur
**son** tour, et `pendingTriggers` le porte).

<a id="le-plafond-de-la-383-3-d"></a>
### Le plafond de la 383.3.d a gagné un occupant, et il a fallu le lever

**La paire de référence a levé un `LogicException` dès les dix premières graines** :
`RiftboundOrderTriggersActions::MAX_ORDERED` valait **3**, et trois `Ravenbloom Student` en jeu
produisent **quatre** déclenchements simultanés d'un même siège. Son docblock nommait ce jour depuis
la task-40 ; il est arrivé.

Le plafond monte à **4**, et le compte des lots réellement produits est mesuré sur
`session_decisions` (les quatre runs ci-dessus, 120 parties) :

| Capacités dans le lot | Ordres offerts | Lignes |
|---|---|---|
| 2 | 2 | 112 |
| 3 | 6 | 19 |
| **4** | **24** | **1** |

**Le plafond de 3 était déjà saturé** (19 lots de trois), ce que personne n'avait mesuré : la
task-80 n'a pas créé le problème, elle l'a fait franchir. **Un cinquième ne fera pas monter ce
chiffre** — 5! vaut 120 entrées — et demandera le geste **incrémental**, qui est un chantier de
front autant que de moteur (`src/Plugin/Riftbound/.agent/plateau.md#ordonner-des-declenchements`).

<a id="le-scenario-e2e"></a>
### Un scénario e2e a dû être RE-DÉRIVÉ, et c'est la contrepartie de « rien n'est fabriqué »

`make db-e2e` est rouge après la T2, sur **un seul** des huit scénarios : `attaque-cible`, qui
attend une cible de **capacité** (355.5.b) posée pendant un Combat. Le motif est mesuré :
`Lux Proving Grounds` y tient le siège CPU et joue **trois** `Ravenbloom Student`, donc il joue une
autre partie dès le troisième tour et **n'amène plus aucune unité** au Battlefield du Corsair — au
point du checkpoint, `battlefields[0].units` ne porte plus que les deux unités du siège humain.

**Un scénario est un REJEU de gestes** (`StagedScenario` `#rien-nest-fabrique`), donc un moteur qui
change ce que le CPU fait le périme. Il se répare en **re-dérivant**, jamais en fabriquant un
plateau, et la recette est celle que `session-attack-target.spec.js` publiait déjà depuis la
task-40 : trente parties CPU vs CPU sur la même paire dans le même ordre, `session_decisions`
interrogée pour le seul choix de cible d'une **capacité** du siège 0, et la graine retenue est la
plus courte des cinq qui la posent.

| | avant (task-56) | après (task-80) |
|---|---|---|
| graine | 15 | **4** |
| pas montés | 158 | **369** |
| gestes du siège 0 | 8 `chain:pass_priority`/`showdown:pass_focus` retirés | **19** retirés |
| candidates de l'attente | 2 | **3** |

**Les sept autres scénarios ont passé la task-80 sans bouger**, et c'est ce qui borne le dégât :
seul celui-ci dépend de ce que l'**adversaire** garnit. Aucune ligne de `session-attack-target
.spec.js` n'a changé — le parcours relit la question servie plutôt que de la supposer, ce que son
propre docblock promettait ; seuls ses chiffres de docblock ont été remesurés.

## Écarts au cadrage — nommés

- **le tableau des motifs était déduit** : 49 cartes au seul obstacle et non ~55, `filter.excludes`
  à 2 et non 6, `role:none` à 21 et non 20, et une cinquième famille (`role:opponent`) non comptée ;
- **`is_stunned` et `is_buffed` sont écrits et n'ont AUCUN occupant** : le ⚖️ n°2 demandait de les
  évaluer, et le corpus les pose **uniquement** sur `permanent_killed`, où la 124.1 et la 705 les
  ont fait tomber. `Solari Shrine` et `Vanguard Helm` restent donc refusées, sous un motif plus
  précis (`:looks_back`). **Le test de la T1 que le cadrage demandait — « deux morts simultanées
  dont une seule `buffed` » — n'a donc aucun occupant réel** et a été écrit sur `filter.controller`
  (deux morts, un seul contrôleur) plus un test de `is_token` sur `card_played` ;
- **`is_at_my_battlefield`** (3 nœuds) n'était pas au ⚖️ n°2 et reste refusé par son nom : c'est le
  « *here* » de la 359.3.f.1 écrit en prédicat, et le lire doublerait `location` ;
- **`Nine-Tailed Fox` était proposée comme carte de mesure et reste refusée** sur
  `trigger_subject_unknown: filtered/unrecorded` — un trou de grammaire, au-dessus du sujet ;
- **la paire de référence n'est PAS identique graine par graine**, et le motif est mesuré ;
- **`MAX_ORDERED` a dû monter de 3 à 4**, ce que le cadrage n'avait pas envisagé ;
- **un scénario e2e a dû être re-dérivé** (`attaque-cible`, graine 15 → 4), ce que le
  cadrage n'avait pas envisagé non plus — un rejeu de gestes se périme quand le CPU change.

## Hors périmètre — inchangé

`role:self_or_teammate` (5), `any_player`/`each_player` (2+1), la famille G de la 71, `is_mighty`
(709), `matches_filter` sur une liaison (`target_binding`), tout JS/CSS. S'y ajoutent, nommés par
cette task : **`is_at_my_battlefield`**, **les états qui tombent au changement de zone** (ce qui les
débloquerait est un instantané des attributs dans `EmittedEvent`, donc une montée de schéma), et le
**geste incrémental** de la 383.3.d au-delà de quatre déclenchements simultanés.
