# Task 140 — un sort REMISE son propre coût sous condition (356.4.a, 359.3.f.4, 390.4) : « *This costs [2] less if you control a Mech* », « *reduced by the highest Might among units you control* », « *your non-token units cost [1] more this turn* » — cinq cartes, aucun schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **REPRISE dans le plan 23 le 2026-09-22** ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : ses cartes `Sky Splitter` (`ogn-014`) et `Find Your Center` (`ogn-047`) sont dans la première tranche d'OGN, donc elle passe **après la 143** (`ogn-002`) et **avant la 144** (`ogn-018`). Le cadrage ne change pas d'un mot ; sa mesure publie en plus **la couverture par Set** (ADR 0074 §4).

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS, **aucun
schéma** : un coût se CALCULE au site unique (356, `CostResolver::totalFor()`) et rien ne s'y
stocke — « *une remise n'a aucune durée et n'expire à aucune 317.2.c* » (`#le-total-cost`) ; la
seule exception, un surcoût « *this turn* », est la fenêtre que la 86 porte déjà.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6f1ceff3`, 2026-09-16)

`unsupported_node:cost_modifier` — **5 cartes à obstacle unique** : le nœud est écrit dans une
CAPACITÉ (un `static` ou un `triggered`) et non dans un `cost_modifier` de passive, donc le
compilateur le refuse par sa forme sans lire son contenu.

| Carte | Le texte | Le nœud | Ce qu'il faut lire |
|---|---|---|---|
| `Production Surge` (sfd-076-221, sort) | *This costs [2] less if you control a Mech.* | `conditional {existence: Mech} → cost_modifier {appliesTo: own_play_cost, −2 energy}` | une EXISTENCE par tag (84, 113) sur « *the card being played* » (356.4.a) |
| `Find Your Center` (ogn-047-298, sort) | *If an opponent's score is within 3 points of the Victory Score, this costs [2] less.* | `conditional {comparison: points} → cost_modifier {own_play_cost, −2}` | une comparaison sur les POINTS d'un joueur (469, `Player::points()`, le Victory Score du mode) — un `BoardPredicate` de plus, la forme de `PlayerXpAtLeast` (64) |
| `Sky Splitter` (ogn-014-298, sort) | *This spell's Energy cost is reduced by the highest Might among units you control.* | `cost_modifier {own_play_cost, amount: stat_ref might, of: each friendly unit, aggregation: highest}` | un montant DÉRIVÉ d'une Might (101, `DerivedAmount`) — lu au site du COÛT, hors du point fixe de la 476 |
| `Vaults of Helia` (unl-219-219, Battlefield) | *When you hold here, your non-token units cost [1] more to play this turn.* | `triggered {held} → cost_modifier {matching_play_cost, filter: friendly unit non-token, +1, direction: increase, duration: this_turn}` | un SURCOÛT posé par un déclenchement pour le tour = la passive retardée `each` de la 86 (390.4, `DelayedWindow::ThisTurn`), lue par `CostResolver` `#la-remise-dune-fenetre` |
| `Undying Loyalty` (unl-168-219, sort) | *This costs [2] less if you choose a Bird, Cat, Dog, or Poro.* | `conditional {le CHOIX de la cible}` | **refusée par son nom** : la remise dépend d'une cible que la 355.5 choisit à la FINALISATION, après le Total Cost (356) — la 358.2 fait remonter un prix, jamais descendre après coup |

