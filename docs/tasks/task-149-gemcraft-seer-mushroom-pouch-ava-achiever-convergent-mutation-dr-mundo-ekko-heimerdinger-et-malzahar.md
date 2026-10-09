# Task 149 — un mot-clef DÉCLENCHÉ accordé à une population (Gemcraft Seer, 477.2), une existence dans la Facedown Zone (Mushroom Pouch, 107.3), « *play it here* » hors d'un lot (Ava Achiever, 419.3), la couche TRAIT (Convergent Mutation, 477.1), un compte dans le TRASH (Dr. Mundo, 416.6), un recyclage de SOI en coût de Deathknell (Ekko, 808, 416.3), les capacités EMPRUNTÉES (Heimerdinger, 477.2) et un coût d'activation qui DÉSIGNE sur le Board (Malzahar, 357.2) — huit textes OGN, `ogn-100` à `ogn-113`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

<a id="livree"></a>
**Livrée le 2026-09-23 en cinq commits** (`dd626af6` T1, `2cbf6d75` T2, `a6940899` T3a, `9eea20ff`
T3b, T4 la mesure), **deux schémas et leurs ADR** — **1.59**
([ADR 0082](../adr/0082-schema-1-59-la-couche-trait.md)) et **1.60**
([ADR 0083](../adr/0083-schema-1-60-les-capacites-empruntees.md)) —, **aucune ligne de JS ni de
CSS**. La grammaire n'est touchée que par la citation corrigée (« 472.2.a » → 477.2.a, un `$comment`
de `CardAst.schema.json` et un commentaire de `StaticAbilityParser`) : **le schéma CardAst ne monte
pas** — un `$comment` ne valide rien et ne change aucun artefact, mesuré (les 1 180 artefacts
régénérés sont identiques octet pour octet, même empreinte SHA-256 avant et après).

| # | Texte | Ce qui est écrit | ⚖️ |
|---|---|---|---|
| 1 | `Gemcraft Seer` | `LayersResolver::grantsKeywordFromAPassive()` — la collecte des passives du Board, lue par `KeywordsResolver::has()` pour une POPULATION (477.2) ; le détecteur synthétise le `[Vision]` d'un entrant qui l'a par accord, sans une ligne de plus | n°1, A |
| 2 | `Mushroom Pouch` | `ControlsAFacedownCard` (107.3.c), lu par `ExistenceConditionShape` `#une-carte-face-cachee` | n°2, A |
| 3 | `Ava Achiever` | `PlayEffectShape::destinationOf()` lit `role: self` → `SourceLocation` ; `PrintedOnlyKeyword::Hidden` filtre la main par un mot-clef IMPRIMÉ (811.5) ; « *a card* » borné aux permanents | n°3, A |
| 4 | `Convergent Mutation` | `EffectLayer::Trait` + `ModifierOperation::SetTrait`, `LayersResolver::traitLayer()` ; le référent « *another friendly unit* » devient une seconde désignation — **schéma 1.59** | n°4, A |
| 5 | `Dr. Mundo, Expert` | `BoardPopulation` compte le Trash du siège (`TargetRequirement::$zone`), `DerivedAmountShape` lit un `count` nu pour une passive — **la carte reste refusée sur son second texte** (`#mundo`) | n°5, A |
| 6 | `Ekko, Recurrent` | « *Recycle me* » compilé en coût de base (383.3.b), payé par `PlayCard::payRecycledSourceBaseCost()` sans question, retiré si la carte a quitté le Trash (416.3) | n°6, A |
| 7 | `Heimerdinger, Inventor` | `BorrowedAbilitiesShape`, `RiftboundEffectCompiler::lendersOf()`, `RiftboundActivations` `#emprunter`, `activate:{i}:borrowed:{cardId}:{n}`, `ChainItem::$borrowedCardId` — **schéma 1.60** | n°7, A |
| 8 | `Malzahar, Fanatic` | `ActivationKill` — la troisième composante qui désigne, sous l'arrêt de la 1.44, payée par `Kill::byInstruction()` | n°8, A |

