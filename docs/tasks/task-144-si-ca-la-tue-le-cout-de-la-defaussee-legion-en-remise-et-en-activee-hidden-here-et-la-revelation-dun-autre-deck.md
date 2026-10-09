# Task 144 — « *If this kills it* » (323.5, 359.3.e.14), le coût de la DÉFAUSSÉE (359.3.e.13), `[Legion]` en REMISE et en ACTIVÉE (812), « *has discarded this turn* » (383.1, 1.35), les `[Hidden]` d'en face ICI (811) et la RÉVÉLATION d'un autre deck (424) — six textes OGN et leurs compagnes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-22 (« a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.

**Cadrée le 2026-09-22, plan 23 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Troisième tranche de la pile**
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) — `ogn-005` à
`ogn-025`, les cartes que la 143 (`ogn-002`, `ogn-044`, `ogn-048`) et la 140 (`ogn-014`) n'ont pas
prises. Six motifs sans parenté, chacun avec sa règle, son refus et ses tests ; zéro JS/CSS ; **aucun
schéma annoncé** — chaque lecture porte sur ce que la table de la 355.15, le registre du tour (1.35)
ou le plateau savent déjà.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `0d3fdd32`, 2026-09-22)

| Rang | Carte | Texte | Refus | Compagnes |
|---|---|---|---|---|
| 6 | `Disintegrate` (ogn-005, spell 4) | *Deal 3 to a unit at a battlefield. **If this kills it**, draw 1.* | `conditional:existence:reference` | `Smite` (unl-007 — *If it would die this turn, banish it instead*, voir ⚖️ n°1) |
| 7 | `Get Excited!` (ogn-008, spell 2[1]) | *Discard 1. Deal **its Energy cost** as damage to a unit at a battlefield.* | `stat_ref:energy_cost` | — |
| 8 | `Noxus Hopeful` (ogn-012, unit 4) | *[Legion] — I cost [2] less.* | `static:cost_modifier:condition:named:has_played_card_this_turn` | — |
| 12 | `Sun Disc` (ogn-021, gear 2[1]) | *[Exhaust]: [Legion] — The next unit you play this turn enters ready.* | `activated:dependent_keyword:legion` | `Hand of Noxus` ×3 (ogn-253/302, legend — *[Exhaust]: [Reaction], [Legion] — [Add] [1]*) |
| 10 | `Noxus Saboteur` (ogn-018, unit 3) | *Your opponents' [Hidden] cards can't be revealed here.* | `static:permission:revealed_here` | — |
| 11 | `Raging Soul` (ogn-019, unit 4) | *If you've discarded a card this turn, I have [Assault] and [Ganking].* | `static:condition:named:has_discarded_card_this_turn` | — |
| 14 | `Blind Fury` (ogn-025, spell 4[2]) | *Each opponent reveals the top card of their Main Deck. Choose one and banish it, then play it, ignoring its cost. Then recycle the rest.* | `unsupported_field: reveal.target:zone` | `Twisted Fate, Gambler` (ogn-200 — la **Rune Deck**, voir ⚖️ n°4) |

`Unlicensed Armory` (ogn-023) est dans la 142 (Replacement retardé) ; `Brynhir` (ogn-026) ouvre la
145.

## 1. « *If this kills it* » — les Lethal Damage se lisent à l'EXÉCUTION, la mort au Cleanup (321, 323.5)

```
321.    A cleanup cannot occur during a Resolution.
323.5.  … Units with Lethal Damage are Killed …
359.3.e.14. Some instructions may reference Game Objects affected by … other instructions …
```

