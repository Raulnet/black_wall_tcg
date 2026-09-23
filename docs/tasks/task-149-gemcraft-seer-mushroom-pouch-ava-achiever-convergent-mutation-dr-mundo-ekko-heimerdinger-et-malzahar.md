# Task 149 — un mot-clef DÉCLENCHÉ accordé à une population (Gemcraft Seer, 477.2), une existence dans la Facedown Zone (Mushroom Pouch, 107.3), « *play it here* » hors d'un lot (Ava Achiever, 419.3), la couche TRAIT (Convergent Mutation, 477.1), un compte dans le TRASH (Dr. Mundo, 416.6), un recyclage de SOI en coût de Deathknell (Ekko, 808, 416.3), les capacités EMPRUNTÉES (Heimerdinger, 477.2) et un coût d'activation qui DÉSIGNE sur le Board (Malzahar, 357.2) — huit textes OGN, `ogn-100` à `ogn-113`

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-23 (« Ok je confirme, a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.
>
> *(au cadrage :)* — huit ⚖️, recommandations en A ; **deux schémas possibles** (n°4 la
> couche Trait, n°7 la capacité empruntée) qui monteraient AVEC leur ADR. Deuxième tranche du plan 24
> ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)).

**Cadrée le 2026-09-23, plan 24 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). Huit motifs sans parenté ; zéro JS/CSS. Le règlement cite
lui-même DEUX de ces cartes en exemple : `Gemcraft Seer` (« *Other friendly units have [Vision]* »)
est l'exemple de la 477.2, `Dr. Mundo, Expert` celui de la 416.6.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `2c088c0e`, 2026-09-23 : 124/594/462, OGN 114)

| Rang | Carte | Texte | Refus | Compagnes / decks |
|---|---|---|---|---|
| 12 | `Gemcraft Seer` (ogn-100, unit 3[1] 3[M]) | *[Vision] Other friendly units have [Vision].* | `static:grant_keyword:vision:no_continuous_reader` | `Forecaster` (sfd-065) |
| 13 | `Mushroom Pouch` (ogn-101, gear 2) | *At the start of your Beginning Phase, if you control a facedown card at a battlefield, draw 1.* | `conditional:existence:zone:role:none` | deck `Viktor Champion Deck` |
| 14 | `Ava Achiever` (ogn-107, unit 5 4[M]) | *When I attack, you may pay [Mind rune] to play a card with [Hidden] from your hand here, ignoring its cost.* | `play:to:battlefield:self` | — |
| 15 | `Convergent Mutation` (ogn-108, spell 2[1], `[Reaction]`) | *Choose a friendly unit. This turn, increase its Might to the Might of another friendly unit.* | `modifier:layer:trait` | `Dame the Despoiler` (ven-079), `Dragon Form` (ven-116) |
| 16 | `Dr. Mundo, Expert` (ogn-109, unit 8[2] 6[M]) | *My Might is increased by the number of cards in your trash. At the start of your Beginning Phase, recycle 3 from your trash.* | `static:amount:count` | deck `Jayce Aurora Blue 1` |
| 17 | `Ekko, Recurrent` (ogn-110, unit 5[1] 5[M]) | *[Accelerate] [Deathknell] — Recycle me to ready your runes.* | `cost_gated:resolution:recycle` | decks `Lux Infinite 1`, `Lux Infinite Combo`, `LeBlanc Tempo Primer` (×3 chacun) |
| 18 | `Heimerdinger, Inventor` (ogn-111, unit 3[1] 3[M]) | *I have all [Exhaust] abilities of all friendly legends, units, and gear.* | `static:operation:grant_ability_pool` | deck `Viktor Champion Deck` |
| 19 | `Malzahar, Fanatic` (ogn-113, unit 4 3[M]) | *Kill a friendly unit or gear, [Exhaust]: [Action] — [Add] [A][A].* | `activated_cost:kill:not_self` | `Blade of the Ruined King` (sfd-178), `Escaped Grayback` (ven-124) |

## 1. Gemcraft Seer — un mot-clef DÉCLENCHÉ accordé à une POPULATION (477.2, 817, 363)

```
477.2. … Example: A permanent has the ability "Other friendly units have [Vision]."
817.1.b. It is functionally short for "When this is played, predict."
```

La 61 a ajouté `vision` au registre sans que rien ne lise l'accord, la 144 a écrit la boucle de
`KeywordsResolver` pour une passive de SOI (`#une-passive-de-soi`) et nommé le reste :
« *une permission accordée à une POPULATION* » (`PassiveAbility` `#treize-refus-neuf-visibles`,
quatre cartes dont Gemcraft Seer). `[Vision]` est un `TriggeredKeyword` : accordé, il doit faire
partir un `predict` quand l'unité BÉNÉFICIAIRE est jouée (817.1.b), donc l'oreille du
`card_played` (`TriggerListener`) doit consulter `KeywordsResolver::has()` sur l'entrant.

