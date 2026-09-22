# Task 144 — « *If this kills it* » (323.5, 359.3.e.14), le coût de la DÉFAUSSÉE (359.3.e.13), `[Legion]` en REMISE et en ACTIVÉE (812), « *has discarded this turn* » (383.1, 1.35), les `[Hidden]` d'en face ICI (811) et la RÉVÉLATION d'un autre deck (424) — six textes OGN et leurs compagnes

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