« *If this kills it* » ne peut pas attendre la mort : la 321 interdit le Cleanup pendant la
résolution, donc au rang suivant l'unité est encore sur le Board avec ses dégâts marqués. Ce que
l'instruction lit est **la condition de la 323.5** — les dégâts marqués atteignent la Might COURANTE
(`UnitMight`, 142.4.b) — sur l'objet LIÉ (359.3.e.14, `BoundObjectMatches` de la 127 en est la
forme). Un prédicat de plus au dictionnaire des lectures de plateau, `BoundObjectHasLethalDamage`,
lu par le même `Kill` critère que le Cleanup (`Kill::isLethal()` ou ce que la 323.5 appelle —
**un seul lecteur**, sans quoi « tué » aurait deux définitions). **Un Replacement de mort (370) ne
change rien à la lecture** : la 359.3.e.14.b dit qu'un remplacement de l'action liée n'affecte pas
l'instruction liée, et la carte écrit « *kills* » et non « *dies* ».

**⚖️ n°1 — `Smite` n'est PAS cette famille.** « *If it would die this turn, banish it instead* » est
un Replacement RETARDÉ (390.3, la 142) au verbe `banish` — que `ReplacementVerb` n'a pas.
- **Option A (recommandée)** : la grammaire de `Smite` est relue en T1 ; si son nœud est un
  `conditional` qui écrit « *would … instead* », il **descend** sur `delayed:replacement` et entre par
  la 142 avec `ReplacementVerb::Banish` (427, la Game Action existe depuis la 94) — une ligne. Sinon
  il reste nommé.

## 2. « *Deal its Energy cost* » — la carte DÉFAUSSÉE est dans la table de la 355.15

```
359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect can
            "look back" at its characteristics before it changes zones.
```

La 101 l'a nommé : « *le coût d'une carte DÉFAUSSÉE, qu'une défausse ne consigne pas dans la table de
la 355.15* ». **Elle la consigne depuis** : le `choice:{rang}:{instance}` d'une défausse (422.1.a)
vit dans `ChainItem::$choices`, et c'est un rang comme un autre. `DerivedAmount::ofBoundStat(step,
EnergyCost)` (`:232`) lit la carte au Trash par ses caractéristiques IMPRIMÉES
(`PrintedCharacteristics`, la 127 l'a fait pour « *if it's a gear* ») — la 359.3.e.13 rend la
lecture légitime, et « *Ignore its Power cost* » est ce que `DerivedStat::EnergyCost` dit. Aucun
schéma.

## 3. `[Legion]` sur un MODIFICATEUR DE COÛT et sur une ACTIVÉE (812.1.c) — le lecteur de la 111, deux appelants de plus

```
812.1.b.1. Legion is functionally short for "If you have played another card this turn, this card
           gains [Text]."
812.1.c.   As long as a card different than the one with the Legion ability has been Finalized by you
           on the same turn then the Dependent Ability is Active …
```

La 111 a écrit l'oreille (`TriggerListener` `#loreille-dune-legion`, le registre `card_finalized`
1.46, la porteuse exclue par son instance) pour une DÉCLENCHÉE, et a nommé les autres formes par
leur refus : `static:cost_modifier:condition:named:has_played_card_this_turn` (Noxus Hopeful),
`activated:dependent_keyword:legion` (Sun Disc, Hand of Noxus). **Le prédicat est UN** —
`AnotherCardFinalizedThisTurn(seat, excluding instance)` — et il gagne deux lecteurs :

- `CostModifierShape::predicateFor()` (`:497`) le rend pour la condition nommée ; `CostResolver`
  le relit à chaque calcul (131.4, `#derive-jamais-stocke`) ; une carte en MAIN n'a pas d'instance,
  donc « *a card different* » exclut par… **rien** — la carte n'est pas finalisée quand on chiffre
  son coût (329.3 vient après l'étape 4), donc la borne est vraie par construction ;
- `ActivationRestriction` (377.2.b, la 102) le lit comme une condition d'usage : une activée
  `[Legion]` dont la condition est fausse **n'est pas offerte** — `UnplayableLayer::restricted` quand
  c'est le seul obstacle (`.agent/routing.md`, « *une activation dont la condition d'usage n'est pas
  satisfaite* »). `Hand of Noxus` est une `[Reaction]` (813) qui `[Add]` (429.2, hors Chain) — les
  deux existent, seule la condition manquait. `Sun Disc` pose une **passive retardée** (390.4,
  « *The next unit you play this turn enters ready* » — `EntryStateResolver` `#la-fenetre`, la 86)
  depuis une ACTIVÉE : le troisième écrivain de `delayedAbilities` après un sort et une déclenchée.

