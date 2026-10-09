# Task 112 — le Power UNIVERSEL ajouté au pool (163.2.b) : « *[Add] [A]* », et le producteur que `RunePocket::$anyPower` attend

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS. **Un schéma de partie monte, 1.46** : le Rune Pool d'un joueur
peut porter un Power qu'aucun domaine ne nomme, et un payload 1.45 ne le pouvait pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_effect:add_resource:power_without_domain` — **la famille de tête du backlog** : 10 au
premier refus, 9 à obstacle unique, 1 partagée. Quatre textes :

| Carte | Le texte | Ce qu'elle ajoute |
|---|---|---|
| `Daughter of the Void` (ogn-247-298, ogn-299-298, -star) | `[Exhaust]: [Reaction] — [Add] [A]. Use only to play spells.` | un Power universel **fléché** (377.2.b, task-104) |
| `Fire Below the Mountain` (sfd-189-221, sfd-244-221) | `[Exhaust]: [Reaction] — [Add] [A]. Use only to play gear or use gear abilities.` | idem, une autre borne |
| `Gold` (sfd-t03, unl-t05, deux tokens) | `Kill this, [Exhaust]: [Reaction] — [Add] [A].` | un Power universel libre |
| `Jhin, Murderous Artist` (unl-022-219, -a) | `When I move, [Add] [1][A].` | une Energy ET un Power universel, par une DÉCLENCHÉE |

```
163.2.b. Universal Power … may be spent as Power of any Domain.
```