<a id="ecarts"></a>
### Les écarts au cadrage, nommés

- <a id="au-dela-du-plafond"></a>**⚠️ HORS CADRAGE ET HORS ⚖️ — le plafond de la 383.3.d ne lève plus,
  À SOUMETTRE À RAULNET AU MERGE.** `Ekko, Recurrent` a donné au plafond (`MAX_ORDERED = 4`) son
  premier occupant au-delà : sur `Lux Infinite 1` / `Leblanc Tempo Primer`, graine 6, un sort qui
  balaie le Board fait partir **six** `[Deathknell]` d'un même siège, et la mesure LEVAIT
  (« *6 simultaneous triggers cannot be offered as an enumerated order* »). La mesure « avant » a
  montré que cette paire levait DÉJÀ sur la base, à la graine 5 et sur cinq déclenchements, `Ekko`
  n'y étant pas exécutable (`#cpu-149`) : le correctif ne sert pas qu'à lui. Au-delà de quatre groupes,
  l'offre porte désormais **N entrées** — l'identité en tête, puis chaque groupe placé en premier, le
  reste dans l'ordre de pose (`RiftboundOrderTriggersActions` `#au-dela-du-plafond`). C'est une
  décision prise **sans ⚖️** et elle **OFFRE MOINS** que la 383.3.d : N ordres et non N! (720 pour
  six). **L'alternative, nommée depuis la task-40 (`#une-seule-action`), est le geste INCRÉMENTAL** —
  une question par rang, qui rendrait tous les ordres sans énumérer — et c'est ce que Raulnet
  tranchera : garder la réduction, ou la remplacer par ce geste ;
- <a id="mundo"></a>**`Dr. Mundo, Expert` N'ENTRE PAS.** Le cadrage lisait sa seconde capacité
  (« *At the start of your Beginning Phase, recycle 3 from your trash* ») comme déjà compilée ; elle
  ne l'est pas — `recycle.fromZone` — parce que la 416.6 fait CHOISIR les cartes (« *of the
  instructed player's choice* »), c'est-à-dire un énumérateur du Trash en pleine résolution que
  l'arrêt `Resolution` ne connaît pas. La consigne de la task (« *un arrêt de plus : arrête-la,
  nomme-la* ») s'applique : la PREMIÈRE capacité est écrite (le compte du Trash, ⚖️ n°5), la carte
  garde son refus, et ce qui la débloquerait est ce choix-là ;
- **Ekko ne passe PAS par `optionalNonStandardCost()`** : le cadrage l'y rangeait, or le nœud est
  `optional: false` et la 383.3.b cite Ekko comme l'exemple même d'un COÛT DE BASE. Le recyclage est
  donc lu par `triggeredBaseCost()` et payé au pas de finalisation, sans question
  (`#recycler-la-source`) ;
- **`RiftboundActivatedAdds` exclut TOUJOURS `ogn-113-298`**, contrairement à la lettre du ⚖️ n°8 :
  cette classe liste les SOURCES DE PAIEMENT que le solveur tape à la 444.2.c, et un tap ne sait pas
  poser la question du Kill — l'y admettre donnerait deux Power gratuits. Malzahar s'active par
  l'offre d'activation (`activate:`), où son `[Add]` résout à sa finalisation (429.2) une fois le
  coût payé ;
- **la source est HORS de la population du Kill** (`ActivationKill` `#pas-la-source`) : la 357.2
  laisse payer « *in any order* », et ce moteur paie l'`[Exhaust]` de soi à l'achèvement — offrir
  la source ferait désigner un coût que l'achèvement ne pourrait plus payer. Le moteur offre MOINS ;