## 4. « *If you've discarded a card this turn* » — un fait du registre, sur une passive de SOI

La 131 a écrit `ResourceSpentThisTurn` (une SOMME sur `turnLedger`), la 75 « *the Nth time* » (un
COMPTE) ; ce qu'il faut ici est **l'existence** d'un fait `card_discarded` du siège au registre —
`EventOccurredThisTurn(event, seat)`, la lecture la plus simple des trois, autorisée sur une
passive parce qu'elle ne lit **aucune Might** (la borne de la 476, `#compter-comparer-exister`).
La passive vise sa SOURCE sous condition (`FriendlyGrant::$sourceOnly` + `$condition`, la 84) et
accorde **deux** mots-clefs : `[Assault]` est une `MightKeyword` (lue par `LayersResolver`), `[Ganking]`
une `MoveKeyword` — lue par `KeywordsResolver::has()`, qui relit les accords de NIVEAU (`Gustwalker`,
64) mais **pas** une passive conditionnelle de soi. C'est la boucle `#pas-la-passive-amie` que la 139
(différée) devait écrire pour un LIEU ; ici elle est écrite pour une passive `sourceOnly`, et la
139 la réemploiera.

**⚖️ n°2 — le registre porte-t-il une défausse de COÛT ?** `card_discarded` est crié par `Discard`
(422.1.b) ; une défausse payée en coût d'activation (114, `discardForCost()`) et, depuis la 143, en
coût additionnel de carte passent-elles par le même cri ?
- **Option A (recommandée)** : oui — la 422 ne distingue pas la cause, et « *you've discarded* » en
  parle au sens de l'action. Un test le tient sur les deux chemins.

## 5. « *Your opponents' [Hidden] cards can't be revealed here* » — une restriction de PLAY depuis la Facedown Zone de CE lieu (811.1.b)

La règle n'écrit « *reveal* » que pour la 421.4 (le changement de zone). Ce que la carte interdit
est donc le geste par lequel une carte cachée **cesse de l'être à ce Battlefield** : la jouer depuis
sa Facedown Zone (811.1.b, la 135, `play:{instance}:battlefield:{n}`). `PassivePermission` gagne
`play_from_facedown_here`, lue par le filtre d'offre de la 135 sur la carte cachée d'un adversaire
du contrôleur de la source (740.1.a) au lieu où la source est (359.3.f.1) — la 054.1, « *Can't
beats Can* », précède l'accord de la 811.1.b. **Zéro siège CPU n'y mène** (aucune politique ne
cache, ADR 0065) : la mesure est un test de plateau monté.

**⚖️ n°3 — la portée de « *revealed* ».**
- **Option A (recommandée)** : jouer depuis la face cachée, et rien d'autre — la 421.4 (révélée
  au retrait du Cleanup, 107.3.d) n'est pas un « *reveal here* » au sens du joueur, et l'interdire
  laisserait une carte cachée après que son lieu a quitté le contrôle. Nommé au dossier.
- Option B : interdire aussi la 421.4. Refusé : la règle rend la révélation obligatoire.

## 6. « *Each opponent reveals the top card of their Main Deck. Choose one and banish it, then play it, ignoring its cost* » — le lot regardé de la 136, chez l'ADVERSAIRE