`CostModifierShape` refuse déjà par leur nom deux de ces formes, et ses docblocks disent ce qui
manque : `duration` (« *un surcoût `this turn` est un ActiveEffect de coût, une NATURE de plus que
rien ne stocke aujourd'hui (`Vaults of Helia`)* », `:271-274`) — **faux depuis la 86** : la
fenêtre retardée existe et `delayedModifierOf()` (`:140-160`) lit déjà une remise de fenêtre ; et
`amount:stat_ref` (« *demanderait au résolveur de coût de lire le résolveur de couches pendant un
calcul de coût — la dépendance de la 478* », `:342`) — **à relire** : la 478 borne une PASSIVE
dans le point fixe, or un coût se calcule à l'annonce (356), hors du fixe, et `UnitMight::of()`
s'y lit comme `RiftboundActivationDiscount` le fait depuis la 106 pour `Hextech Gauntlets`
(`#la-remise-imprimee-sur-une-activation` — « *une remise peut se lire sur la CIBLE* »).

## Ce qui existe, `fichier:ligne`

- `Game/Play/CostResolver.php` (`totalFor()` — 356.2 → 356.3 → 356.4 → 356.6, les deux sources de
  la 356.4.a : « *the card being played* » lue depuis la MAIN et « *any other card or effect* » sur
  les deux Boards ; `:72,403` `#la-remise-dune-fenetre`) ; `CostModifier` `#derive-jamais-stocke`
  (131.4) ; `Service/GameSetup/CostModifierShape.php:49` (`READ_SCOPES = own_play_cost,
  matching_play_cost`), `:140-160` (`delayedModifierOf()`), `:265-280` (les refus `step_condition`,
  `duration`, `appliesToOrdinal`), `:335-350` (le refus `amount:stat_ref`) ; `#un-seul-namer` ;
- `Service/GameSetup/RiftboundActivationDiscount.php` (106 — une remise chiffrée sur la cible,
  AVANT le Total Cost) ; `ActivationDiscountShape` ; `DerivedAmount` (101, `ofBoundStat()` 121) ;
  `UnitMight::of()` ;
- les prédicats : `ExistenceConditionShape` `#trois-appelants` (84 — « *un modificateur de coût*
  » est le troisième appelant), `BoardPopulation` (le tag, 113), `PlayerXpAtLeast` / `PlayerXpBelow`
  (64 — une ressource du JOUEUR lue par un `BoardPredicate`), `Player::points()`,
  `GameMode::victoryScore()` (469) ;
- la fenêtre : `Boardgame::$delayedAbilities` (1.38), `DelayedWindow::ThisTurn` (317.2.c),
  `DelayedInstruction::$applies` (« *the next spell you play this turn* »), `Boardgame::expireDelayedAbilities()` ;
  `GameEvent::Held` (469.2) ;
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`, `#la-remise-imprimee-sur-une-activation`, `#une-capacite-retardee`.

## Spécification — deux tranches, un commit chacune

### T1 — les deux lectures

1. **⚖️ n°1 — « *This costs X less if …* » sur la carte JOUÉE entre par la source « the card being
   played » de la 356.4.a, avec une condition et un montant dérivé** : **option A** — le
   compilateur lit un `cost_modifier {appliesTo: own_play_cost}` niché dans une capacité `static`
   (ou sous un `conditional`) de la carte jouée comme un `CostModifier` conditionné : la condition
   par les lecteurs de la 84 (`ExistenceConditionShape`, troisième appelant — Production Surge), ou
   un `BoardPredicate` de plus pour les POINTS (`PlayerPointsWithin(seat, victoryScore, delta)`, la
   forme de `PlayerXpAtLeast` — Find Your Center, 469), relue au site unique à chaque calcul (offre,
   paiement, `pay.detail`) ; le montant par `DerivedAmount` (101 — `stat_ref might, aggregation:
   highest` sur les unités amies, lu par `UnitMight::of()` au site du COÛT, comme la 106 lit la
   cible : la 478 ne s'applique pas hors du point fixe, et le docblock `:342` est réécrit au
   présent), borné par la 356.6. **Une remise qui dépend d'une CIBLE** (Undying Loyalty) reste
   refusée par son nom (`cost_modifier:condition:target_choice`) : la 355.5 choisit après la 356.
   **Option B** — un `CostModifier` sans condition ni dérivation : les trois cartes resteraient
   dehors pour deux lecteurs qui existent.
2. **⚖️ n°2 — un SURCOÛT « *this turn* » posé par un déclenchement est la passive retardée de la
   86** : **option A** — `cost_modifier {direction: increase, duration: this_turn}` dans l'effet
   d'une déclenchée compile en une entrée `delayedAbilities` `each` / `ThisTurn` (390.4, schéma
   1.38 déjà porté — **aucun schéma**) dont la recette est le nœud, lue par
   `delayedModifierOf()` avec `appliesTo: matching_play_cost` et son filtre (« *your non-token
   units* » — `controller: friendly`, `lacksNamedConditions: is_token`, 179) ; le refus `duration`
   `:271` tombe pour cette forme et son docblock est réécrit (« *une NATURE de plus que rien ne
   stocke* » — faux depuis la 86). **Option B** — un `ActiveEffect` de coût : une couche de la 477
   pour ce qui n'est pas une Might, et la 86 a déjà tranché « la remise ne se consomme que sur le
   chemin qui paie ».