- **« *a card with [Hidden]* » est borné aux PERMANENTS** (Ava) : un sort caché resterait refusé sous
  `play:spell`. `[Hidden]` n'entre PAS au registre accordable — `PrintedOnlyKeyword` est un
  vocabulaire à lui, lu à la couche 0 ;
- **« *increase … TO* » est une POSE** (Convergent Mutation) : un référent plus faible fait baisser
  la Might ; et **« *another* » exclut l'objet MODIFIÉ**, la grammaire ayant écrit `excludes: {role:
  self}` qu'un sort sans source ne sait pas lire — l'exclusion est réécrite vers la liaison du pas ;
- **la 817.2 reste offerte à moins** : un `[Vision]` imprimé ET accordé prédit une fois ;
- **deux compagnes entrent sans que le cadrage les nomme** : `Breakneck Mech` (`[Ganking]` accordé à
  une population, n°1) et `Blade of the Ruined King` (Kill désignant, n°8, lisible mais impayable
  par la 821) ; `Guerilla Warfare` (ogn-264) voit son refus descendre de
  `return:filter:hasKeywordIds` à `modifier:operation:grant_permission` ;
- **le `CLAUDE.md` racine est désormais en retard d'une phrase** : il dit encore que la couche Trait
  (477.1) « *has no producer and no branch* ». La consigne ne l'ouvre pas à cette task ; le fichier
  du plugin est à jour (`src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#la-couche-trait`).

## Mesures

<a id="mesures"></a>

<a id="couverture-149"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:ast:generate
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:index:build
make effects-coverage
```

Les artefacts régénérés sont identiques à ceux du dépôt (aucun diff après `ast:generate`).

| | avant (`21b89b45`) | après | écart |
|---|---|---|---|
| jouables avec effet | 125 | **127** | +2 |
| exécutables sans effet | 604 | **615** | +11 |
| **refusées** | **451** | **438** | **−13** |
| déclencheurs neutralisés | 4 | 4 | 0 |

<a id="couverture-par-set-149"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables après | Exécutables après | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| **OGN Origins** | 353 | 51 | 203 | 106 | **99** (−7) |
| SFD Spiritforged | 287 | 25 | 153 | 112 | **109** (−3) |
| UNL Unleashed | 288 | 23 | 142 | 123 | **123** |
| VEN Vendetta | 228 | 19 | 102 | 110 | **107** (−3) |

<a id="somme-close-149"></a>
### La somme close — les huit textes et leurs compagnes, carte par carte

| Carte | Avant | Après |
|---|---|---|
| `Gemcraft Seer` (ogn-100) | `static:grant_keyword:vision:no_continuous_reader` | **entre** |
| `Mushroom Pouch` (ogn-101) | `conditional:existence:zone:role:none` | **entre** |
| `Ava Achiever` (ogn-107) | `play:to:battlefield:self` | **entre** |
| `Convergent Mutation` (ogn-108) | `modifier:layer:trait` | **entre** |
| `Dr. Mundo, Expert` (ogn-109) | `static:amount:count` | `unsupported_field:recycle.fromZone` — **reste** (`#mundo`) |
| `Ekko, Recurrent` (ogn-110) | `cost_gated:recycle` | **entre** |
| `Heimerdinger, Inventor` (ogn-111) | `static:operation:grant_ability_pool` | **entre** |
| `Malzahar, Fanatic` (ogn-113) | `activated_cost:kill:not_self` | **entre** |
| `Forecaster` (sfd-065) | `static:grant_keyword:vision:no_continuous_reader` | **entre** (compagne du n°1) |
| `Breakneck Mech` (sfd-071) | `static:grant_keyword:ganking:no_continuous_reader` | **entre** (hors cadrage, n°1) |
| `Blade of the Ruined King` (sfd-178) | `activated_cost:kill:not_self` | **entre** (hors cadrage, n°8 — lisible, impayable par la 821) |
| `Dame the Despoiler` (ven-079) | `modifier:layer:trait` | **entre** (compagne du n°4) |
| `Dragon Form` (ven-116) | `modifier:layer:trait` | **entre** (compagne du n°4) |
| `Escaped Grayback` (ven-124) | `activated_cost:kill:not_self` | **entre** (compagne du n°8) |
| `Emperor of the Sands` ×2 (sfd-197, sfd-247) | `static:grant_keyword:weaponmaster:no_continuous_reader` | `activated:use_restriction:event_occurred` — **restent**, obstacle suivant |
| `Guerilla Warfare` (ogn-264) | `targeting_effect:return:filter:hasKeywordIds` | `modifier:operation:grant_permission` — **reste**, obstacle suivant |

