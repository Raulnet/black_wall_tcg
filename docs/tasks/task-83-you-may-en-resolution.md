# Task 83 — « *you may [effet]* » EN RÉSOLUTION (383.3.a.3) : le oui/non nu, sans coût

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 10 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Un ⚖️ qui TOUCHE une décision antérieure de Raulnet (task-52),
CONFIRMÉ par Raulnet le 2026-09-06 (option A) ; deux tranchés par la règle.** Zéro JS/CSS ; **aucun schéma** attendu (l'arrêt
existe depuis la 81).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `cd61a47c`), pas déduit

`optional` est le nœud « *you may [effet]* » : **103 nœuds** au corpus, et le compilateur le refuse
**sous le nom de l'effet qu'il enveloppe** (`#optional-se-scinde`), parce qu'à la task-52 « *sur
les 32 cartes, 30 tomberaient de toute façon plus profond* ». Depuis, `move` (73), `return`,
`kill`, `ready`, `reveal` (72), `discard`, `channel`, `deal_damage`, `attach` ont un handler. Le
backlog du jour, ligne par ligne, **cartes au premier refus / seul obstacle** :

| ligne | 1er refus | seul obstacle | ce que la carte écrit |
|---|---|---|---|
| `optional:move` | 11 | 10 | « *you may move a unit at a battlefield **to its base*** » (Amateur Recital), « *you may move an enemy unit **to here*** » (Blitzcrank), « *… **to that battlefield*** » (Irresistible Faefolk), « *you may move me **there*** » (Loyal Pup), « *… to a different battlefield* » (Imposing Challenger) |
| `optional:play` | 10 | 10 | « *you may play a spell from your trash* » (Fizz, Kai'Sa), « *you may play a unit from your trash* » (Soulgorger) — **`play` en résolution (419.3), hors périmètre, reste** |
| `optional:return` | 5 | 5 | Grim Apothecary, Guardian of the Passage (« *from your trash to your hand* »), Hallowed Tomb, Whirlwind, Windsinger |
| `optional:reveal` | 6 | 4 | Double Trouble, Fate Weaver (« *you may reveal a spell from among them* »), Rek'Sai |
| `optional:discard` | 3 | 3 | Deceiver ×2 (« *you may discard 1 and exhaust me to play …* » — un `cost_gated` en vérité, à relire) |
| `optional:kill` | 3 | 3 | Disarming Rake, Noxian Demolitionist (« *you may kill a gear* »), Salvage |
| `optional:ready` | 3 | 3 | Miss Fortune Captain, Veiled Temple |
| `optional:deal_damage` / `:banish` / `:choose` / `:sequence` / `:attach` / `:channel` | 2 / 2 / 2 / 2 / 1 / 1 | idem | Akali Deadly Weapon, Baited Hook, Lightning Rush, Tideturner (« *you may choose a friendly unit … Move me to its location* »), Relentless Pursuit, Startipped Peak |

**Somme : 48 cartes au seul obstacle**, dont 10 (`play`) et 2 (`banish`) resteront refusées sur
leur effet interne, et **~36 peuvent entrer** si le oui/non se sert. C'est la ligne la plus rentable
du backlog après `replacement`, et la seule qui n'exige aucun mécanisme neuf.

```
383.3.a.3. If "you may" or "they may" appears in any later part of the Effect of a triggered
           ability, it is decided on resolution. Example: Ornn, Blacksmith … "You may reveal a gear
           from among them and draw it." … the choice is made on resolution. The ability is always
           finalized to the chain.
359.3.d.   [un sort résout ses instructions de haut en bas — le « you may » d'un sort s'y décide]
359.3.e.5. [une instruction qu'on ne peut pas exécuter est laissée tomber, la suivante s'exécute]
```

**Ce qui existe déjà pour CETTE règle** : la task-81 a écrit `SuspensionStage::ResolutionCost`
(383.3.a.3, schéma 1.37) — « *le coût qu'un "you may" demande en résolution* » — servi sous
`choice` avec `detail = {stepIndex, sourceInstanceId, cost}` et deux gestes, `rescost:pay:` /
`rescost:decline:`, **avec ZÉRO occupant au corpus** (les quatre `cost_gated` optionnels nichés
retombent sur un `play`). Le « you may » nu est **la même règle** (383.3.a.3 ne distingue pas un
« you may pay » d'un « you may move ») et **la même décision** (faire, ou sauter le pas, 359.3.e.5) —
sans reste-à-payer.

## Le ⚖️ — et pourquoi il remonte à Raulnet

**Task-52, ⚖️ n°1, tranché par Raulnet le 2026-08-31 : AUCUN dixième `AwaitingKind`.** Le oui/non
nu était alors une remontée au design (§ « REMONTÉE AU DESIGN — le dixième `AwaitingKind` : une
confirmation OUI/NON »), parce qu'aucune des neuf attentes ne le servait sans se tordre — `pay`
aurait servi `{energy: 0, power: []}`, « *on a regardé et il ne reste rien à payer* », un fait
fabriqué.

**Ce qui a changé depuis** : la 81 sert la 383.3.a.3 sous `choice` (la sixième source du genre), et
sa forme porte le coût **comme une clef**. Pour un « you may » nu, **la clef `cost` est ABSENTE** —
et l'absence est le vocabulaire de ce dépôt pour « *la question ne se pose pas* »
(`.agent/routing.md`, « *une ABSENCE et un VIDE ne disent pas la même chose* ») : il n'y a pas de
coût, donc pas de reste-à-payer à servir, ni à zéro ni autrement. Ce n'est pas le `{energy: 0}` que
la 52 refusait.

**⚖️ n°1 — option A (recommandée, CONFIRMÉE par Raulnet le 2026-09-06)** : **aucun dixième `kind`** (la décision de la 52 tient), le
« you may » nu est servi par **la même source** `choice` (383.3.a.3) que la 81, `cost` **absent**,
et les deux gestes prennent un nom qui ne mente pas pour les deux formes : `rescost:accept:
{instance}` (faire le pas, en payant ce qui est dû — rien, ou le coût de la 81) et
`rescost:decline:{instance}` — **`pay` est renommé `accept`**, daté, dans `.agent/routing.md` et
les tests de la 81 (un jour d'âge, aucun client). **Option B** : un dixième `kind` — c'est la
remontée de la 52, à rouvrir **par Raulnet seulement** ; **option C** : garder `rescost:pay:` pour
les deux — refusée, « payer » un pas gratuit est un nom faux, ce que ce dépôt refuse ailleurs.

## Mesure d'entrée (à rejouer)

Coverage **51 / 266 / 863** ; les 13 lignes `optional:*` avec leurs cartes ; pour chaque carte le
**second** obstacle (une sonde jetable qui rend `optional` transparent, couverture relue, sonde
retirée — la méthode de la 52) : c'est la somme close de cette task ; `game:measure` Lux/Garen
(référence : 24-6, 13 230 pas) et **une paire portant `Amateur Recital`, `Disarming Rake` ou
`Guardian of the Passage`** (grep dans `Resources/Decks/*.txt`).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:4012-4016` — le refus
  `optional:{inner}` ; `#optional-se-scinde` ; `optionalInnerName()` ;
- `src/Plugin/Riftbound/Game/Play/SuspensionStage.php:276` `ResolutionCost` (383.3.a.3) ;
  `src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php:67` `RESOLUTION_COST =
  'rescost'`, `:96` `outstanding()`, `:156` `verbFor()` ; `PlayCard.php:803` l'ouverture, `:874`
  `payResolutionCost()`, `:945` `declineResolutionCost()` — **décliner saute le pas** ;
- `.agent/routing.md:208` la ligne `choice (383.3.a.3)` ; `:236-243` les identifiants ;
- `src/Plugin/Riftbound/Game/Decision/OptionalCost/DeclinesOptionalCostsPolicy.php` — répond
  aussi ici (l'aveu : un CPU ne fait jamais un « you may ») ;
- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php:456` `Move`, `:863` `moveToBase()`, et la
  73 : `moveToChosenLocation()`, `StandardMove::destinationsByInstruction()` — « *to its base* »
  est la forme de `moveToBase` ; « *to here* » / « *there* » / « *to that battlefield* » sont la
  **destination DÉRIVÉE** que la 73 a nommée non écrite (« *0 carte au premier refus* » — **elles
  arrivent ici**, derrière `optional`) ;
- `docs/tasks/task-52-les-you-may.md:299-364` — la remontée au design du dixième `kind`.

## Spécification — trois tranches, un commit chacune

### T1 — le oui/non nu servi par la source de la 81 (⚖️ n°1)

1. Le compilateur **compile** `optional {effect}` en un pas marqué optionnel (`EffectStep::
   $optional`, aucun schéma : `CompiledEffect` est une fonction pure de l'artefact) quand l'effet
   interne compile ; sinon le refus garde le nom interne (`optional:play`). `execute()` s'arrête au
   rang d'un pas optionnel comme au rang d'un `cost_gated` niché, `SuspensionStage::
   ResolutionCost`, `detail` **sans `cost`** ; `rescost:accept:` / `rescost:decline:` (le
   renommage de `pay`, daté) ; `declineResolutionCost()` saute le pas ; `acceptResolutionCost()`
   exécute le pas et continue — **et pose sa cible** : « *you may kill a gear* » désigne (355.8), donc
   l'ordre est **accepter D'ABORD, désigner ENSUITE** (`Target` au rang du pas, après l'arrêt) —
   ⚖️ **n°2, tranché par la règle** : la 383.3.a.3 décide « *sur résolution* » et la 355.8 désigne
   « *à la pose* » pour une carte mais **à l'instruction** pour une résolution (359.3.d), donc la
   question « veux-tu ? » précède « lequel ? » ; poser la cible avant demanderait de désigner ce
   qu'on va peut-être refuser. **Pas de cible légale ⇒ le pas est sauté sans question**
   (359.3.e.5), et l'arrêt ne s'ouvre pas.
2. Politique CPU : `declines_optional_costs` répond (l'aveu, un CPU ne fait jamais un « you may ») ;
   `decided_by` le nomme sous `kind = choice`.
3. Coverage : les lignes `optional:*` vers zéro ou vers l'obstacle interne, somme close.

### T2 — la destination DÉRIVÉE d'un `move` (la réserve de la 73)

4. « *to its base* » → `moveToBase()` ; « *to here* » / « *there* » / « *to that battlefield* »
   (`toZone.location.reference: self` / `self_before_move` / `location_of_binding`) →
   `Boardgame::locationOf()` au rang de l'exécution, par `destinationsByInstruction()` ; « *to a
   different battlefield* » → l'arrêt `Location` de la 73 avec le filtre `is_different_location`
   (T2 de la 73, écrit ou nommé) ; `event_param` (`to_location`) refusé par son nom.
5. **Tranché par la règle** : un `move` par effet vers un Battlefield adverse **conteste** (450) et
   ouvre Showdown/Combat (451/452) **à la résolution** — le test de la 73, rejoué sur une
   destination dérivée.

### T3 — la mesure

6. Lux/Garen graine par graine (attendu : identique si aucune liste ne porte une entrante — dire) ;
   la paire de la mesure d'entrée : « you may » offerts / acceptés / déclinés (0 acceptés sous
   l'aveu), et la même sous `best_score:uniform` si une politique répond autrement (sinon le dire).
7. Documentation : ce dossier ; `.agent/routing.md` (la ligne 383.3.a.3 : `cost` absent quand il
   n'y a rien à payer, `accept`/`decline`) ; `.agent/moteur.md` (« *you may* » en résolution écrit,
   la destination dérivée de la 73 au présent) ; `docs/tasks/task-52-les-you-may.md` § remontée —
   **une note datée** : servi par la source de la 383.3.a.3 sans dixième `kind`, décision Raulnet
   du plan 10 ; `docs/tasks/task-81-*.md` — les identifiants renommés, daté ; `docs/rules-
   citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close des 48, listes de corpus, `make test` / `test-suites-check` /
`stan` / `cs` / `rules-check` / `db-e2e` / `js-test` (zéro JS : le navigateur compose `rescost:` ?
— **vérifier** : si un module JS compose `rescost:pay`, le renommage le casse et c'est une ligne de
JS, à dire avant de la faire).

## Hors périmètre — nommé

- **`play` en résolution** (419.3, `optional:play` 10 + réserve 7) ;
- **`banish`** (sans handler, 2) ;
- **un dixième `AwaitingKind`** (⚖️ n°1 B — la remontée de la 52 reste ouverte au design) ;
- « *you may discard 1 **and exhaust me** to …* » (Deceiver) — un `cost_gated` composite, la 81 ;
- tout JS/CSS.

## Livrée — 2026-09-06

Deux tranches, deux commits, plus la mesure. **⚖️ n°1 tenu** (option A, Raulnet du 2026-09-06) :
aucun dixième `AwaitingKind`, la source `choice` de la task-81 sert les **deux** formes, `cost`
ABSENTE quand rien n'est dû, `rescost:pay:` renommé `rescost:accept:`, `declines_optional_costs`
répond aux deux. **Aucun schéma ne monte.**

### ⚠️ Le ⚖️ n°2 du dossier est ÉCARTÉ PAR LA RÈGLE — le seul écart au cadrage

Le dossier tranchait « accepter D'ABORD, désigner ENSUITE ». La **355.12** dit l'inverse, en toutes
lettres, et le dossier ne la citait pas :

```
355.12. If a spell specifies that a player *may* perform a Game Action on some number of Game
        Objects, then all choices are considered targeted and chosen independently of the
        decision to perform the Game Action.
```

Les cibles d'un « *you may kill a gear* » sont donc choisies **à la finalisation** avec toutes les
autres (355.5, 355.8), et seul le oui/non se déplace en résolution (383.3.a.3). Le pas garde son
RANG — donc sa cible, sa liaison (359.3.e.14) et son entrée dans `targetRequirements()` —, ce qui
est aussi ce qui rend la tranche **sans schéma** : l'ordre du dossier aurait demandé un arrêt
`Target` en pleine RÉSOLUTION, c'est-à-dire une neuvième valeur de `SuspensionStage`
(`onAPendingItem()` répond depuis le `stage` seul et ne peut pas dire deux choses), donc un schéma
1.39 que la task n'attendait pas.

**Conséquence assumée, écrite dans `.agent/moteur.md`** : une carte dont l'unique « you may » n'a
aucune cible légale reste **injouable** (355.8). Le moteur offre moins que la règle, jamais plus —
la direction sûre, et celle que la 355.8 écrit littéralement.

### Ce que la T2 a livré de la réserve de la task-73

Deux des quatre familles de destination dérivée, et **seulement** celles que le moteur peut lire
sans donnée neuve : « *to here* » (359.3.f.1, la Location de la SOURCE, relue à l'exécution) et
« *to base* » sur une cible **amie** (740.1.a, une seule lecture de « base »). Les quatre autres
gardent leur refus par leur nom — `ref:target_binding`, `ref:location_of_binding`,
`ref:location_of_event_param`, `ref:event_param`, `ref:self_before_move`, et le filtre
`is_different_location`.

<a id="mesures"></a>
## Mesures

### Couverture — avant, après T1, après T2

`make effects-coverage`, corpus entier (1 180 cartes) :

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`a5651e58`) | 53 | 301 | 826 |
| après **T1** | 54 | 305 | 821 |
| après **T2** | **54** | **308** | **818** |

**HUIT cartes entrent**, somme close et nommée :

| carte | ce qui la retenait | tranche |
|---|---|---|
| `Salvage` (ogn-224-298) — *jouable avec effet* | `optional:kill` | T1 |
| `Disarming Rake` (sfd-032-221) | `optional:kill` | T1 |
| `Buhru Captain` (sfd-091-221) | `optional:draw` | T1 |
| `Grim Apothecary` (unl-021-219) | `optional:return` | T1 |
| `Amateur Recital` (unl-207-219) | `optional:move` | T1 |
| `The Syren` (ogn-184-298) | `move:to:base:owner:controller` — **aucun « you may »** | T2 |
| `Blitzcrank, Impassive` (ogn-067-298) | `optional:move` puis `move:to:battlefield:ref:self` | T2 |
| `Reaver's Row` (ogn-285-298) | les DEUX mécaniques à la fois | T2 |

La dernière quitte `DESIGNATION_HERE_LISTENERS` (les écoutantes de désignation **refusées**) pour
entrer dans celles qui **compilent** — 18 auditeurs au lieu de 17.

### La somme close des `optional:*` — 51 → 44, et la clef porte la FAMILLE

`unsupported_node: optional:*` comptait **51** cartes sous une seule famille. Il en compte **44**,
réparties sur **dix-huit** lignes dont la clef est désormais `{famille}:{détail}` : un `play` sans
handler est un `unsupported_effect`, une enveloppe que sa FORME refuse un `unsupported_node`.

| ligne | cartes |
|---|---|
| `unsupported_effect:optional:play` | 12 |
| `unsupported_effect:optional:move` | 4 |
| `unsupported_field:optional:reveal` | 4 |
| `targeting_effect:optional:move` | 3 |
| `unsupported_node:optional:discard:suspends` | **3** |
| `targeting_effect:optional:choose` / `:deal_damage` / `:ready` / `:return` | 2 chacune |
| `unsupported_effect:optional:banish` | 2 |
| `unsupported_effect:optional:return` / `:sequence` | 1 chacune |
| `unsupported_field:optional:attach` / `:channel` / `:return` | 1 chacune |
| `targeting_effect:optional:kill` / `:sequence` | 1 chacune |
| `unsupported_node:optional:move:suspends` | **1** |

**DEUX lignes refusent l'ENVELOPPE elle-même** (`:sequence` et `:suspends`, 4 cartes), et toutes
deux pour une raison de **structure** et non de règle : une suspension porte UN rang (schéma 1.15),
donc un « you may » qui produirait plusieurs pas ne saurait pas combien en sauter, et un « you may »
dont le pas s'arrête déjà pour sa propre question (une main 422.1.a, une case 449.1) n'a nulle part
où écrire le second arrêt.

<a id="cpu-83"></a>
### Les remesures CPU contre CPU

**Paire de référence `Lux Proving Grounds / Garen Proving Grounds`** — 30 parties, graines 1..30 :
**RIGOUREUSEMENT IDENTIQUE**, graine par graine, à la mesure de la task-86.

| | task-86 (référence courante) | après task-83 |
|---|---|---|
| Victoires | 21 / 9 | **21 / 9** |
| Demi-tours | 17 / 29 / 23.0 / σ 3.6 | **idem** |
| Pas au total | 14 919 | **14 919** |
| Cartes jouées | 767 | **767** |
| Résolutions | 438 | **438** |

Par graine : `22,27,28,28,20,21,26,25,20,17,21,19,25,25,27,19,21,29,19,24,23,19,28,28,26,19,24,23,19,19`
— le même vecteur des deux côtés. Aucune des deux listes ne porte l'une des huit entrantes, et
c'est ce que ce zéro dit.

**Seconde paire, choisie pour PORTER les entrantes** — `Best Of Ivern Rqutrecht` (1 `Disarming
Rake` + 2 en réserve, 1 `Blitzcrank, Impassive`) contre `Vex Champion Deck` (1 `Amateur
Recital`) :

| | avant (`a5651e58`) | après |
|---|---|---|
| Victoires | 14 / 16 | **15 / 15** |
| Demi-tours | 17 / 43 / 21.2 / σ 4.9 | 17 / 43 / **20.8** / σ 4.9 |
| Pas au total | 8 738 | **8 758** |
| Cartes jouées | 303 | **317** |
| Résolutions | 130 | **131** |
| `stun` | 5 | **2** |
| `gain_xp` | 84 | **79** |
| `kill` / `return` | — | **5 / 5** |

Par graine, avant :
`23,17,20,21,22,17,18,27,17,17,19,18,22,22,20,19,17,22,27,21,43,17,21,24,22,19,22,24,21,17`
après :
`23,19,20,21,22,17,18,21,17,17,19,18,17,22,20,19,17,22,27,21,43,17,21,18,22,19,22,26,21,17`
— **six graines changent** (2, 8, 13, 14, 24, 28) et une partie change de camp.

<a id="premier-occupant"></a>
### L'arrêt de la 383.3.a.3 a son PREMIER occupant en partie réelle

`session_decisions` porte **5 lignes `rescost:decline:`**, toutes `declines_optional_costs`, et
**zéro `rescost:accept:`**. C'est la première fois : la task-81 écrivait « *AUCUNE CARTE DU CORPUS
N'ATTEINT CET ARRÊT* », et le « you may » nu l'ouvre. Ce que l'aveu coûte reste mesurable dans la
même table — l'offre porte les deux réponses, donc « il n'avait pas le choix » et « il a choisi de
ne pas » se distinguent après coup.

**⚠️ ET LE `kill: 5` DE LA COLONNE « effet résolu » N'EST PAS CINQ GEARS MORTS.**
`RiftboundPlayCardAction::resolve()` écrit dans `detail.steps` les labels de **tous** les pas
compilés de l'item, pas de ceux qui se sont exécutés — l'imprécision existait déjà pour les
branches d'un `conditional` et pour une défausse suspendue, et cette task est la première à la
rendre **visible** : les cinq `kill` sont les cinq `rescost:decline` ci-dessus, donc rien n'est
mort. Ce n'est **pas** corrigé ici (hors périmètre) et c'est nommé plutôt que tu.

### Les gardes rejoués

`make test` **2 786 tests, 53 270 assertions** (2 775 avant — 11 tests neufs), `make
test-suites-check` (2 786 = 1 910 + 255 + 499 + 122), `make stan` **0 erreur, baseline
inchangée**, `make cs-check` **0 fichier**, `make rules-check` **95 tests OK**,
`make deck-remeasure` **429 valeurs, 0 écart**, `make js` **234 tests**, `make js-e2e`
**68 parcours** — aucun ne bouge, et **zéro ligne de JS/CSS écrite**.

`docs/rules-citations.md` régénéré : **25 565 → 25 641** citations, **1 340 → 1 341** règles
distinctes, et les citations vers un numéro **inexistant** restent à **115** — aucune neuve.

### Ce qui reste hors périmètre, inchangé

`play` en résolution (419.3, `optional:play` 12 cartes), `banish` (2), un dixième `AwaitingKind`
(⚖️ n°1 option B, la remontée de la task-52 reste ouverte au design), le `cost_gated` composite de
`Deceiver`, les quatre familles de destination LIÉE et le filtre `is_different_location`, le compteur
`detail.steps` ci-dessus, et tout JS/CSS.

## Journal des .agent

- `.agent/moteur.md` — `#le-cout-en-resolution` réécrit au présent : une question, deux formes, la
  clef `cost` qui les sépare, `accept`/`decline`, la 355.12 et la conséquence assumée de la 355.8,
  et les refus nommés. La section perd sa phrase « aucune carte du corpus n'atteint cet arrêt »,
  qui a cessé d'être vraie.
- `.agent/routing.md` — la ligne `choice (383.3.a.3)` du tableau `awaiting.detail` (forme servie,
  `cost` absente pour un « you may » nu), la liste des identifiants composés, et le paragraphe des
  quatre entrées d'offre sans `instanceId`.
- `docs/tasks/task-52-les-you-may.md` et `docs/tasks/task-81-les-couts-en-resolution.md` — deux
  notes datées : la remontée du dixième `kind` est servie sans dixième `kind`, et les identifiants
  de la 81 sont renommés.