**Le refus est nommé au compilateur et la moitié du chemin est écrite** :
`RiftboundEffectCompiler.php:2542-2548` (« *le Power Universal … n'a aucune source dans ce moteur —
`PaymentSolver` l'écarte de ses sources plutôt que de le mal filtrer* ») et `:7474` pour l'effet ;
`AddAbility.php:109-115` rend déjà `'universal'` comme clef de domaine d'un `[Add]` sans domaine ;
**`RunePocket::$anyPower` est écrit depuis la task-104 et « *n'a AUCUN producteur* »**
(`RunePocket.php:26`) — cinq des dix cartes flèchent leur Power, donc la poche est prête et
attend ce que cette task produit. La 104 l'a mesuré et nommé : « *cinq cartes, dont trois flèchent
leur Power* » (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees`).

**Ce que le Power universel N'EST PAS**, et la task-102 l'a tranché : le `[A]` d'un COÛT
(135.2.e.5, « *by Power of any Domain* ») est `CardCost::$anyPower`, lu et payé depuis la 102
(`PlayCard::payAnyPower()` `#apres-le-domaine`). Celui-ci est le `[A]` d'une RESSOURCE — la
163.2.b —, l'autre moitié du même symbole, et les deux ne se rencontrent qu'au paiement.

## Ce qui existe, `fichier:ligne`

- `Game/Player.php:36` — `$powerPool` par domaine, `powerAvailable(domainId)` :109, `powerPool()`
  :115, `pockets()` :153 ; `Game/RunePocket.php:39,60,109,128` — `$anyPower`, sérialisé, sans
  producteur ;
- `Game/Play/PaymentSolver.php:111-121` (les répartitions d'un `anyPower` de COÛT sur les domaines)
  et `:223` (« *Power Universal … n'est donc pas filtré* » — le commentaire qui l'écarte des SOURCES) ;
- `Game/Play/CardCost.php:64,77-92,124` — « *C'est un coût, jamais une source* » ;
- `Game/Action/AddAbility.php:32,109-115`, `AddAbilities.php` — `[Add]`, la 429, les poches (104) ;
- `Service/GameSetup/RiftboundEffectCompiler.php:2530-2550` — le refus pour un coût d'activation,
  `:7474` pour l'effet `add_resource` ; `Game/Effect/ExecutableEffect.php:289` ;
- `Game/Boardgame.php:827` — `SCHEMA_VERSION = '1.45'`, et son docblock qui dit ce que chaque
  version signifie ; `.agent/database.md` — la table des versions ; `docs/adr/0063` — le modèle
  de l'ADR d'un schéma ;
- `RiftboundPaymentAction`, l'attente `pay` (`.agent/routing.md`) — `detail = {energy, power}`,
  « *les clefs de `power` sont le vocabulaire fermé des DOMAINES* ».

## Spécification — deux tranches, un commit chacune

### T1 — la ressource et le schéma

1. **⚖️ n°1 — OÙ le Power universel vit dans le pool** : **option A (recommandée)** — une clef
   `universal` dans `Player::$powerPool`, celle qu'`AddAbility::domainKey()` rend **déjà** (:115) :
   un `[Add] [A]` entre par le même chemin qu'un `[Add] [Fury]`, et `RunePocket` porte le sien
   dans `$anyPower` (écrit). **Schéma 1.46** — « *une valeur de plus dans un champ existant monte la
   version comme une clef de plus* » (ADR 0023) : un payload 1.45 signifie « *aucun Power universel
   n'a jamais été ajouté* », et la relecture d'une clef de domaine inconnue LÈVE aujourd'hui (à
   vérifier : `Player::fromArray()`). ADR 0064+1, ligne de la table de `.agent/database.md`, le
   docblock de `SCHEMA_VERSION`. **Option B** — un champ `universalPower` à côté : deux endroits
   pour une ressource que la 163.2.b range parmi les Power.
2. **La projection** : `seats[i].pool` (ou où la 166.3 sert le pool) gagne `universal` là où les
   domaines sont servis — **`.agent/routing.md` dit que les clefs de `power` sont le vocabulaire
   fermé des domaines et que « *n'importe lequel* » n'en est pas un**, mais c'est du `pay.detail`
   (le reste-à-payer) qu'il parle. Pour le POOL servi, une clef `universal` est un fait mesuré
   (« ce joueur a N Power universels ») : à servir sous son nom, jamais réparti sur un domaine. Le
   navigateur imprime, il ne traduit pas.
3. **⚖️ n°2 — l'ORDRE de dépense** : **option A (recommandée)** — le Power universel paie **en
   DERNIER**, après le Power du domaine demandé et après les poches applicables (054 pour les
   poches, task-104) : c'est la ressource la plus libre du pool, la dépenser avant un Power de
   domaine priverait le joueur d'un choix futur pour rien, et **aucune question n'est posée** —
   « une question à réponse unique ne se pose pas », la stance des poches. Le solveur
   (`PaymentSolver`) cesse d'écarter la source et la range après les domaines dans `options()` ;
   `coveredByPool()` la compte. **Option B** — laisser le contrôleur choisir (444.2.c) : une
   attente de plus sans occupant, et un siège CPU qui devrait avoir une politique pour ça.
4. **Le producteur** : `add_resource` avec `power` sans domaine compile (`:7474` tombe), et le coût
   d'activation `[A]` (`:2542`) **reste refusé par son nom** s'il n'a aucun occupant — mesurer :
   c'est la 102 (`Spinning Axe`, `anyPower` de coût) qui l'a peut-être déjà pris. Jhin :
   `[Add] [1][A]` = une Energy plus un universel dans le MÊME pas, par une déclenchée `move_completed`.
5. La 316.3 vide le pool universel avec le reste ; `AddAbility::stillInPool()` (`#lannulation-suit-
   la-ressource`) interroge la clef `universal` comme un domaine — vérifier que le prédicat n'énumère
   pas les domaines par une liste fermée qui l'exclurait.
6. Tests : un `[Add] [A]` entre au pool et paie un `[Fury]` ; il paie en dernier quand un Fury est
   là ; il paie un `anyPower` de COÛT (les deux `[A]` se rencontrent : 135.2.e.5 payé par 163.2.b) ;
   la poche fléchée de Daughter of the Void ne paie qu'un sort (104) ; Gold se tue en payant (357.2,
   `kill`) ; Jhin ajoute les deux ; relecture 1.45 → aucun universel ; `from()` d'une clef inconnue
   lève encore.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/446/657**), la somme close des dix, le backlog
   (la ligne de tête disparaît ou nomme ce qui reste) ; **deux paires CPU**, 30 parties : Lux/Garen
   (**14-16, 17 270 pas**) et une paire qui porte Daughter of the Void, Gold (un token : quelle
   carte le crée ?) ou Jhin — à mesurer sur les 37 listes ; le compte d'`add` universels résolus et
   payés. 0 gel.
8. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees` (la phrase « *[Add] [A]
   … garde `add_resource:power_without_domain`* » remplacée au présent) et la ligne « *le Power
   Universal (163.2.b) … Aucune carte du corpus n'en produit* » retirée ; `.agent/routing.md` si le
   pool servi gagne une clef ; `.agent/database.md` (1.46) ; ADR ; `make adr-index` ;
   `make measures-index`.

## Hors périmètre — nommé

- **un Power universel FLÉCHÉ vers une fenêtre** (`window: showdown`, task-104) — aucune des cinq
  cartes ne le combine, à vérifier ;
- **le rendu** : aucun pixel ne rend le pool universel, comme aucun ne rend les poches
  (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`) — la remontée existe, elle gagne une ligne ;