**Treize impressions entrent** (7 OGN, 3 SFD, 3 VEN) : sept des huit textes cadrés et six compagnes.
`Dr. Mundo, Expert` reste avec son second texte nommé, et trois compagnes tombent sur leur obstacle
suivant. Aucune carte ne SORT.

<a id="cpu-149"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=dev`

```bash
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Infinite 1" --deck2="Leblanc Tempo Primer" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Viktor Champion Deck" --deck2="Lee Sin Champion Deck" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Kennen Draft" --deck2="Shen Champion Deck" --runs=30
```

Les « avant » sont rejoués sur le code de `21b89b45` (`git checkout 21b89b45 -- src/…`, les mêmes
artefacts, puis restauré). Ce que les listes portent des entrantes : `Ekko, Recurrent` ×3 dans
`Lux Infinite 1` **et** `Leblanc Tempo Primer` ; `Mushroom Pouch` ×2 et `Heimerdinger, Inventor` ×1
dans `Viktor Champion Deck` ; `Dragon Form` ×2 dans `Kennen Draft` et ×1 dans `Shen Champion Deck`.
La quatrième paire est hors cadrage : c'est la seule du corpus qui fasse jouer la couche Trait.

| | Lux / Garen | Lux Infinite 1 / LeBlanc | Viktor / Lee Sin | Kennen / Shen |
|---|---|---|---|---|
| Victoires avant → après | 10 / 20 → **10 / 20** | **exception graine 5** → **1 / 29** | 1 / 29 → **1 / 29** | 14 / 16 → **15 / 15** |
| Pas avant → après | 18 622 → **18 622** | — → **20 543** | 16 758 → **17 310** | 16 154 → **16 688** |
| Cartes jouées avant → après | 1 078 → **1 078** | — → **1 290** | 712 → **742** | 665 → **731** |
| Demi-tours après (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | 19 / 30 / 23.9 / 3.0 | 13 / 25 / 19.3 / 2.6 | 15 / 24 / 19.7 / 2.5 |
| Terminées / gels / exceptions après | 30/30 · 0 · 0 | 30/30 · 0 · 0 | 30/30 · 0 · 0 | 30/30 · 0 · 0 |

**LA PAIRE DE RÉFÉRENCE NE BOUGE D'AUCUN PAS**, graine par graine (« *Par graine : 17,21,25,22,18,20,
19,23,33,…* » identique) — aucune de ses cartes jouées n'est touchée.

**`Lux Infinite 1` / `Leblanc Tempo Primer` N'AVAIT AUCUNE MESURE « AVANT »** : sur `21b89b45` la
graine 5 LÈVE déjà — « *Rule 383.3.d: 5 simultaneous triggers cannot be offered as an enumerated
order* » —, quatre parties achevées sur trente. Le plafond était donc déjà franchi sur cette paire
**sans** `Ekko`, qui n'y était pas exécutable ; avec lui, le premier passage « après » levait à la
graine 6 sur **six** déclenchements. C'est ce que le correctif `#au-dela-du-plafond` referme : la
paire va au bout, 30/30, zéro exception. **133 recyclages d'`Ekko`** (Trash → Main Deck) sur les
trente parties.