La 136 a écrit le lot regardé (`PoolSelection`, `PoolCandidates`, `PoolRest`, un seul rang) sur le
deck du CONTRÔLEUR ; la 99 avait donné à `TargetRequirement::$zoneOwner` le rôle d'une zone hors
Board (« *à qui est la zone* »). **Blind Fury est le lot de la 136 avec `zoneOwner: opponent`** : en
Duel « *each opponent* » est un siège (355.10.d.2), le regard est un `reveal` (public, les deux
sièges, 424.1), la prise est un `banish` (427) puis un `play` depuis le Bannissement (la 94,
`#la-quatrieme-origine` — le pas LIÉ ouvre la zone), le coût ignoré (356.1.b, `LimitedPlay::
$ignoresCost`), « *the rest* » recyclé chez SON propriétaire (127.1, 416). **Le propriétaire de la
carte jouée est l'adversaire** (127.1), donc elle entre sous le contrôle du contrôleur de la
résolution ? — **NON** : la 94 lit « *its owner plays it* » pour Temporal Breach ; ici « *play it* »
est au contrôleur de Blind Fury (411.1), et l'unité entre sous SON contrôle (359.2) tout en restant
la propriété de l'adversaire — c'est le cas que `gain_control` (130) rend lisible : tuée, elle va au
Trash de son propriétaire (428.2). **Un test le tient.**