- **`[A]` comme coût d'activation** (`:2542`) si la 102 ne l'a pas déjà ouvert : à mesurer, cadré à
  part s'il a un occupant.


<a id="mesures"></a>
## Mesures

Toutes reproduites dans le worktree `agent-task-112` (stack `t112agent`), base `cd06180d`.

### Couverture — `make effects-coverage`

| | avant | après | écart |
|---|---|---|---|
| jouables avec effet | 77 | **77** | 0 |
| exécutables sans effet | 450 | **459** | **+9** |
| refusées | 653 | **644** | **−9** |
| dont exécutables par déclencheur inerte | 4 | 4 | 0 |

`add_resource:power_without_domain` **quitte la table des refus et la tête du backlog** : le motif
n'a plus aucun site. La famille de tête d'`unsupported_effect` est désormais `double ×5`.

<a id="la-somme-close-des-dix"></a>
### La somme close des DIX — carte par carte

Les dix que le backlog comptait au premier refus sous `add_resource:power_without_domain`
(`main 3cc7b4ce`), et ce que chacune devient. **Neuf entrent, une tombe une couche plus bas.**

| Carte | Le texte | Après |
|---|---|---|
| `ogn-247-298` Daughter of the Void | `[Exhaust]: [Reaction] — [Add] [A]. Use only to play spells.` | **entre** |
| `ogn-299-298` Daughter of the Void | idem | **entre** |
| `ogn-299-star-298` Daughter of the Void | idem | **entre** |
| `sfd-189-221` Fire Below the Mountain | `… [Add] [A]. Use only to play gear or use gear abilities.` | **entre** |
| `sfd-244-221` Fire Below the Mountain | idem | **entre** |
| `sfd-t03` Gold (token) | `Kill this, [Exhaust]: [Reaction] — [Add] [A].` | **entre** |
| `unl-t05` Gold (token) | idem | **entre** |
| `unl-022-219` Jhin, Murderous Artist | `When I move, [Add] [1][A].` | **entre** |
| `unl-022a-219` Jhin, Murderous Artist | idem | **entre** |
| `unl-049-219` Honeyfruit | `[Reaction] [Exhaust]: [Add] [A].` + un `[Level 6]` | **refusée**, `unsupported_ability: static:level:activated` |

**Le dossier n'en nommait que neuf** : `Honeyfruit` est le dixième, et c'est celui qui tombe — son
`[Level 6]` accorde une capacité **activée** (824), que la grammaire range en `static` et qu'aucun
lecteur de passive ne sait poser. Écart au cadrage, nommé.

**QUATRE cartes de plus portent un `[Add]` de Power universel et butaient déjà ailleurs** — elles
n'étaient pas dans les dix, et elles n'entrent pas :

| Carte | Le texte | Refusée sous |
|---|---|---|
| `ogn-113-298` Malzahar, Fanatic | `Kill a friendly unit or gear, [Exhaust]: [Action] — [Add] [A][A].` | `unsupported_ability: activated_cost:kill:not_self` (428 — le `kill` désigne) |
| `unl-087-219` Blue Sentinel | `When I hold, [Add] [A] at the start of your next Main Phase.` | `unsupported_ability: static:trigger_amplifier` |
| `unl-087a-219` Blue Sentinel | idem | idem |
| `sfd-117-221` Ancient Henge | `[Exhaust]: [Reaction] — Pay any amount of Energy to [Add] that much [A].` | `unsupported_node: cost_gated:sequence:resource` |

<a id="le-cout-a-etait-deja-pris"></a>
### Le `[A]` d'un COÛT — mesuré, pas supposé

Le cadrage demandait de mesurer si le refus `activated_cost:power_without_domain` (`:2542`) avait
encore un occupant. **Il n'a plus de SITE** : la task-102 lit le `[A]` d'un coût d'activation dans
`CardCost::$anyPower` (135.2.e.5.a, « *can be paid by Power of any Domain* »), donc la ligne ne peut
plus être levée. Le docblock d'`equipCostOf()` qui l'annonçait pour 4 coûts d'`[Equip]` était
**périmé** et est corrigé.

Ce qui reste est le `[A]` d'un coût de **base** de déclenchée — `cost_gated:optional:power_without_domain`
et `cost_gated:resolution:power_without_domain` — et il a **zéro occupant au premier refus**, mesuré
sur le rapport JSON. Le nom reste, sa justification change : `optionalCostOf()` ne lit pas la colonne
`anyPower` qu'`activationCost()` additionne, et c'est un **coût** et non une ressource. Hors périmètre.