3. Tests : Production Surge coûte 2 de moins avec un Mech contrôlé (token synthétique de la 123
   compris), le prix normal sans, et remonte si le Mech meurt entre l'offre et le paiement
   (358.2) ; Find Your Center — remise quand l'adversaire est à ≤ 3 points du Victory Score, pas
   au-delà ; Sky Splitter — coût imprimé moins la plus haute Might amie (couches comprises, 477),
   plancher 356.6, aucune unité = coût plein ; Vaults of Helia — après un hold, les unités
   non-token du siège coûtent 1 de plus ce tour, un token non, l'adversaire non, plus rien au tour
   suivant ; l'offre et le paiement rendent le même nombre (`#jamais-deux-listes`).

### T2 — la mesure

4. `make effects-coverage` avant/après (relire l'état réel de `main` — **108/553/519** au cadrage),
   la somme close des cinq, le backlog ; **deux paires CPU**, 30 parties, graines 1..30,
   `php -d memory_limit=4G` : Lux/Garen (**11-19, 18 369 pas**) et une paire qui porte Production
   Surge, Sky Splitter ou Vaults of Helia ; 0 gel ; le compte de remises appliquées et de
   surcoûts posés. **`make db-e2e` dans la batterie.**
5. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost` (la source « card being played »
   gagne une condition et un montant dérivé, au présent) et `#une-capacite-retardee` (le surcoût) ;
   `CostModifierShape` `:271`, `:342` réécrits ; `make measures-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **Undying Loyalty** (une remise conditionnée par le CHOIX de la cible, 355.5 après 356) ;
- **`static:cost_modifier:condition:existence`** (Keeper of Law, 118 — un « *with exactly two units
  there* » que la GRAMMAIRE perd) et `cost_modifier:countedBy:*` (2 chacun) — refusés par leur nom ;
- **une politique CPU** — ADR 0065.

## Livrée

<a id="livree"></a>

**Livrée le 2026-09-23**, en deux tranches, sur la branche `worktree-agent-task-140` (base
`76d5dde8`, c'est-à-dire la task-146 mergée). Les deux ⚖️ sont tranchés en **option A**, comme
Raulnet l'avait confirmé d'avance.

**T1 — les deux lectures.**

- **⚖️ n°1 A** — un `cost_modifier {appliesTo: own_play_cost}` écrit à la RACINE d'un sort, nu ou
  sous un `conditional` sans `else`, est lu par `CostModifierShape::ownCostOf()` — le lecteur des
  passives de coût, donc la même condition, le même montant et les mêmes refus — puis **retiré** de
  ce qui résout (`RiftboundEffectCompiler` `#la-remise-de-la-carte-jouee`) : rien ne s'exécute à la
  résolution, la phrase change ce que la carte coûte à l'étape 3 (356). `PrintedCharacteristics::
  costModifiers()` la rend au site unique par la source « *the card being played* » (356.4.a). Les
  lectures : une EXISTENCE par tag (`Production Surge`, token synthétique de la 123 compris) ; les
  POINTS d'en face contre le Victory Score (`Find Your Center`) par `NearVictoryShape`, extrait du
  compilateur — le prédicat `OpponentIsNearVictory` existait déjà, donc **aucun `PlayerPointsWithin`
  n'est écrit** (écart nommé plus bas) ; un montant DÉRIVÉ, `DerivedAmount::ofHighestStat()` — la
  plus haute Might amie, lue par `UnitMight` au site du coût (`CostResolver` `#la-plus-haute-might`),
  hors du point fixe de la 476 (`Sky Splitter`). Refus sous `unsupported_node: cost_modifier:*`.
- **⚖️ n°2 A** — `cost_modifier {matching_play_cost, duration: this_turn}` dans l'effet d'une
  déclenchée est RÉÉCRIT en l'inscription `delayed` qu'il décrit (`each`, `ThisTurn`, la population
  de son filtre), donc la passive retardée de la 86 le porte et `delayedModifierOf()` le lit
  (`Vaults of Helia`). « *non-token* » passe par `DelayedInstruction::$excludesTokens` (185.2.a). Le
  refus `static:cost_modifier:duration` reste pour une durée écrite sur une PASSIVE, et son docblock
  est réécrit au présent ; celui du montant `stat_ref` aussi.
- **`Undying Loyalty` est refusée par son nom** — mais pas celui du cadrage (écart n°1 plus bas).

**Le défaut que le test « l'offre et le paiement rendent le même nombre » a trouvé** : `finish()`
passait à `PlayCard::complete()` le Total Cost que l'offre publie, et `complete()` le rechiffre au
site unique — **chaque remise et chaque surcoût s'appliquait deux fois au paiement**. Mesuré avant
correction : `Production Surge` offerte à 2 Energy, payée 0. `RiftboundPlayableCard` porte désormais
l'ENTRÉE du calcul (`$baseCost`, l'imprimé ou le coût alternatif de la 829.1.c.1) et le coût
additionnel OBLIGATOIRE qu'elle ne porte pas (`#lentree-du-calcul`). Écart n°2 plus bas.

