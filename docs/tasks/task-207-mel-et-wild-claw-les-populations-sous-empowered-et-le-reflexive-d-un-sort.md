# Task 207 — Mel et Wild Claw : les populations sous `[Empowered]`, et le Reflexive posé par un sort

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, plan 31. Les regroupements n°4 et n°2 de la 201, réunis parce qu'ils sont tous deux **du
moteur sans grammaire** et courts : deux textes VEN, trois impressions. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Ce qui manque |
|---|---|---|---|---|
| Mel, Newly Awakened ×2 (`ven-069`, `ven-069a`) | VEN 69 | `unsupported_ability: static:empowered:target:each` | 196 (écart n°3) | deux populations sous `[Empowered]` sans lecteur |
| Wild Claw (`ven-089-166`) | VEN 89 | `targeting_effect: empower:determiner:self` | 197 (écart n°3), 199 | un Reflexive Trigger posé par un SORT |

> **Mel, Newly Awakened** — *When you play me, draw 1. / [Empower] [3] / [Empowered] Your spells and abilities can't be
> countered. If a spell or ability you control would give -[M] to a unit it chooses, it gives an additional -1 [M].*
>
> **Wild Claw** — *Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play
> it, reducing its Energy cost by [5]. Recycle the rest. Then you may do this: Empower it.*

## Les pièces

1. **Mel, première phrase — « *can't be countered* »** sur une population (« *your spells and abilities* ») : une
   `PassivePermission` de plus, relue par `Counter::perform()` (425.1) sous la condition de la source (`is_empowered`,
   l'enveloppe de la 195 / 199 `EmpoweredAbility::targetsAPopulation`). Le contre est alors **ignoré** (359.3.e.6), pas
   refusé à l'offre : on peut toujours jouer le contre, il ne fait rien — le dire au journal.
2. **Mel, seconde phrase — l'amplificateur de -[M]** : « *would give -[M] … gives an additional -1 [M]* » est un
   Replacement (369.1, 370.1.b) sur **l'application d'un modificateur de Might négatif** par un item que Mel contrôle, à
   une unité **qu'il choisit** (355.9 — pas une population : « *a unit it chooses* »). Le site unique : là où un
   `might_modifier` négatif s'applique (`LayersResolver` / `ActiveEffect::$amount`) — un amplificateur lu au moment de
   poser l'effet, pour X source, X montant. Deux Mel : -2 (372 — deux Replacements du même contrôleur, chacun
   s'applique ; nommer l'ordre).
3. **Wild Claw — le Reflexive posé par un sort** : « *Then you may do this: Empower it* » est un Reflexive Trigger
   (387.1, 388.1) ; la 199 l'écrit depuis une DÉCLENCHÉE (`OptionalEffectNode.reflexive`,
   `ReflexiveTriggerInstruction::$always`), et ce moteur ne pose un Reflexive que depuis un rang de capacité d'une carte
   du Board. Un sort résolu n'a pas de rang : **relire le rang sur un sort** (l'item de Chain porte son texte ; le
   Reflexive est posé par l'item, sa source est la carte du sort — qui part au Trash par `LeaveChain`, 202 : le
   Reflexive doit survivre à sa source, comme tout Reflexive, 388.1). « *it* » = l'unité ou le gear joué au pas
   précédent (`StepBinding`), `Empower` au déterminant `self` levé pour un binding.

## Ce qui existe (fichiers)

- `EmpoweredAbility`, `targetsAPopulation()` (199), l'enveloppe `[Empowered]` (195, 200) ;
- `Counter::perform()` (425), `PassivePermission` et ses lecteurs ;
- `LayersResolver`, `ActiveEffect::$amount`, le snapshotting (92), les modificateurs de Might ;
- `TrashReplacement` (202 — le modèle d'un Replacement lu en UN site) ;
- `OptionalEffectNode.reflexive`, `ReflexiveTriggerInstruction` (199), `RiftboundTriggerDetector`, `LeaveChain` (202) ;
- `Empower`, `empowerments` (200), `StepBinding`.

## Tranches

- **T1 — Mel** : la permission au contre, l'amplificateur, leurs tests (un contre ignoré sous Mel Empowered ; -2 lu -3 ;
  deux Mel ; Mel non Empowered : rien).