**⚖️ n°4 — `Twisted Fate, Gambler` reste dehors, sous un nom à lui.** « *reveal the top rune of your
**rune deck**, then recycle it. Do one of the following based on its domain* » demande une zone que
`TargetZone` n'a pas (la Rune Deck, 108.4), un recyclage de RUNE (416 sur une autre zone) et un mode
**dérivé** d'une caractéristique de la carte révélée (355.3 lue à l'envers — le mode n'est pas
choisi). Trois lectures neuves pour une carte.
- **Option A (recommandée)** : `reveal.target:zone:rune_deck`, nommé, repris à son rang de pile
  (`ogn-200`) si un chantier « Rune Deck comme zone » se justifie d'ici là.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/Condition/BoundObjectMatches.php` (127, la forme d'un prédicat sur un objet LIÉ),
  `Game/Action/Kill.php` (323.5, le critère des Lethal Damage — `#linterception`),
  `Game/Layers/UnitMight` ; `Game/Effect/DerivedAmount.php:232` (`ofBoundStat()`), `DerivedStat` ;
  `Game/Layers/PrintedCharacteristics.php` (le coût imprimé d'une carte au Trash) ;
- `Service/GameSetup/TriggerListener.php` `#loreille-dune-legion` (111), `Game/Trigger/TurnLedger.php`
  (1.35, `card_finalized` 1.46) ; `Service/GameSetup/CostModifierShape.php:497` (`predicateFor()`) ;
  `Game/Play/ActivationRestriction.php` (377.2.b, 102), `Service/GameSetup/RiftboundActivations`
  (`#ciblable`, l'offre) ; `Game/Play/EntryStateResolver.php:155-185` (`#la-fenetre`) ;
- `Game/Effect/Condition/ResourceSpentThisTurn.php` (131, le modèle d'un lecteur de registre),
  `Game/Layers/FriendlyGrant.php:104-120` (`$condition`, `$sourceOnly`),
  `Game/Layers/KeywordsResolver.php:92-175` (`has()`, `#pas-la-passive-amie`, `#un-seul-lecteur`) ;
- `Game/Play/PassivePermission.php:51-88` (les sept droits), `Game/Play/PlayPermissions`
  (`forbids()`, 054.2 — le filtre d'offre de Locations), la 135 (`RiftboundHiddenCards`, l'offre
  `play:` depuis la face cachée) ;
- `Game/Effect/PoolSelection.php` (136, `#un-seul-rang`), `PoolCandidates`, `PoolRest`,
  `Game/Play/TargetRequirement.php:167` (`$zoneOwner`, 99), `LimitedPlay.php` (`$ignoresCost`,
  `LimitedPlayDestination`), `Game/Action/Banish.php` (427, 94), `PlayCard::fromOrigin()`
  (`#la-quatrieme-origine`), `Game/Action/GainControl` (130).

## Tranches

- **T1** — Disintegrate (+ Smite ⚖️ n°1), Get Excited! : deux lectures sur un objet lié.
- **T2** — `[Legion]` : le prédicat unique, ses deux lecteurs (Noxus Hopeful, Sun Disc, Hand of
  Noxus ×3) ; Raging Soul et la boucle de `KeywordsResolver` sur une passive `sourceOnly`.
- **T3** — Noxus Saboteur (⚖️ n°3, un plateau monté à la main) ; Blind Fury (le lot chez
  l'adversaire, le contrôle qui change) ; Twisted Fate nommé (⚖️ n°4).
- **T4 — la mesure** : couverture globale ET **par Set**, Lux/Garen (**11-19 / 18 369**),
  `Jinx Champion Deck Origin` / `Lee Sin Champion Deck` (Get Excited!, Raging Soul, Noxus Hopeful
  chez Jinx), `make db-e2e`, `make js-e2e`, la somme close des dix.

## Sortie attendue

514 → ~504 (après la 143 : ~480 → ~470) ; OGN 142 → −8. Publié : le tableau par Set, les trois
écarts nommés (Smite selon sa grammaire, Twisted Fate, la portée de « *revealed* »).

## Livrée

<a id="livree"></a>

**Livrée le 2026-09-23**, en quatre tranches, sur la branche `worktree-agent-task-144` (base
`98e2e401`, la task-140 mergée). Les quatre ⚖️ sont tranchés en **option A**, confirmés d'avance par
Raulnet. Un premier agent a été interrompu par une limite de session au milieu de T1 ; son travail
non commité (la grammaire de `Smite`, le lecteur des Lethal Damage, le coût de la défaussée) a été
relu, gardé, corrigé sur un point (la défausse figée recompilait l'item qui résout, ce qui levait sur
une carte que le corpus ne compile plus — `GameSessionChoiceTest`), testé et commité par le second.

| Tranche | Ce qui est écrit | Règle |
|---|---|---|
| **T1** | « *If this kills it* » lit les Lethal Damage de l'objet LIÉ — `BoundObjectHasLethalDamage`, par la définition UNIQUE que le Cleanup inventorie aussi (`LethalDamage` `#un-seul-lecteur`) | 321, 323.5, 142.4.b, 359.3.e.14 |
| **T1** | le coût d'une carte DÉFAUSSÉE — la réponse de la 422.1.a fige la carte prise dans la table de la 355.15, `DerivedStat::EnergyCost` la relit au Trash | 359.3.e.13 |
| **T1** | `Smite` relue par sa GRAMMAIRE en Replacement retardé (`splitIfItWouldDieThisTurn()`), son verbe `ReplacementVerb::Banish` au point d'interception de la 370 | 390.3, 427, 370.1.a.1 |
| **T2** | `[Legion]` hors d'une déclenchée — un prédicat (`AnotherCardFinalizedThisTurn`), deux lecteurs : une remise (`Noxus Hopeful`) et une condition d'usage d'activée (`ActivationRestriction::Legion` — `Sun Disc`, `Hand of Noxus` ×3) | 812.1.c, 377.2.b, 356.4.a |
| **T2** | « *If you've discarded a card this turn* » — `CardDiscardedThisTurn`, l'existence d'un fait au registre du tour ; une défausse de COÛT en est une (⚖️ n°2) | 383.1.b, 422.1.b |
| **T2** | `KeywordsResolver::has()` relit les accords d'une passive de SOI (`#une-passive-de-soi`) — `[Ganking]` de `Raging Soul`, et de `Bilgewater Bully` que le cadrage n'annonçait pas | 363, 810 |
| **T3** | `Noxus Saboteur` retire le jeu depuis la face cachée à son lieu (`PassivePermission::RevealedHere`, ⚖️ n°3) | 054.1, 811.1.b |
| **T3** | `Blind Fury` et `Twisted Fate` nommés par leur ZONE — et la prise de `Blind Fury` que la grammaire perd, datée | 424, 127.1, 108.4 |

**Aucun schéma ne monte** : la carte défaussée vit dans `ChainItem::$choices` (opaque depuis la
task-82), le registre du tour porte déjà `card_finalized` (1.46) et `card_discarded` (1.35), le
Replacement retardé réemploie `delayedAbilities` (1.38), et une passive se relit de l'artefact.

**⚠️ `EffectExecutor` a un VINGT-DEUXIÈME collaborateur** (`PrintedCharacteristics`, pour le coût
imprimé de la défaussée), au-delà du seuil de dix dépendances de `.agent/conventions.md` — le seuil
était déjà dépassé de onze, et la porte vers le corpus est celle que `Game/` a déjà (§7.3).

## Mesures

<a id="mesures"></a>

<a id="couverture-144"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`98e2e401`) | après | écart |
|---|---|---|---|
| jouables avec effet | 116 | **119** | **+3** |
| exécutables sans effet | 571 | **579** | **+8** |
| **refusées** | **493** | **482** | **−11** |
| déclencheurs neutralisés | 4 | 4 | 0 |

<a id="couverture-par-set-144"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| **OGN Origins** | 353 | 44 → **46** | 174 → **182** | 135 | **125** |
| SFD Spiritforged | 287 | 24 | 149 | 114 | **114** |
| UNL Unleashed | 288 | 21 → **22** | 136 | 131 | **130** |
| VEN Vendetta | 228 | 18 | 97 | 113 | **113** |

**OGN porte dix des onze** — neuf impressions de la tranche et `Bilgewater Bully` —, UNL la
onzième (`Smite`).

<a id="somme-close-144"></a>
### La somme close — les DIX cartes du cadrage, douze impressions, et une de plus

| Carte | `cardId` | Refus avant | Après |
|---|---|---|---|
| `Disintegrate` | ogn-005-298 | `conditional:existence:reference` | **exécutable** — `conditional:lethal_damage` résolu 39 fois sur `Annie Proving Grounds` / `Garen Proving Grounds` |
| `Smite` | unl-007-219 | `conditional:existence:reference` | **exécutable** — Replacement retardé au verbe `banish` (⚖️ n°1) |
| `Get Excited!` | ogn-008-298 | `stat_ref:energy_cost` | **exécutable** |
| `Noxus Hopeful` | ogn-012-298 | `static:cost_modifier:condition:named:has_played_card_this_turn` | **exécutable** |
| `Sun Disc` | ogn-021-298 | `activated:dependent_keyword:legion` | **exécutable** |
| `Hand of Noxus` ×3 | ogn-253-298, ogn-302-298, ogn-302-star-298 | `activated:dependent_keyword:legion` | **exécutables** (trois impressions) |
| `Raging Soul` | ogn-019-298 | `static:condition:named:has_discarded_card_this_turn` | **exécutable** |
| `Noxus Saboteur` | ogn-018-298 | `static:permission:revealed_here` | **exécutable** (⚖️ n°3) |
| `Blind Fury` | ogn-025-298 | `reveal.target:zone` | **refusée** — `reveal.target:zone:owner:target_binding` (`#ecart-blind-fury`) |
| `Twisted Fate, Gambler` | ogn-200-298 | `reveal.target:zone` | **refusée** — `reveal.target:zone:rune_deck` (⚖️ n°4) |
| *`Bilgewater Bully`* | ogn-125-298 | `static:grant_keyword:ganking:no_continuous_reader` | **exécutable** — hors cadrage (`#ecart-bully`) |

Huit cartes sur dix entrent, soit **dix impressions**, plus `Bilgewater Bully` : **onze**, le compte
exact de la couverture (−11). Les deux qui restent dehors portent désormais un refus qui nomme leur
ZONE au lieu d'un `reveal.target:zone` commun.

<a id="ecart-au-cadrage-144"></a>
### ⚠️ Les écarts au cadrage, nommés

<a id="ecart-blind-fury"></a>
**1 — `Blind Fury` N'ENTRE PAS, et le travail est de GRAMMAIRE.** Le cadrage la décrivait comme « *le
lot de la 136 avec `zoneOwner: opponent`* » dont « *le pas LIÉ ouvre la zone* ». Mesuré sur
l'artefact : « *Choose one and banish it, then play it, ignoring its cost.* » devient un `choose`
**VIDE**, sans `banish` ni `play`, et « *their Main Deck* » est lié à la liaison de ce `choose` —
avec **zéro diagnostic** (`riftbound:ast:generate --card-id ogn-025-298` rend « *fully resolved* »).
Le moteur ne peut pas lire une prise que l'artefact ne porte pas ; la réécrire est une task de
grammaire, puis une task de moteur (le lot de la 136 lu sur le deck d'un autre, un `banish` puis un
`play` depuis le Bannissement par un joueur qui n'est pas le propriétaire). La carte garde un refus
qui nomme sa zone, et `RevealAnotherDeckTest` `#blind-fury-perd-sa-prise` est **daté** : il rougira
le jour où la grammaire écrira la prise.

<a id="ecart-bully"></a>
**2 — `Bilgewater Bully` ENTRE sans avoir été annoncée.** « *While I'm buffed, I have [Ganking]* »
butait sur `static:grant_keyword:ganking:no_continuous_reader` — la boucle de `KeywordsResolver` que
`Raging Soul` a fait écrire. C'est la même forme (une passive de SOI, sous une condition relue), donc
elle la lit sans une ligne ; un test la tient (`LegionAndTurnHistoryTest`).

**3 — le nom de `Noxus Hopeful`.** La task-111 l'appelait « *Trifarian Assessor* » dans
`LegionAbility` et son test ; le corpus dit `Noxus Hopeful`. Les deux sont corrigés.

**4 — la sortie attendue.** « *514 → ~504 (après la 143 : ~480 → ~470) ; OGN 142 → −8* » : la base
réelle était **493** (la 140 et la 143 étaient passées), et la mesure rend **493 → 482**, OGN
**135 → 125** (−10).

<a id="cpu-144"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=prod`

```bash
make db
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Jinx Champion Deck Origin" --deck2="Lee Sin Champion Deck" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Annie Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Endless Jinx" --deck2="Garen Proving Grounds" --runs=30
```

| | Lux / Garen avant (140) | Lux / Garen **après** | Annie / Garen | Endless Jinx / Garen |
|---|---|---|---|---|
| Entrantes portées | — | aucune | `Disintegrate` ×3 | `Noxus Hopeful` ×3 |
| Victoires | 10 / 20 | **10 / 20** | 0 / 30 | 8 / 22 |
| Pas au total | 18 622 | **18 622** | 18 012 | 17 510 |
| Demi-tours (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | **17 / 33 / 22.1 / 4.0** | 17 / 24 / 19.7 / 1.9 | 17 / 35 / 20.1 / 3.1 |
| Cartes jouées | 1 078 | **1 078** | 944 | 763 |
| Terminées | 30/30 | **30/30** | 30/30 | 30/30 |
| Gels | 0 | **0** | 0 | 0 |

**LA PAIRE DE RÉFÉRENCE NE BOUGE D'AUCUN PAS**, graine par graine (« *Par graine : 17,21,25,…* »,
identique) : aucune des deux listes ne porte une entrante, donc l'écart devait être nul et il l'est.

**`Annie / Garen` et `Endless Jinx / Garen` n'ont AUCUN avant rejoué**, et c'est dit plutôt que
comblé : ce sont les paires de REMPLACEMENT (ci-dessous) ; leurs chiffres se refont par les
commandes, ils ne se comparent à rien. `Disintegrate` y est exercée : **39** résolutions de
`conditional:lethal_damage`.

<a id="larret-392-144"></a>
**⚠️ `Jinx Champion Deck Origin` / `Lee Sin Champion Deck` — la paire du cadrage — LÈVE À LA GRAINE
3**, le défaut antérieur que la task-143 a nommé (`#larret-392`) :

```
LogicException: Rule 392: a delayed ability has no source instance on the board.
  src/Plugin/Riftbound/Game/Chain/ChainItem.php:225
```

Les graines **1 et 2 passent** (`--runs=2` : 0 / 2, **1 373 pas**, 17 et 24 demi-tours) ; la
commande n'a aucune option de graine, donc les 28 autres ne se mesurent pas sans elle. **La base
levait déjà** : le premier agent de cette task l'a rejouée sur `98e2e401` avant toute modification
(même exception, `exit=1`). Aucune lecture de cette task ne la fait tomber par construction — elle
n'écrit aucune capacité retardée qui CIBLE. Cette paire porte trois entrantes (`Raging Soul` ×3,
`Get Excited!` ×2 chez Jinx, `Bilgewater Bully` ×2 chez Lee Sin), et c'est pourquoi deux paires de
remplacement la doublent.

<a id="batteries-144"></a>
### Les batteries

| Commande | Verdict |
|---|---|
| `make test` | **3 595 tests, 60 781 assertions, OK** (3 PHPUnit notices, préexistantes — la task-143 les publiait déjà) |
| `make test-suites-check` | somme des quatre suites = total = **3 595** |
| `make stan` | **No errors** (niveau 8) |
| `make cs` | **0 fichier sur 1 094** |
| `make rules-check` | vert **après** `make rules-index GAME=riftbound` — le recensement bouge parce que ce dossier cite des numéros |
| `make moteur-check GAME=riftbound` | `MOTEUR_INDEX.md` correspond à `moteur/`, **après** `make moteur-index GAME=riftbound` |
| `make check-anchors` | 1 517 références, **0 cassée** |
| `make db-e2e` | vert — les plateaux pré-montés se rejouent |
| `make js-e2e` | **68 passed** (9,9 min), après `make js-install` — le worktree n’avait pas son `node_modules` |

## Journal des .agent

**`.agent/moteur.md` racine ne reçoit rien** (ADR 0076). Les sections vivent dans le plugin, au
présent, une ancre par section neuve :

- **`moteur/11-conditions-de-plateau.md`** gagne `#si-ca-la-tue` (« *If this kills it* », 323.5 lue
  à l'exécution par le lecteur unique des Lethal Damage) et une ligne au tableau de
  `#compter-comparer-exister` : l'EXISTENCE d'un fait du tour (383.1.b), lisible sur une passive ;
- **`moteur/12-montants-derives.md`** gagne `#le-cout-de-la-defaussee` (359.3.e.13), et
  `stat_ref:energy_cost` quitte la liste de ce qui reste refusé ;
- **`moteur/07-etat-dentree-replacement-retardees.md`** gagne `#le-replacement-retarde` — la 390.3
  que la task-142 avait écrite sans que la section le dise (elle annonçait encore
  `delayed:replacement` refusé), `Smite` en troisième occupant et `banish` en sixième verbe ;
- **`moteur/16-grain-du-refus-et-declenchements.md`** gagne `#le-legion-hors-dune-declenchee` (le
  prédicat de la 812.1.c, une remise et une condition d'usage) ;
- **`moteur/13-permissions.md`** gagne `#une-passive-de-soi` (la moitié de la boucle de
  `KeywordsResolver` qui a un occupant) et `revealed_here` quitte les droits refusés ;
- **`moteur/08-cacher-et-face-cachee.md`** gagne `#le-saboteur` (054.1 sur le jeu depuis la face
  cachée, ⚖️ n°3) ;
- **`moteur/03-fenetres-continuations-et-regards.md`** gagne `#le-lot-dun-autre` (Blind Fury et
  Twisted Fate, et pourquoi le premier est un travail de grammaire).

**`plateau.md`** (plugin) consigne la remontée `#la-case-hidden-fermee-par-un-saboteur` — **zéro
ligne de JS ni de CSS** : une case Hidden que le Saboteur ferme ne dit rien, et rien ne la distingue
d'une carte cachée ce tour-ci.

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`), et l'index du règlement (`make rules-index
GAME=riftbound`).