### Le hors-périmètre du cadrage, vérifié

**Aucune des dix ne combine un Power universel avec une fenêtre** (`window: showdown`, task-104),
vérifié sur les artefacts : les cinq `useRestriction` du corpus qui flèchent un universel portent
`{action: play, cardTypeIds: [spell]}` (Daughter ×3) ou `{play, gear}` + `{activate_ability, gear}`
(Fire Below ×2). La combinaison n'a **aucun occupant**.

<a id="cpu-112"></a>
### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

**`Lux Proving Grounds` / `Garen Proving Grounds`** — la paire de référence, **identique** :

| | référence | après |
|---|---|---|
| victoires | 14-16 | **14-16** |
| pas au total | 17 270 | **17 270** |
| terminées | 30/30 | **30/30**, 0 gel |

Elle ne porte aucune des dix, donc l'identité est le résultat attendu et elle est publiée telle
quelle.

**`Kai Sa Daughter Of The Void By Prohell` / `Ornn Fire Below The Mountain`** — la paire qui JOUE
l'entrante, et elle la joue au **pire cas** : les deux sièges ont un Power universel **fléché** dès
le tour 1, parce que les deux sources sont des **Legends** (Legend Zone dès le montage) et non des
cartes qu'il faut tirer. Mesurée avant et après sur le même worktree :

| | avant (`cd06180d`) | après | écart |
|---|---|---|---|
| victoires | 21-9 | **21-9** | **0** |
| terminées | 30/30 | **30/30** | 0 gel |
| pas au total | 16 748 | **17 757** | **+1 009** |
| résolutions | 1 085 | **1 192** | +107 |
| cartes jouées | 862 | 860 | −2 |
| taps (`add:`) | 2 954 | 2 934 | −20 |
| demi-tours (moyenne) | 23,0 | 22,8 | −0,2 |

<a id="ce-que-luniversel-fait-en-partie"></a>
### Ce que l'universel fait réellement en partie — compté dans le journal et les snapshots

Depuis `session_decisions` (les décisions acceptées de ces 30 parties) :

| Geste | Fois |
|---|---|
| `activate:p1:sfd-189-221:0:0` — le `[Add] [A]` de `Fire Below the Mountain` | **329** |
| `activate:p0:ogn-247-298:0:0` — le `[Add] [A]` de `Daughter of the Void` | **324** |
| `activate:t0:sfd-t03:0` / `activate:t1:sfd-t03:0` — le token `Gold` | **14** |
| **total des `[Add]` universels résolus** | **667** |

**Le token `Gold` paie son `kill this` 14 fois** (357.2, 428) : sa capacité était **inerte** avant
cette tranche — `RiftboundCreateTokenTest` le datait —, et elle est vivante.

Depuis les 17 787 snapshots des mêmes parties, en suivant la colonne `universal` du pool **plus** le
`anyPower` de chaque poche, siège par siège et rang par rang :

| | Fois | Symboles |
|---|---|---|
| hausses (un `[Add]` a crédité) | 667 | +667 |
| baisses attribuables à un GESTE payant | **134** | −134 |
| baisses sans aucune décision — la 316.3 vide le pool | 520 | −533 |

Les 667 hausses **recoupent exactement** les 667 activations du journal, ce qui est la vérification
croisée qui compte : deux mesures indépendantes du même fait.

**Des 134 baisses payantes, 119 portent une `activate:` et 17 une `play:`** — deux portent les deux,
d'où 136 pour 134 baisses : l'attribution lit les décisions acceptées aux rangs encadrant la baisse,
donc elle **nomme** le geste sans prétendre trancher quand deux se suivent. Le chiffre à retenir est
le total : **un universel sur cinq est réellement dépensé**, et les quatre autres expirent à la 316.3.

**Ce chiffre n'est pas un défaut, c'est la BORNE que la carte écrit** : les deux Legends flèchent leur
Power (377.2.b) — « *only to play spells* » d'un côté, « *only to play gear or use gear abilities* »
de l'autre —, donc la majorité de ce qu'elles ajoutent n'a rien à payer au moment où elle l'ajoute.
Et ce qui l'ajoute est la politique d'aveu `first_play_activate_move`, qui active **parce qu'elle
peut** (`most_runes_ready` un cran plus loin). Le score n'en bouge donc pas, et **c'est la réponse à
publier** : une ressource de plus qu'aucune politique ne sait garder pour le bon moment ne gagne pas
une partie de plus.