- **T2 — Wild Claw** : le Reflexive posé par un sort, son test (le top 5, un gear banni et joué à -[5], Recycle,
  la question « Empower it ? », oui → Empowered).
- **T3 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — les listes Mel) ; Lux / Garen
  identique ; 0 gel.
- **T4 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−3 VEN. Aucun schéma attendu. Aucun ⚖️.

## Livrée

Worktree `agent-a27067b8148f292f2` (branche `worktree-agent-a27067b8148f292f2`), **opus-moteur**, 2026-10-09, sur `main`
`f02f5157` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `f02f5157` avant toute chose).
**Les trois impressions entrent : VEN refusées 4 → 1** ; couverture 242 / 1000 / 125 → **243 / 1002 / 122**
([`#couverture-207`](#couverture-207)). **Schéma d'état 1.93** et son
**[ADR 0134](../adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md)** — le cadrage n'en attendait aucun (écart n°2) ;
le prochain ADR est **0135**, le prochain schéma d'état **1.94**, CardAst inchangé (**2.177**). Aucun ⚖️.

- **T1 — Mel** et **T2 — Wild Claw** (`6a791db9`, un seul commit de code, écart n°1).
  - **« *Your spells and abilities can't be countered* »** : `PassivePermission::BeCountered` (`#ne-pas-etre-contre`),
    une population d'ITEMS de la Chain lue par `PassiveAbility` `#ne-pas-etre-contre` (`spell` + `friendly`, les
    capacités par `PassiveRestriction::$includesAbilities`), relue par `PermissionRestrictions::forbidsCountering()`
    (`#un-item-qui-ne-se-contre-pas`) que `Counter::perform()` seul appelle (`#une-passive-qui-protege`) : le contre
    se joue et se résout, son instruction est ignorée (359.3.e.6), l'item reste.
  - **« *… would give -[M] to a unit it chooses, it gives an additional -1 [M]* »** : `MightReductionAmplifier`
    (`#amplifier-un-moins`), lu par `MightReductionAmplifierShape` (le seul lecteur de `stat_grant_amplifier`) et
    appliqué en UN site — `EffectExecutor` `#amplifier-un-moins`, là où le montant d'un modificateur de Might négatif
    est arrêté pour une unité que l'item a CHOISIE (355.9), avant le snapshotting de la 477.3.b ; la somme des sources
    Empowered du contrôleur de l'item (`MightReductionAmplification` `#deux-sources-deux-remplacements`, 372).
  - les deux sous l'enveloppe : `EmpoweredAbility::readsPopulations()` / `restrictionsIn()` / `amplifiersIn()`
    (`#deux-populations-sous-lenveloppe`), lus par le compilateur et `RiftboundPrintedCharacteristics`.
  - **« *Then you may do this: Empower it* »** posé par un SORT : `RiftboundEffectCompiler`
    `#un-reflexe-pose-par-un-sort` (un Reflexive sans condition est lu sur un sort) et `#it-dun-pas-precedent` (la
    référence au rang antérieur réécrite en objet du fait, `ReflexiveTriggerInstruction::$carriesStep`
    `#lobjet-du-pas-precedent`) ; la prise du lot inscrit sa liaison au rang du lot (`target:{rang}`) ; l'item est
    une capacité de la carte SANS rang (`ChainItem` `#la-branche-dun-sort`, `EffectAddress` sans rang), recompilée
    depuis l'effet de la carte retrouvée au Trash ; la reprise après la question finit l'item FINALISÉ
    (`Boardgame::resolvingChainItem()` `#litem-qui-resout`, écart n°4).
- **T3 — la mesure** ([`#cpu-207`](#cpu-207)) et **T4 — la documentation** (ce dossier, la ligne 1.93 de la table des
  versions, `moteur/03` `#un-reflexe-pose-par-un-sort`, `moteur/07` `#deux-populations-sous-lenveloppe`, `moteur/13`
  `#ne-pas-etre-contre`, le [relevé des 7 restantes](#releve-207)), en un commit.

La partie scénarisée : `MelAndWildClawTest` (5 — les deux Mel entrent ; un contre ignoré sous Mel Empowered pour un
sort et une capacité, un item adverse contré, Mel non Empowered ne protège rien ; -2 lu -3, -4 sous deux Mel, rien sous
un Mel non Empowered ni pour un item adverse ; Wild Claw de bout en bout — le lot de 5, le gear banni et joué à -[5],
le reste recyclé sous le deck, la question, oui → un item Pending sans rang dont l'objet est le gear, relu tel quel
(1.93), qui résout après le sort parti au Trash et Empower le gear ; une branche portée par un item de sort lève).

<a id="ecarts-207"></a>
### Écarts au cadrage, nommés

1. **T1 et T2 en UN commit de code** (`6a791db9`) : `EffectExecutor` et `RiftboundEffectCompiler` portent les deux
   tranches, et leurs recensements de tests bougent ensemble.
2. **Un schéma d'état, alors que le cadrage n'en attendait aucun** : la branche d'un sort est un item `reflexiveBranch`
   SANS `sourceAbilityIndex`, une forme que la relecture 1.92 refusait (`ChainItem` levait) — donc **1.93 et l'ADR 0134**.
   Son « *it* » voyage par la clef existante `eventInstanceId` (l'objet du fait), aucune autre clef.
3. **Deux numéros du cadrage sont relus autrement.** « *372 — deux Replacements du même contrôleur, chacun s'applique* » :
   la 372 fait choisir l'ordre au contrôleur de l'objet AGI (l'unité qui reçoit le -[M]), pas à celui des
   Replacements ; deux amplificateurs AJOUTENT un nombre, donc tout ordre rend la même somme et aucune question n'est
   posée (`MightReductionAmplification` `#deux-sources-deux-remplacements`). Le « site unique » n'est pas
   `LayersResolver` / `ActiveEffect::$amount` mais l'instant où l'exécuteur ARRÊTE le montant, avant que l'effet soit
   posé (370.1.c : avant que l'instruction n'agisse) — le snapshotting de la 477.3.b borne ensuite le montant amplifié.
   Relus : 054.1, 355.9, 355.9.a.2, 359.3.e.6, 359.3.e.14, 369.1, 370.1.b, 370.1.c, 372, 383.3.a.3, 387, 387.1, 387.2,
   388.1, 401.2, 425.1, 425.1.a, 441.1, 477.3.b, 828.1.b.1, 828.1.c.
4. **Un défaut latent de la task-199, corrigé pour toute carte** : un Reflexive posé DERRIÈRE une question (« *Then you
   may do this* » — la réponse exécute le rang, la reprise finit la résolution) se trouvait en tête de Chain AVANT la
   reprise ; `PlayCard::resolveTopItem()` relisait `topChainItem()`, c'est-à-dire la branche (qui partage l'instance de
   son origine), et la retirait à la place de l'item qui résout. La reprise lit désormais le plus récent item FINALISÉ
   (`Boardgame` `#litem-qui-resout`). `Kharox` (la 199) avait le même chemin ; aucune liste ne le joue.
5. **La prise d'un lot inscrit sa liaison** (`$bindings[pool_selection_N]` = le rang du lot, où `PlayCard` fige la carte
   prise) : générique ; le diff de couverture carte par carte ne bouge que les trois impressions de la task.
6. **Rien de pris, rien de posé** : si la prise est déclinée (436.1.a), « *Empower it* » n'a pas d'objet — aucun item
   n'est posé (son instruction serait ignorée, 359.3.e.6), mais la question « *you may* » est posée quand même (le pas
   optionnel ne sait pas lire la prise) : un oui ne pose rien.
7. **L'amplificateur borne ce qu'il lit** : un membre d'un `each` n'est pas « *a unit it chooses* » (pas amplifié) ; un
   montant qui relit la Might de l'objet (`readsModifiedObject`, un doublement) ne l'est pas non plus — aucun -[M] du
   corpus n'a cette forme. Une capacité se reconnaît à son adresse (rang de capacité) : la branche d'un sort compte
   comme un sort, sans conséquence pour `Mel` qui nomme les deux.
8. **« le dire au journal »** : une instruction ignorée ne crie aucun fait (359.3.e.6, `Counter`
   `#trois-choses-quil-ne-fait-pas`) ; le journal des décisions garde le contre JOUÉ, la Chain d'après dit qu'il n'a
   rien fait — aucune ligne de plus n'est écrite.
9. **Aucune liste ne joue les trois impressions au MainDeck** : `Mel` est au **Sideboard** de `Lux Infinite 1` (×1) et
   de `Kai Sa Daughter Of The Void By Prohell` (×2), `Wild Claw` dans aucune liste. Ces deux listes et la référence
   sont mesurées ; les tests tiennent lieu de parties scénarisées.
10. **Deux témoins de test changent de carte** : la carte non jouable de `GameSessionUnplayableHandTest` devient
    `Zilean, Time Mage` (`replacement:card_played`), le sort non exécutable de `GameSessionPlaySpellTest` devient
    `Decree of Focus` (`choose:unrecorded_restriction`) — chacun avec son ancre `#elle-a-change-207` / sa ligne datée.
11. **Le relevé d'entrée a été REFAIT avant la première ligne** ([`#releve-entree-207`](#releve-entree-207)) : il
    retrouve les 10 et RAD 12 · 50 · 115.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-207"></a>
### Le relevé d'entrée — `main` `f02f5157`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **242 / 1000 / 125** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 53 · 229 · 6**, **VEN 39 · 194 · 4**, RAD 12 · 50 · 115
(Set partiel, non touché). **10 impressions refusées sur les cinq Sets publiés** — les trois de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `ven-069-166`, `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` · `static:empowered:target:each` |
| `ven-089-166` Wild Claw | `targeting_effect` · `empower:determiner:self` |

Les 7 autres sont celles du [relevé de sortie](#releve-207), inchangées : `unl-050-219` Iascylla, `unl-086-219` Zilean,
`unl-139-219` Bone Skewer, `unl-199-219` / `unl-235-219` / `unl-235-star-219` Deceiver, `ven-040-166` Decree of Focus.

<a id="couverture-207"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`f02f5157`) | après (`6a791db9`) |
|---|---|---|
| global (avec effet / sans effet / refusées) | 242 / 1000 / 125 | **243 / 1002 / 122** |
| dont déclencheur inerte · instruction inerte | 4 · 2 | 4 · 2 |
| VEN (237) | 39 · 194 · 4 | **40 · 196 · 1** |
| UNL (288) | 53 · 229 · 6 | 53 · 229 · 6 |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | 0 · 0 · 0 refusées |
| RAD (177, non touché) | 12 · 50 · 115 | 12 · 50 · 115 |

Diff carte par carte (`var/set-coverage.json`, verdict, effet, refus, détail) : **trois impressions bougent et aucune
autre** — `ven-069-166` et `ven-069a-166` `Mel` → « sans effet » (une unité dont la capacité jouée est une pioche
déclenchée), `ven-089-166` `Wild Claw` → « avec effet ». CardAst inchangé (aucune ligne de `Ast/`, 2.177).

<a id="cpu-207"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les trois impressions au MainDeck : **aucune** (écart n°9). Mesurées : la référence, et les deux listes
qui portent `Mel` au Sideboard. « Avant » rejoué dans le worktree après le commit `6a791db9`, sur `Game/`, `Service/` et
`Ast/` de `f02f5157` (artefacts inchangés, `Ast/` n'ayant pas bougé) ; « après » sur `6a791db9`. Base de dev (`make db`).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence |
| Lux Infinite 1 | 1-29, 27 412, 1 871 | **1-29, 27 304, 1 861** | **graine 10** : 27 → 25 demi-tours (ci-dessous) |
| Kai Sa Daughter Of The Void By Prohell | 10-20, 17 718, 1 041 | **10-20, 17 718, 1 041** | aucune |

**La graine 10 de `Lux Infinite 1` s'explique par `Promising Future` et non par une carte de la task** (écart n°4, le
défaut corrigé) : premier snapshot qui diffère, le 112. `Promising Future` (ogn-115-298) fait jouer `Sprite Burst`
(unl-069-219) ; `Lady of Luminosity` (ogs-021-024, « *When you play a spell that costs [5] or more, draw 1* ») pose son
déclenchement EN TÊTE de Chain pendant que la frame de `Promising Future` est parquée. Avant, la reprise relisait
`topChainItem()` — le déclenchement Pending — et le retirait à la place de `Promising Future` : une pioche perdue, sans
trace. Après, la reprise finit l'item FINALISÉ (`Boardgame` `#litem-qui-resout`) : `Promising Future` sort, les deux
déclenchements résolvent, une carte de plus est piochée — le lot de la décision 544 n'a plus que quatre candidates, et
la partie bifurque. Séries complètes :
avant `20,28,26,26,32,26,24,22,27,27,28,29,28,25,27,22,21,28,22,22,19,26,26,27,27,25,21,23,22,18`,
après `20,28,26,26,32,26,24,22,27,25,28,29,28,25,27,22,21,28,22,22,19,26,26,27,27,25,21,23,22,18`.

**0 gel sur 180 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passe, avant et après).

<a id="gardes-207"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 346 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 341 à l'entrée, +5 (`MelAndWildClawTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : `Mel` ×2 dans les deux listes ; `RiftboundUseRestrictionTest` : `Mel` ×2 parmi les Dependent Abilities qui compilent ; `RiftboundEmpoweredAbilityTest` : les populations hors des accords ; `VendettaRanksFiftyNineToEightyTest`, `…EightyTwoToNinetyEightTest`, `…OneHundredFourteenToOneHundredThirtyTwoTest` : `Mel` et `Wild Claw` entrent ; les deux témoins de l'écart n°10) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 346) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 135 (ADR 0134) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="…" --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-207"></a>
## Le relevé des 7 restantes — ce sur quoi la 208 se cadre (`main` + task-207)

**7 impressions refusées sur les cinq Sets publiés (5 noms)** : OGS, OGN, SFD à zéro ; UNL 6 (4 noms) ; VEN 1 (1 nom).
Chacune garde son refus ; le plan 31 (208 → 209) les prend par regroupement.

| Carte | Nom | Refus | Détail | Task du plan 31 |
|---|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | 209 |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | 209 |
| `unl-139-219` | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | 208 |
| `unl-199-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-star-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `ven-040-166` | Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | 208 |

La colonne « Task » reprend le [cadrage du plan 31](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.93** de la table des versions (« *seule une capacité à un
  rang posait une branche réflexe* », ADR 0134), « La dernière est la 1.93 ».
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#un-reflexe-pose-par-un-sort` ;
  `#do-this-sans-condition` renvoie à elle au lieu de dire le refus de `Wild Claw`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#deux-populations-sous-lenveloppe` ;
  `#une-population-sous-lenveloppe` ne dit plus le refus de `Mel`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#ne-pas-etre-contre`.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