**⚖️ n°1 — Option A (recommandée)** : `KeywordsResolver::grantedByAContinuousAbility()` boucle sur
les `friendlyGrants()` de population (la moitié que `#pas-la-passive-amie` avoue), et le détecteur
synthétise le `[Vision]` d'un entrant qui l'a par accord comme la 61 le synthétise pour l'imprimé.
Aucun schéma. Forecaster entre par ricochet.

## 2. Mushroom Pouch — une existence dans une FACEDOWN ZONE (107.3.a, 107.3.c, 107.3.e, 315.2.a.1)

```
107.3.c. Only the controller of a Battlefield may put cards facedown in its Facedown Zone.
107.3.e. Facedown Zones are not locations.
```

`ExistenceConditionShape::zoneSaysHere()` ne lit que « *here* » ; `BoardPopulation` ne balaie pas la
Facedown Zone (« *not locations* »). « *you control a facedown card at a battlefield* » se dérive de
la 107.3.c : un Battlefield que tu CONTRÔLES dont `Battlefield::$facedownZone` n'est pas vide. C'est
un prédicat à lui, la forme d'`OpponentControlsABattlefield` (122) — le troisième qui interroge une
CASE et non un objet posé dessus.

**⚖️ n°2 — Option A (recommandée)** : `ControlsAFacedownCard(seat)` (107.3.c), lu par
`ExistenceConditionShape` quand `zone.zoneId = battlefield` + `is_hidden_facedown` ; le déclencheur
`beginning_phase_started` compile déjà. Aucun schéma.

## 3. Ava Achiever — « *play it HERE* » hors d'un lot, depuis la main, en ignorant le coût (419.3, 359.3.f.1, 356.1.b.1, 811.5)

`LimitedPlayDestination::SourceLocation` existe (136, « *you may play it here* » pour une carte d'un
LOT) ; `PlayEffectShape::destinationOf()` `:285-339` ne l'ouvre pas à un `play` ORDINAIRE, et c'est le
seul occupant nommé du refus (`#le-play-en-resolution`, « *`play:to:battlefield:self`, 1* »). La carte
vient de la MAIN (355.9.a, la zone que la 88 balaie), filtrée par `hasKeywordIds: hidden` (811.5, une
caractéristique imprimée) ; « *you may pay [Mind rune]* » est le `ResolutionCost` de la 83 avec un
Power ; « *ignoring its cost* » est la 356.1.b.1 (`LimitedPlay::$ignoresCost`).

**⚖️ n°3 — Option A (recommandée)** : `destinationOf()` accepte `location.reference.role = self` →
`SourceLocation`, le reste est écrit. Aucun schéma. **Le déclencheur « *When I attack* »** est la
désignation de la 145 (`gains_attacker_designation`).

## 4. Convergent Mutation — la couche TRAIT (477.1), « *increase its Might TO …* »

```
477.1.a.1. … Example: A spell reads "A unit's Might becomes 4 this turn." The unit's Might is set
           to 4 in this layer.
```