**T2 — la mesure**, ci-dessous.

## Mesures

<a id="mesures"></a>

<a id="couverture-140"></a>
### La couverture — `make effects-coverage`, avant et après

**L'état réel de `main` au départ est celui de la 143, pas celui du cadrage** (108/553/519 au
2026-09-16) : il a été relu, et c'est lui qui sert d'avant.

| | avant (`76d5dde8`) | après | écart |
|---|---|---|---|
| jouables avec effet | 112 | **116** | **+4** |
| exécutables sans effet | 570 | **571** | **+1** |
| **refusées** | **498** | **493** | **−5** |
| déclencheurs neutralisés | 4 | 4 | 0 |
| `unsupported_node` (famille) | 126 | **121** | −5 |

<a id="couverture-par-set-140"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| OGN Origins | 353 | 42 → **44** | 174 | 137 | **135** |
| SFD Spiritforged | 287 | 22 → **24** | 149 | 116 | **114** |
| UNL Unleashed | 288 | 21 | 135 → **136** | 132 | **131** |
| VEN Vendetta | 228 | 18 | 97 | 113 | **113** |

**Les deux cartes d'OGN que la pile désignait entrent** (`Sky Splitter` ogn-014, `Find Your
Center` ogn-047) ; SFD gagne `Production Surge` et une **compagne de motif** (ADR 0074 §3), UNL
gagne `Vaults of Helia`. VEN ne bouge pas : `Shock Blast` change de nom sans entrer.

<a id="somme-close-140"></a>
### La somme close — les cinq du cadrage, et trois compagnes de motif

Le motif du cadrage (`unsupported_node:cost_modifier`, **5 cartes au plafond** du backlog avant)
**disparaît en entier**. ADR 0074 §3 fait entrer dans la même task les cartes d'autres Sets dont le
MÊME nœud — un `cost_modifier {own_play_cost}` sous un `conditional` à la racine d'un sort — butait
avant lui sur sa condition : elles sont lues par le même lecteur, et trois le sont.

| Carte | Set | Avant | Après |
|---|---|---|---|
| `Production Surge` | SFD | `unsupported_node: cost_modifier` | **jouable avec effet** |
| `Find Your Center` | OGN | `unsupported_node: cost_modifier` | **jouable avec effet** |
| `Sky Splitter` | OGN | `unsupported_node: cost_modifier` | **jouable avec effet** |
| `Vaults of Helia` | UNL | `unsupported_node: cost_modifier` | **exécutable sans effet** (un Battlefield) |
| `Undying Loyalty` | UNL | `unsupported_node: cost_modifier` | refusée — `cost_modifier:condition:unrecorded` |
| `Drag Under` (compagne) | SFD | `conditional:named:was_played_from_hand` | **jouable avec effet** |
| `Spoils of War` (compagne) | OGN | `conditional:event_occurred:permanent_killed` | refusée — `cost_modifier:condition:event_occurred` |
| `Shock Blast` (compagne) | VEN | `conditional:existence:filter:no_type` | refusée — `cost_modifier:condition:existence:filter:no_type` |

**Somme : 5 entrantes** (4 jouables avec effet + 1 exécutable sans effet) — exactement le −5 des
refusées. Au backlog, `unsupported_node:cost_modifier` (5) cède la place à trois lignes d'UNE
carte chacune, toutes au plafond d'un seul obstacle.

<a id="ecart-au-cadrage-140"></a>
### ⚠️ Les écarts au cadrage, nommés

1. **`Undying Loyalty` n'est pas refusée sous `cost_modifier:condition:target_choice`**, et ce
   n'est pas un choix : **la grammaire a perdu la clause** « *if you choose a Bird, Cat, Dog, or
   Poro* » sans diagnostic. L'artefact porte un `cost_modifier` NU à montant constant — le même
   nœud qu'une remise inconditionnelle. Refuser sous `target_choice` nommerait une cause que le
   compilateur ne voit pas ; il la refuse donc sous ce qu'il VOIT, `cost_modifier:condition:unrecorded`
   (une carte qui se remiserait toujours imprimerait un coût plus bas), et le docblock
   (`CostModifierShape` `#la-condition-perdue`) dit que la condition réelle, un choix de cible que
   la 355.5 fait après la 356, resterait refusée le jour où la grammaire l'écrirait. Ce qui la
   débloquerait est la **GRAMMAIRE**.