**`Viktor / Lee Sin` garde son score et trois graines changent de longueur** (22 : 24 → 20, 25 :
19 → 17, 26 : 19 → 17) : `Mushroom Pouch` résout sa condition **118 fois**
(`conditional:you control a facedown card at a battlefield`) et `Heimerdinger, Inventor` fait
**activer 22 capacités empruntées**, offertes dans **59** décisions (`activate:…:borrowed:…`).

**`Kennen / Shen` gagne une victoire et six graines changent** (8 : 22 → 15, 10 : 29 → 20, 13 :
18 → 23, 22 : 20 → 18, 25 : 19 → 21, 27 : 19 → 21) : `Dragon Form` résout
`modifier:might:set_trait:this_turn` **76 fois**, et **58** effets de couche Trait distincts
apparaissent dans les snapshots — un compte par snapshot, donc une borne basse : il ne voit un effet
que s'il est encore actif à la fin d'un pas. La paire, rejouée deux fois après, rend deux relevés
identiques au caractère près.

Les comptes (recyclages, effets Trait, emprunts) sont lus dans les snapshots et dans
`session_decisions` des sessions du run « après », par un script jetable non suivi.

<a id="batteries-149"></a>
### Les batteries

| Garde | Résultat |
|---|---|
| `make test` | **3 679 tests, 60 815 assertions, OK** — 3 notices PHPUnit préexistantes |
| `make test-suites-check` | 3 679 = la somme des suites |
| `make stan` / `make cs` | aucune erreur / 0 fichier corrigé sur 1 122 |
| `make rules-check` | vert (94 tests) |
| `make check-anchors` | 1 571 références, 0 cassée |
| `make moteur-check GAME=riftbound` | l'index correspond (`MOTEUR_INDEX.md` régénéré : `#au-dela-du-plafond`, 477.1.b) |
| `make adr-index` | 84 ADR, aucun diff |
| `make db-e2e` puis `make js-e2e` | **68 passed** (10,5 min) |

## Journal des .agent

**`.agent/moteur.md` et `.agent/database.md` racine ne reçoivent rien** (ADR 0076). Les sections
vivent dans le plugin, au présent, une ancre par section neuve :

- **`moteur/13-permissions.md`** gagne `#un-mot-clef-accorde-a-une-population` (477.2, 363) ; la phrase
  de `#le-tag-dune-population` sur `no_continuous_reader` est réécrite au présent ;
- **`moteur/11-conditions-de-plateau.md`** gagne `#une-carte-face-cachee` (107.3.c) ;
- **`moteur/19-play-en-resolution.md`** gagne `#ici-hors-dun-lot` (359.3.f.1, 811.5) ;
- **`moteur/18-charge-utile-et-structure-du-tour.md`** gagne `#la-couche-trait` (477.1, schéma 1.59)
  avant `#le-snapshotting`, et la phrase « *la couche Trait n'a aucun producteur* » est réécrite ;
  `moteur/05-destinations-modes-et-retrait.md` suit pour `Ivern` ;
- **`moteur/12-montants-derives.md`** gagne `#un-compte-de-zone` (416.6, 108.2.d), qui nomme le refus
  restant de `Dr. Mundo` ;
- **`moteur/02-couts-non-standard-et-origines.md`** gagne `#un-kill-qui-designe` (357.2, 428.1.a) et
  `#recycler-la-source` (383.3.b, 416.3) ;
- **`moteur/03-fenetres-continuations-et-regards.md`** gagne `#les-capacites-empruntees` (477.2,
  schéma 1.60).

**`database.md`** (plugin) gagne les lignes **1.59** et **1.60**. **`plateau.md`** consigne deux
remontées, zéro ligne de JS : la capacité empruntée (`#emprunter-au-navigateur`) et le Kill de coût
sur le Board (`#un-kill-de-cout-au-navigateur`).

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`), `docs/adr/README.md` (`make adr-index`) et
l'index du règlement (`make rules-index GAME=riftbound`).