`EffectLayer` n'a que `Ability` et `Arithmetic` ; `LayersResolver` n'a aucune branche Trait
(`#le-snapshotting` : « *la couche Trait (477.1) n'a aucun producteur et aucune branche* »). Le
montant est DÉRIVÉ d'un autre objet (`DerivedAmount::ofBoundStat`, 121) et lu à l'application (la
477.3.b vaut pour un sort — `#le-snapshotting`), donc ce qui se stocke est un NOMBRE : « Might posée
à N ce tour », que les couches 2 et 3 modifient ensuite.

**⚖️ n°4 — Option A (recommandée), SCHÉMA + ADR** : `ActiveEffect` gagne une QUATRIÈME sorte —
`operation: set` sur `attribute: might` (477.1) — à côté de l'arithmétique, du mot-clef et de la
permission (1.36) ; `LayersResolver::of()` l'applique en couche 1 AVANT les couches 2 et 3, la
DERNIÈRE posée gagne (478.1, la dépendance par ordre de pose — le seul ordre que le plateau porte) ;
expire à la 317.2.c. La relecture LÈVE sur une opération inconnue. `Dame the Despoiler` et
`Dragon Form` entrent ou tombent sur leur obstacle suivant, relevé. Option B : nommé — la 477.1
resterait sans producteur.

## 5. Dr. Mundo — un COMPTE dans une zone hors Board (416.6, 108.2.d, 476)

```
416.6. … Example: Dr. Mundo, Expert has the ability "At the start of your Beginning Phase, recycle
       3 from your trash."
```

La seconde capacité compile (`Recycle` cite Mundo en exemple) ; la première demande un compte du
TRASH pour une Might de passive. `DerivedAmount::ofCount()` compte par `BoardPopulation`, qui ne
balaie pas le Trash ; `TargetRequirement::$zone` (88) sait nommer une zone hors Board, et compter
des cartes au Trash ne lit **aucune Might**, donc la borne de la 476 tient (`#un-montant-derive`).

**⚖️ n°5 — Option A (recommandée)** : `BoardPopulation::matching()` compte une zone hors Board
quand la contrainte porte `$zone` (Trash : 108.2.d — publique, du contrôleur de la source),
`DerivedAmountShape::read()` lit `count` + `zone` pour une passive (`allowsMight: false` reste
vrai par construction). Aucun schéma. La Might de Mundo bouge à chaque recyclage, ce que le point
fixe relit.

## 6. Ekko — un RECYCLAGE DE SOI en coût d'une Deathknell (808.1.d, 416.3, 383.3.a.3)

« *Recycle me to ready your runes* » : la source est MORTE (808) — la carte est au Trash — et le coût
la recycle depuis là (416.6, le Trash du contrôleur). `ActivationCost` refuse `recycle` par sa
frontière (`#le-recyclage-nest-pas-ici` : il désigne dans le Trash) et `ActivationCosts::$recycle`
(102) ne sert que la famille ACTIVÉE ; `optionalNonStandardCost()` `:3182-3220` ne le connaît pas
pour un `cost_gated`. Ici la désignation est TRIVIALE : « *me* » est la source, dont la carte est
au Trash au moment de résoudre (808.1.d.3, le look-back de la 05).

**⚖️ n°6 — Option A (recommandée)** : `optionalNonStandardCost()` accepte `recycle` à
`determiner: self` — payé par `Recycle` de la carte source depuis le Trash (416.6), refusé si elle
n'y est plus (416.3, « *must be able to be completed* ») —, `then` = `ready` sur chaque rune du
contrôleur (415, la 142 sait redresser des runes). Aucun schéma. **Trois listes jouent Ekko ×3** :
la paire de mesure est toute trouvée (`Lux Infinite 1` / `LeBlanc Tempo Primer`).

## 7. Heimerdinger — les capacités `[Exhaust]` EMPRUNTÉES (477.2, 400-406)

« *I have all [Exhaust] abilities of all friendly legends, units, and gear* » est la couche Ability
lue à l'endroit : un accord de CAPACITÉS, pas d'un mot-clef. `RiftboundActivations` énumère les
activées d'un objet depuis SON CardAst ; `ChainItem::effectAddress()` `#ladresse` dérive l'adresse
de l'instance. Une capacité empruntée demande deux choses : l'ÉNUMÉRATION (pour chaque ami sur le
Board et en Legend Zone, ses activées dont le coût porte `exhaust`) et l'ADRESSE de l'item — la
carte d'origine (le texte) avec Heimerdinger pour SOURCE (359.3.f.1 : « *me* » y est Heimerdinger,
et c'est LUI qui s'épuise).

**⚠️ La grammaire cite la « 472.2.a »**, un numéro d'une révision antérieure (le français) — c'est
la 477.2 aujourd'hui ; à corriger dans le `$comment` du schéma CardAst et `StaticAbilityParser.php:627`
par cette task, puisqu'elle y touche.

**⚖️ n°7 — Option A (recommandée), SCHÉMA + ADR** : `ChainItem` gagne `borrowedCardId` (la carte
dont le TEXTE est joué, absente = la carte de l'instance), lu par `effectAddress()` ; les énumérateurs
de la 102 (offre, coût, `RiftboundActivatedAdds` exclu — un `[Add]` emprunté reste un `[Add]`, 429.2)
et `activate:{instance}:{index}` gagnent un segment pour le rang EMPRUNTÉ
(`activate:{instance}:borrowed:{cardId}:{index}`, un identifiant composé de plus, jamais servi tout
fait). La relecture LÈVE sur un `borrowedCardId` hors corpus. Un deck de mesure la joue
(`Viktor Champion Deck`). Option B : nommé — c'est la seule carte du corpus à cette forme.

## 8. Malzahar — un coût d'activation qui DÉSIGNE sur le Board (357.2, 402.2, 428.1.a, 429.2)

`ActivationCost::Kill` est borné à `self` (« *la source paie avec elle-même* ») ; « *Kill a friendly
unit or gear* » désigne, et le docblock le nomme : « *une Decision Request au milieu de l'étape 4* ».
Ce n'est PAS le milieu de l'étape 4 : la 402.2 fait choisir cibles ET coûts à l'étape 2, et la 117 a
écrit un coût qui désigne pour un `cost_gated` (le `kill` figé à la finalisation, 355.12). Pour une
ACTIVÉE, c'est l'arrêt de la 1.44 (`ActivationCost`) avec des candidates du BOARD au lieu du Trash
ou de la main — la troisième zone d'un coût qui désigne, publique (107.1.d).

**⚖️ n°8 — Option A (recommandée)** : `ActivationCosts` gagne une composante `kill` DÉSIGNANTE (un
`TargetRequirement`, population amie unit/gear), choisie sous `SuspensionStage::ActivationCost`
(1.44, un énumérateur de Board de plus derrière le même arrêt) et payée par `Kill` à l'étape 4 ;
`RiftboundActivatedAdds` cesse d'exclure ogn-113 (le `[Add]` reste hors Chain, 429.2, une fois le
coût payé). Aucun schéma (`choices` opaque). Les deux compagnes suivent le même `case`.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/PassiveAbility.php:516-533` (`assertAContinuousReaderReads()`), `Game/Layers/
  KeywordsResolver.php:133-253` (`#pas-la-passive-amie`, `#une-passive-de-soi`),
  `GrantableKeywords::isReadFromAFriendlyGrant()` `:172-176`, `TriggeredKeyword::Vision` `:103` ;