2. **Le prédicat de POINTS existait déjà** : `OpponentIsNearVictory` lit « *within N points of the
   Victory Score* » pour le `conditional` d'effet. Aucun `PlayerPointsWithin` n'est écrit — le
   lecteur est EXTRAIT du compilateur (`NearVictoryShape` `#deux-appelants`) pour que la remise et
   l'effet ne lisent pas la même phrase deux fois. Son docblock nommait `Vengeful Spirit` pour
   ogn-047-298 : c'est `Find Your Center`, corrigé.
3. **Le paiement appliquait chaque remise DEUX FOIS**, défaut antérieur à cette task (depuis que
   l'offre publie un TOTAL, task-59) et que seul le test « l'offre et le paiement rendent le même
   nombre » du cadrage a montré : `Production Surge` offerte 2, payée 0. Corrigé ici
   (`RiftboundPlayableCard` `#lentree-du-calcul`) parce que le cadrage exige ce test. **Il déplace
   la paire de référence d'UN pas** (ci-dessous) : c'est l'effet mesuré de la correction, pas une
   régression.
4. **Trois compagnes entrent dans le périmètre** (ADR 0074 §3), et une seule entre au moteur
   (`Drag Under`, dont l'origine se lisait déjà sur une passive).

<a id="cpu-140"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=prod`

```bash
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Rumble Champion Deck" --deck2="Garen Proving Grounds" --runs=30
```

Les deux AVANT sont **rejoués** sur le code de `76d5dde8`, pas recopiés.

| | Lux / Garen avant | Lux / Garen **après** | Rumble / Garen avant | Rumble / Garen **après** |
|---|---|---|---|---|
| Victoires | 10 / 20 | **10 / 20** | 5 / 25 | **6 / 24** |
| Pas au total | 18 621 | **18 622** | 15 524 | **15 682** |
| Demi-tours (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | **17 / 33 / 22.1 / 4.0** | 17 / 25 / 20.4 / 2.7 | **17 / 25 / 20.0 / 2.4** |
| Cartes jouées | 1 078 | **1 078** | 777 | **820** |
| Taps (`add:`) | 4 640 | **4 641** | 3 164 | **3 279** |
| Terminées | 30/30 | **30/30** | 30/30 | **30/30** |
| Gels | 0 | **0** | 0 | **0** |

**LA PAIRE DE RÉFÉRENCE BOUGE D'UN PAS, sur la graine 17 seule, et c'est la correction du
paiement** (écart n°3) : `Falling Comet` (ogn-085-298, 5 Energy) y est offerte à **4** par une remise
de la 356.4, et le paiement la rechiffrait à **3** — une Energy restait dans le pool. Après, elle se
paie 4, et le siège tape **une rune de plus** au pas suivant (879 → 880 états). Aucune issue ne
change, aucune demi-tour non plus. **`Rumble / Garen` est la paire qui porte une entrante**
(`Rumble Champion Deck` joue trois `Production Surge`, la seule des cinq qu'une liste du corpus
porte) ; 23 graines sur 30 changent, dont trois d'issue.

<a id="remises-et-surcouts-140"></a>
### Le compte de remises appliquées et de surcoûts posés

```bash
docker compose exec -T php bin/console dbal:run-sql \
  "SELECT sd.detail::jsonb->'cost'->>'energy' AS energie, count(*) FROM session_decisions sd \
   WHERE sd.session_id IN (SELECT id FROM game_sessions ORDER BY id DESC LIMIT 30) \
   AND sd.detail::jsonb->>'cardId'='sfd-076-221' AND sd.action_id LIKE 'play:%' GROUP BY 1"
```

(à lancer juste après la mesure `Rumble / Garen`, dont les 30 sessions sont alors les dernières.)

| `Production Surge` jouée | fois |
|---|---|
| au prix **remisé** (2 Energy, un Mech contrôlé) | **32** |
| au prix imprimé (4 Energy) | 3 |

**Zéro surcoût posé**, et c'est structurel plutôt qu'un hasard de graine : `Vaults of Helia` n'est
dans **aucune** des 37 listes, `Sky Splitter` et `Find Your Center` non plus. Leur lecture est
éprouvée par `SpellOwnCostTest` sur les cartes réelles du corpus, pas par une partie.

<a id="batteries-140"></a>
### Les batteries

| Commande | Verdict |
|---|---|
| `make test` | **3 572 tests, 60 750 assertions, OK** (3 PHPUnit notices, préexistantes — `RulebookVersionTest`) |
| `make test-suites-check` | somme des quatre suites = total = **3 572** |
| `make stan` | **No errors** (niveau 8) |
| `make cs` | **0 fichier sur 1 085** (quatre réalignés en T1) |
| `make rules-check` | vert **après** `make rules-index GAME=riftbound` — le recensement bouge parce que ce dossier cite des numéros ; les citations vers un numéro inexistant restent **138** |
| `make moteur-check GAME=riftbound` | OK après `make moteur-index GAME=riftbound` (138 lignes) |
| `make check-anchors` | 1 507 références, 0 cassée |
| `make measures-index` | 175 ancres résolues, 0 orpheline (l'index est celui de la carte de dissolution de la task-62 ; il ne liste pas les dossiers récents) |
| `make db-e2e` | les huit plateaux montés ; `attaque-cible` **361 → 362** pas (la correction du paiement, la même que la graine 17), les sept autres inchangés (186, 146, 19, 126, 17, 58, 140) |

## Journal des .agent

**Première task à écrire dans `src/Plugin/Riftbound/.agent/moteur/`** et non dans `.agent/moteur.md`
(ADR 0076) : la racine ne reçoit **aucune** ligne, ni Riftbound ni numéro de règle.

**`moteur/15-rune-pool-et-total-cost.md#le-total-cost`** gagne deux sections, au présent :
`#la-remise-du-sort-sur-lui-meme` — la source « *the card being played* » (356.4.a) lue aussi dans
le TEXTE d'un sort, avec une condition (existence par tag, points contre le Victory Score, origine)
et un montant dérivé (la plus haute Might amie, hors du point fixe de la 476), plus la condition
perdue d'`Undying Loyalty` — et `#lentree-et-la-sortie`, le paiement qui rechiffre depuis l'imprimé
et jamais depuis le total offert. Le renvoi aux refus nommés gagne le lien vers ce dossier.

**`moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee`** gagne
`#un-surcout-pour-le-tour` : un surcoût « *this turn* » qu'une déclenchée pose EST la passive
retardée de la 86, réécrite par le compilateur, avec la seule négation qu'une fenêtre de coût lise
(« *non-token* », 185.2.a).

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`).