### Les tests, la statique

| | avant | après |
|---|---|---|
| `make test` | **3 096** (59 107 assertions) | **3 116** (59 161 assertions) |
| `make stan` | propre | propre |
| `make cs` | propre | propre |
| `make test-suites-check` | OK | OK (2 202 + 273 + 507 + 134 = 3 116) |

**Deux tests DATÉS ont rougi, et les deux annonçaient qu'ils le feraient** :

- `RiftboundActivationWindowsTest` — **sept** cartes de plus dans la liste « exécutables, mais elles
  résolvent hors des deux fenêtres » (429.2) : les trois `Daughter of the Void`, les deux `Fire Below
  the Mountain` et les deux `Gold`. Elles n'ouvrent ni la 338.1.a ni la 347.1, ce qu'elles ajoutent
  étant une ressource ;
- `RiftboundCreateTokenTest::test_the_gold_token_card_is_itself_refused_and_the_token_is_created_anyway`
  — son propre docblock écrivait « *le jour où cette activation compilera, ce test rougira — et ce
  sera la bonne nouvelle* ». Il est renommé
  `test_the_gold_token_is_created_and_its_own_card_now_compiles`, et ce qu'il tient reste l'**écart**
  entre la création (439) et ce que la carte créée sait faire : il vaut zéro.

### Le garde de frontière (ADR 0065)

`tests/Plugin/Riftbound/Game/MechanicsAndDecisionAreDecoupledTest.php` — **4 tests, 10 assertions,
vert du premier coup**, donc la frontière était déjà tenue et ce garde la constate plutôt que de la
créer. Mesuré le 2026-09-14 sur 185 fichiers de mécanique et 75 de décision :

- **une seule ligne de liste blanche** — `Action/PerformMulligan.php` → `MulliganDecision`, une
  VALEUR de décision et non une politique (117 : ce qu'un contrôleur écarte, qu'un humain produit
  autant qu'un CPU). Elle est vérifiée **dans les deux sens** : ce fichier n'a droit qu'à cette
  classe-là ;
- **aucune politique n'importe l'état** (`Boardgame`, `Player`, `Zone`, `Battlefield`,
  `CardInstance`). Les mentions qui subsistent dans `Game/Decision/` sont toutes en **docblock** —
  elles disent *qui* construit une vue, ce qui est une explication et pas une dépendance ;
- les **deux** côtés sont vérifiés peuplés, sans quoi les trois assertions passeraient sur un
  répertoire déplacé.

**Cette tranche n'a jamais eu besoin de franchir cette frontière**, et c'est dit plutôt que tu : un
Power universel est une **ressource**, donc tout ce qui bouge vit dans `Game/` et `Game/Play/`. Aucune
politique n'a gagné une ligne — ce qui explique aussi le score inchangé de la seconde paire.

## Journal des .agent

- **`.agent/moteur.md`** — une entrée `#luniversel-du-pool` sous les poches fléchées : la colonne du
  pool, l'ordre de dépense du ⚖️ n°2, l'arbitre unique des deux lecteurs (couverture et solveur),
  l'absence mesurée de **source**, la distinction avec le `[A]` d'un coût, et ce qui reste dehors par
  son nom. **La ligne « *le Power Universal … n'a aucune source … Aucune carte du corpus n'en
  produit* » du bloc « Écarté nommément » est RETIRÉE** — elle ne décrit plus ce moteur ; et la
  phrase de la task-104 sur `add_resource:power_without_domain` est remplacée au présent ;
- **`.agent/routing.md`** — une ligne `seats[i].powerPool` dans le tableau de `projection` (la
  colonne `universal` servie sous son nom, et pourquoi ce n'est pas la clef `power` d'un
  `pay.detail`), et le `power` d'une poche précisé « `universal` compris » ;
- **`.agent/database.md`** — la ligne **1.47** de la table des versions de schéma, avec ce qu'un
  payload 1.46 signifie et **pourquoi cette montée ne repose sur aucune relecture qui lève** ;
- **`.agent/plateau.md`** — une ligne sous `#rangee-runes` : la colonne est servie et **aucun pixel
  ne la rend**, avec les trois façons de se tromper en la dessinant (la ranger sous un domaine, la
  sommer aux autres, la poser à part) et le fait qu'elle se pose dès le tour 1 de toute partie qui
  joue une des deux Legends ;
- **aucune ligne de `.agent/ai.md`** : aucune politique n'a bougé, et le garde de frontière de l'ADR
  0065 le vérifie plutôt que de l'affirmer.