- `Service/GameSetup/ExistenceConditionShape.php:439-522` (`hereIn()`, `zoneSaysHere()`),
  `Game/Effect/Condition/OpponentControlsABattlefield.php` (122), `Game/Battlefield.php:56-72`
  (`$facedownZone`), `PhaseIs` ;
- `Service/GameSetup/PlayEffectShape.php:104-126,285-339`, `Game/Play/LimitedPlayDestination.php:58-67`
  (`SourceLocation`), `LimitedPlay::$ignoresCost`, `RiftboundResolutionCost` (83) ;
- `RiftboundEffectCompiler::modifierStep()` `:9179-9190`, `Game/Layers/EffectLayer.php:59-70`,
  `Game/Layers/ActiveEffect.php` (les trois sortes, 1.36), `LayersResolver::of()`,
  `DerivedAmount::ofBoundStat()` `:268`, `EffectExecutor::modify()` `#snapshot` ;
- `Service/GameSetup/DerivedAmountShape.php:79-106`, `ContinuousGrantShape::arithmeticGrant()`
  `:242-245`, `DerivedAmount::ofCount()` `:304-307`, `BoardPopulation.php:38-43`,
  `TargetRequirement::$zone` (88), `Game/Action/Recycle.php` ;
- `RiftboundEffectCompiler::optionalNonStandardCost()` `:3182-3220`, `Game/Play/ActivationCost.php:
  42-49` (`#le-recyclage-nest-pas-ici`), `ActivationCosts::$recycle` `:128,251-261`,
  `ActivationRecycle`, `GameEvent::looksBack()` `:1308`, `Game/Action/Ready.php` ;
- `Service/GameSetup/ContinuousGrantShape.php:136-159`, `Game/Layers/ModifierOperation.php`,
  `Service/GameSetup/RiftboundActivations.php`, `ChainItem::effectAddress()` `:246`,
  `Ast/Grammar/StaticAbilityParser.php:627,657`, `CardAst.schema.json:3263,3666` ;
- `RiftboundEffectCompiler::nonStandardCost()` `:5478-5502`, `paysWithItself()`,
  `RiftboundActivatedAdds.php:32-36`, `SuspensionStage::ActivationCost` (1.44),
  `RiftboundPaymentAction::completeActivationCost()`.

## Tranches

- **T1** — Gemcraft Seer (n°1), Mushroom Pouch (n°2), Ava Achiever (n°3), Dr. Mundo (n°5), Ekko
  (n°6) : cinq lectures sans schéma.
- **T2** — Malzahar (n°8) : le coût d'activation qui désigne sur le Board.
- **T3** — Convergent Mutation (n°4, schéma + ADR) puis Heimerdinger (n°7, schéma + ADR) — les
  numéros de version et d'ADR se lisent sur `main` au lancement.
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**10-20 / 18 622**),
  `Lux Infinite 1` / `LeBlanc Tempo Primer` (Ekko ×3 des deux côtés) et `Viktor Champion Deck` /
  `Lee Sin Champion Deck` (Mushroom Pouch, Heimerdinger), 30 parties, 0 gel, la somme close des
  huit textes et de leurs compagnes, `make db-e2e`, `make js-e2e` ; les sections du plugin,
  `make moteur-index GAME=riftbound`, `make adr-index`, `make measures-index`,
  `make rules-index GAME=riftbound`.

## Sortie attendue

−8 textes OGN (10 impressions), deux schémas, le renvoi « 472.2.a » corrigé en 477.2, et les
compagnes relevées une à une avec leur obstacle suivant.
