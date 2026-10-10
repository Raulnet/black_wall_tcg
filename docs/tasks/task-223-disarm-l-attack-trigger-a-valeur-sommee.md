# Task 223 — Disarm : l'Attack Trigger à valeur sommée

**Cadrée le 2026-10-10**, la deuxième des trois tasks de mot-clef que la
[217](task-217-accompagner-rup5.md#t2-disarm) a annoncées (Deploy — [222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md) —,
puis Disarm, puis Show Off). Part au merge de la 222 (`main` `318a1168` : 260 / 1086 / 21, **RAD 27 · 129 · 21**, les cinq
Sets publiés à 0 refusée). Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`). Règles
inchangées : code générique (écrit pour X — le mot-clef est écrit UNE fois, par sa règle, jamais par carte), relevé d'entrée
refait au lancement, **une carte entre entière ou pas du tout** et une carte qui n'entre pas garde un refus nommé avec sa
raison et son coût, ADR 0065 tenu, zéro ligne de JS (les remontées d'écran dans `plateau.md`), `riftbound:playbook:derive`
rejoué en T5. Les numéros libres : **ADR 0146, schéma d'état 1.101, CardAst 2.187**.

**Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au `KeywordDictionary.json` (`disarm`, 831) ; `make keywords-discover`
rend 0 terme inconnu. Le compilateur refuse par le nom du mot-clef (`unsupported_keyword:disarm`, 9 impressions) ou par son
accord (`grant_keyword:disarm`, Clanging Sentry). Deux impressions sont refusées pour un AUTRE texte que le mot-clef
(`Kai'Sa` rad-063 `unresolved`, `Disposal Expert` `replacement:entered_board:condition:unresolved`). Cette task écrit la mécanique.

## La règle (831, 831.1.a-d, 831.1.d.1, 831.2, 831.3 ; 383.4.e ; 479.4)

```
831.1.     Disarm is a Triggered Ability keyword.
831.1.a.   Disarm is present on Units.
831.1.b.   Disarm is an Attack Trigger.
831.1.c.   Disarm is formatted as "Disarm X."
831.1.c.1. The X is referenced in the functional text of the ability.
831.1.c.2. The X is referred to as the Disarm Value.
831.1.c.3. If X is omitted, it is presumed to be 1.
831.1.d.   Disarm is functionally short for "When I attack, give an enemy unit here -X [M] this turn."
831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using the total
           Disarm Value.
831.2.     If a Unit has Disarm, or has been granted Disarm, and is granted Disarm by an additional source, the Disarm
           Value of all granted Disarm keywords is summed. Example: Clanging Sentry reads "Your Mechs have [Disarm]."
           If you play a second Clanging Sentry, both of them will have Disarm 2.
831.3.     Disarm, and whether or not a unit has Disarm, is a characteristic of the Unit and may be checked or
           referenced by other Game Effects.
383.4.e.   Attack Triggers are Triggered Abilities that trigger when a Unit or Player gains the Attacker designation for
           the first time during a combat.
479.4.a.   This layer deals with the mathematics of increasing and decreasing the numeric values of the traits of Game
           Objects. Might …
```

**Une phrase, et chacun de ses mots est un site du moteur** :

1. **« *When I attack* »** (831.1.b, 383.4.e) : `GameEvent::GainsAttackerDesignation` crie déjà « *la première fois
   pendant un combat* » (`#la-transition-est-la-premiere-fois`). `[Disarm]` est le HUITIÈME `TriggeredKeyword`
   (`synthesizesItsAbility()` : la famille de `[Temporary]`, `[Hunt]`, `[Deploy]`) et sa capacité est synthétisée par
   `RiftboundTriggerDetector::compileKeywordAbility()` sur le sujet lui-même — **UNE capacité par UNITÉ** (831.1.d.1), jamais
   une par instance, la stance de `[Temporary]` et `[Hunt]` (« *une par PERMANENT* », `#hunt-synthetise`).
2. **« *X* » — la Disarm Value TOTALE** (831.1.c.3, 831.1.d.1, 831.2) : `TriggeredKeyword::carriesAmount()`
   (`#le-x-de-la-famille`) répond `true` pour Disarm, X omis = 1 (831.1.c.3, la 437.3.a de `[Vision]`). La valeur se
   SOMME — imprimée (`PrintedCharacteristics::keywordValue()`, 831.1.c) plus chaque accord (831.2 : une passive amie, un effet
   à durée) — et la 831.2 est la **809.2 mot pour mot** : écrire `LayersResolver::disarmValueOf()` sur le modèle de
   `deflectValueOf()` (`continuousGrants()` tels quels : les 363 amis, 824 Level, 828 Empowered et les effets de la couche
   Ability ; **hors Board, seule la couche 0 répond**, `#hors-board`). Le booléen « *a-t-elle Disarm* » (831.3) reste
   `KeywordsResolver::has()`, qui lit les passives amies depuis la 149 (`#une-passive-de-soi`). **Le X est lu au
   déclenchement** (831.1.d.1 « *using the total* » — au moment où la capacité part sur la Chain, pas quand elle résout :
   relire 383.2 / 384 pour ce qu'une déclenchée fige), et il est écrit dans l'item (`ChainItem` : l'amount de la capacité
   synthétisée, comme le X XP de `[Hunt]`).
3. **« *give an enemy unit here -X [M] this turn* »** : une capacité déclenchée À CIBLE — la première de la famille
   synthétisée (T0 le vérifie : `[Weaponmaster]` attache, `[Hunt]` ne cible pas) — donc la désignation d'une unité ENNEMIE à
   la Location de la source (« *here* », `RiftboundTargetView`, 355.2.b : une question au contrôleur, l'étape 2) et un
   modificateur arithmétique NÉGATIF de ce tour (`ActiveEffect`, `EffectLayer::Arithmetic`, 479.4.a, durée
   `EffectDuration::ThisTurn` 478.4). Sans unité ennemie « *here* », la capacité part et son instruction est **Ignorée**
   (359.3.e.6, « *illegal targets* »), jamais refusée. Pas de snapshotting (479.4.b : aucune limitation).
   **Aucune ligne dans `Game/Decision/`** : la cible est une OFFRE comme celle d'un sort ciblé, la politique répond comme
   pour tout ciblage (le repli est un aveu, `decided_by`), jamais une stratégie écrite ici.
4. **« *Your Mechs have [Disarm]* »** (831.2, `Clanging Sentry`) : un `FriendlyGrant` dont `$keyword` est un
   `TriggeredKeyword` à valeur — la forme existe (`FriendlyGrant::$keyword`), ce qui manque est le PRÉDICAT :
   `GrantableKeywords::carriesAValue()` répond par la FAMILLE (« *un MightKeyword ou un AdditionalCostKeyword* ») et dit
   donc `false` pour tout `TriggeredKeyword` ; Disarm est le premier déclenché dont l'accord porte un X (831.2). Le prédicat
   demande au mot-clef (`carriesAmount()`), pas seulement à la famille — sans toucher `[Hunt]` ni `[Vision]`, dont l'accord
   à valeur reste refusé nommément (`grant_keyword:hunt:valued`, « *aucun nœud du corpus* »). Deux Clanging Sentry → chaque
   Mech a Disarm 2 (l'exemple de la règle, **le test à écrire**). Le rappel « *When each of us attacks, give an enemy unit
   there* » est un rappel (la définition est la 831.1.d), pas une seconde forme.
5. **La caractéristique** (831.3) : `hasKeywordIds` lit déjà tout mot-clef déclaré depuis la 222 (`TargetRequirement::$keyword`,
   `ExistenceConditionShape`, `TriggerListener`) ; aucune carte du relevé ne filtre « *with [Disarm]* » — rien à écrire,
   un test le dit.

## Le fait — RELEVÉ (main `318a1168`, publié par la 222 ; à refaire au lancement)

**11 impressions, 8 noms**, toutes des unités (831.1.a) — sauf une que le corpus TYPE `spell` (T0).

| Carte | Impressions | Refus | Ce que la carte porte EN PLUS du mot-clef | Tranche |
|---|---|---|---|---|
| `Mysterious Chronomancer` | rad-050-167 | `disarm` | `[Disarm 2]` (X = 2) ; « *When you play me, [Predict 2]* » (437, connu) | T1 |
| `Siren of the Shallows` | rad-097-167 | `disarm` | `[Ganking]` (810, connu) — **le corpus la type `spell` avec Might 1** : à relire dans `cards.normalized.json` (`RiftboundCardNormalizer` `#un-type-que-la-carte-dement`) ; jamais `cards.json` à la main | T0 / T1 |
| `Evelynn, In Control` | rad-109-167, rad-109a-167, rad-sp3-005 | `disarm` | « *When I hold, if you control a facedown card here, score 1 point* » (471.2 ; 107.3.c `ControlsAFacedownCard`, connu — à relire avec « *here* ») | T1 |
| `Ahri, Confident` | rad-038-167, rad-sp1-005 | `disarm` | « *When you reduce the Might of an enemy unit here by 1 or more, give me +1 [M] this turn* » — un FAIT qu'aucun émetteur ne crie (`might_reduced` existe au `EventDictionary.json` et chez `ChosenInstruction::MightReduced`, 479.4, pour un Replacement « *that chooses me* » — jamais comme événement) | T4 |
| `Kai'Sa, Rebel` | rad-sp4-005 | `disarm` | « *While I'm in a showdown, your spells have [Reaction]* » (813.4 : un `[Reaction]` CONDITIONNÉ accordé à des cartes en MAIN) | T3 |
| `Kai'Sa, Rebel` | rad-063-167 | `unsupported_ability` · `unresolved` | la même carte : son rappel se ferme « *this turn).* » au lieu de « *this turn.)* » — la grammaire ne voit pas le rappel et le texte entier est `unresolved` | T0 / T3 |
| `Clanging Sentry` | rad-055-167 | `grant_keyword:disarm` | « *Your Mechs have [Disarm]* » — l'accord sommé (831.2), n°4 ci-dessus | T2 |
| `Disposal Expert` | rad-093-167 | `replacement:entered_board:condition:unresolved` | « *I enter ready if you control no other units* » (369.3, `EntryStateShape` 359.2.c) sous une condition d'EXISTENCE sur tout le Board — pas « *alone* » (740.2.a, par Location) ; `[Disarm 2]` | T3 |

**Deux défauts du CORPUS, à traiter là où le corpus se corrige et jamais dans la grammaire ni à la main** :

- **rad-063** : huit cartes du corpus portent la suite `).` et sept sont des phrases légitimes (« *(even if I…).* ») ; seule
  rad-063 ferme un RAPPEL de mot-clef par `).`. ⚖️ tranché d'avance : la tolérance est **bornée à une parenthèse qui suit
  immédiatement un `[Mot-clef]`** — le rappel est la définition du mot-clef, il est retiré de toute façon — et elle vit
  dans ce qui retire le rappel (la grammaire lit `).` comme `.)` dans ce seul cas), mesurée : **seule rad-063 change** au
  diff de corpus. Si la mesure dit autrement, la carte reste refusée nommément et la coquille est consignée.
- **rad-097** : un `spell` à Might 1 avec `[Ganking]` est une unité ; le normaliseur sait déjà retirer « *un type que la
  carte dément* » — T0 dit s'il la couvre. Sinon, c'est SA règle qui s'élargit (mesurée, reportée au run), et la carte
  n'entre qu'à cette condition.

## Les seconds textes (T3 / T4), chacun avec ce qu'il demande

- **Kai'Sa** (813.4, 813.4.a, 813.4.b) — `ReactionGrantShape` sur le modèle exact d'`ActionGrantShape`
  (`#un-timing-lu-en-main`, 222) : `GrantedPermission::ReactionInHand`, la population « *your spells* » en MAIN, lu par
  `PermissionGrants` à chaque offre ; la condition « *while I'm in a showdown* » est un prédicat sur la SOURCE (sa Location
  est le Battlefield du Showdown en cours ; relire 740.2.c « *in combat* » — ce n'est pas le même mot — et 323 pour ce
  qu'« *in a showdown* » recouvre : une unité au Battlefield du Showdown, Combat ou non). Un `[Reaction]` accordé sous
  condition « *does not have the keyword unless and until* » (813.4) : l'offre le relit au moment de jouer, pas avant ; la
  813.4.a / 813.4.b (« *could fulfill* », l'annulation à l'étape 5) ne se pose pas ici — la condition est vraie ou fausse
  au moment de l'offre, la source est sur le Board. L'existant pour `[Reaction]` accordé : `GrantedPermission::QuickDrawInHand`
  (sfd-054, 819.1.d) ; `PlayKeyword` `isReaction()`.
- **Disposal Expert** (369.3, 359.2.c) — `EntryStateShape` écrit déjà « *I enter ready* » et son optionnelle (« *You may
  have me enter ready* », `EntryStateResolver` `#…`) ; il manque la CONDITION : « *if you control no other units* » — un
  `BoardPredicate` d'existence sur les unités du contrôleur, le sujet exclu (« *other* »), SANS lieu (ni « *here* » ni
  « *alone* »), évaluée à l'entrée (369.3 : le remplacement s'applique « *as it enters* » — l'unité est-elle déjà comptée
  parmi « *your units* » ? elle est exclue par « *other* », la question ne se pose pas). `ExistenceConditionShape` /
  `BoardPopulation` savent compter une population du contrôleur (222 : « *if there is a friendly gear with [Deploy] here* ») ;
  ce qui manque est la forme « *no other* » = compte à 0 hors soi. Refus actuel `condition:unresolved` : la grammaire ne
  classe pas la condition — CardAst +1 si un champ naît.
- **Ahri** (479.4) — le fait « *you reduce the Might of an enemy unit here by 1 or more* » : un `GameEvent::MightReduced`
  émis quand un modificateur arithmétique NÉGATIF (479.4.a) est posé sur une unité par un effet (`EffectExecutor`, l'instruction
  de modificateur ; un `ActiveEffect` d'amount < 0 à la couche Arithmetic), avec pour faits : l'unité, l'amount (≥ 1 — la
  479.4.c dit qu'un -0 ne réduit rien), le siège « *you* » = le contrôleur de l'effet qui réduit, et la Location de l'unité
  (« *here* » = la Location d'Ahri, lue par `TriggerListener`). Le `[Disarm]` d'Ahri elle-même réduit, donc elle se donne
  +1 : l'ordre des deux déclenchées est celui de la 384 (le contrôleur ordonne ses déclenchées). `EventDictionary.json`
  dit `might_reduced` — vérifier son `triggerable` et le corriger AVEC l'émetteur, jamais avant (la stance de
  `GainsDefenderDesignation`). ⚠️ un Replacement « *that chooses me* » lit déjà `might_reduced` comme INSTRUCTION
  (`ChosenInstruction`, 370.1, task-197) : deux lectures du même identifiant — le dire dans le docblock de l'événement, et
  qu'aucun des deux ne lise l'autre. Si le coût dépasse la task, Ahri ×2 garde un refus nommé `unsupported_trigger:might_reduced`.

## Ce qui existe (fichiers)

- `KeywordDictionary.json` (`disarm`, 831, `defined: true`) ; le refus par mot-clef dans `RiftboundEffectCompiler`
  (`unsupported_keyword:…`, `grant_keyword:…`, la table des accords ligne ~17612) ;
- `TriggeredKeyword` (`#le-x-de-la-famille`, `carriesAmount()`, `synthesizesItsAbility()`, `#deploy` 222),
  `RiftboundTriggerDetector::compileKeywordAbility()` (`#hunt-synthetise`, `#deploy-synthetise`), `GameEvent::GainsAttackerDesignation`
  (383.4.e, `#la-transition-est-la-premiere-fois`) ;
- `LayersResolver::deflectValueOf()` (809.2, `#hors-board`, `#pas-une-might`) — le modèle de `disarmValueOf()` ;
  `KeywordsResolver::has()` (`#une-passive-de-soi`, `#pas-la-passive-amie`) ; `PrintedCharacteristics::keywordValue()` ;
- `GrantableKeywords::carriesAValue()` / `isReadFromAFriendlyGrant()` / `isReadAsAPermission()` ; `FriendlyGrant::$keyword` ;
  `ContinuousGrant` (479.3) ; `ActiveEffect` (un X accordé, 1.97) ;
- `RiftboundTargetView` (« *here* », `#ici-apres-la-mort` 222), `TargetRequirement`, `EffectLayer::Arithmetic`, `EffectDuration::ThisTurn` ;
- `ActionGrantShape` (222) / `QuickDrawGrantShape` / `GrantedPermission` / `PermissionGrants` — le modèle de `ReactionGrantShape` ;
- `EntryStateShape`, `EntryStateResolver`, `ExistenceConditionShape`, `BoardPopulation`, `BoardPredicate` ;
- `ChosenInstruction::MightReduced`, `EventDictionary.json` (`might_reduced`), `EffectExecutor` (l'instruction de modificateur) ;
- `RiftboundCardNormalizer` (`#un-type-que-la-carte-dement`), le retrait du rappel dans la grammaire (`grep -rn "reminder" Ast/`).

## Tranches

- **T0** — le relevé d'entrée refait ; Lux / Garen « avant » graine par graine ; les listes et scénarios qui portent l'une des
  11 impressions ; `cards.normalized.json` pour rad-097 (le type) ; le diff de corpus de la tolérance `).` (rad-063 seule ?) ;
  `grep` : une capacité synthétisée porte-t-elle déjà une CIBLE ; une carte du corpus écrit-elle « *give an enemy unit here
  -N [M] this turn* » en texte de règle (le chemin que la synthèse réemploie).
- **T1** — **le mot-clef, écrit une fois** : n°1, n°2, n°3 et n°5 — la déclenchée synthétisée sur l'Attacker, la valeur
  sommée lue au déclenchement, la cible ennemie « *here* » et le `-X [M]` de ce tour, la caractéristique. Sans aucune carte
  spéciale ; mesurer après T1 seul (attendu : Chronomancer, Siren si T0 le permet, Evelynn ×3 entrent par effet de bord).
- **T2** — **l'accord sommé** (n°4) : `carriesAValue()` par le mot-clef, `FriendlyGrant` à `TriggeredKeyword` valué,
  `disarmValueOf()` qui somme les accords amis ; **le test de la règle** : deux Clanging Sentry, un Mech, Disarm 2 ; un
  seul déclenchement par unité (831.1.d.1).
- **T3** — Kai'Sa ×2 (`ReactionGrantShape`, 813.4 ; la coquille de rad-063 dans la tolérance bornée) et Disposal Expert
  (la condition d'entrée « *no other units* »).
- **T4** — Ahri ×2 : le fait `MightReduced` — entre, ou garde un refus nommé avec son coût.
- **T5** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu** : aucune des deux listes ne porte
  `[Disarm]` — T0 le vérifie) ; 0 gel ; `make db-e2e` ; pas de `js-e2e`.
- **T6** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive`, les
  remontées d'écran (le `-X [M]` d'un Disarm à l'écran, un `[Reaction]` accordé en main) dans `plateau.md` ; **le relevé
  d'entrée de la task Show Off** (832 : `Primordial Roar` rad-082, `Rousing Display` rad-127, `The Empyrean` rad-060 — leurs
  refus, ce qu'elles portent en plus, l'« *[Object]* » de chacune, 832.1.b.1) ; ligne de `database.md` si le schéma monte.

## Sortie attendue

−8 textes RAD (11 impressions) : **RAD 27 · 129 · 21 → ~27 · 140 · 10** si tout entre (des unités : le compte « avec effet »
ne bouge que si Siren reste typée sort — le compte exact dépend de ce que la mesure appelle « avec effet »). Il resterait
alors Show Off (3) et Neeko (1, [221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md)). Schéma
d'état **1.101** (`pendingTriggers[].keyword` / `chain.items[].sourceKeyword` gagnent `disarm`, et l'amount de la capacité
synthétisée), **ADR 0146**, CardAst **2.187** si un champ naît (la condition d'entrée classée, la tolérance du rappel —
sinon « *reste 2.186* », un écart nommé). Aucun ⚖️ ouvert : les deux défauts du corpus sont tranchés ci-dessus. Une carte
dont un second texte coûte plus que la task reste refusée nommément, avec son coût, pour une task de suite — jamais entrée
à moitié.

## Livrée

**Livrée le 2026-10-11, les 11 impressions entrent** (8 noms sur 8), aucune ne garde de refus. **Schéma d'état 1.101**
(`sourceKeyword: disarm`, le fait `might_reduced` et sa clef `reduced_by`), **CardAst 2.187** (la restriction de
déclencheur `reduced_by`), [ADR 0146](../adr/0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md). Le
prochain ADR est **0147**, le prochain schéma d'état **1.102**, le prochain CardAst **2.188**. Aucun ⚖️. Zéro ligne de JS,
aucune ligne dans `Game/Decision/`. Numérotation RUP5 partout.

- **T0 — le relevé** ([`#releve-dentree-223`](#releve-dentree-223)) : les 11 impressions avaient le refus que le tableau du
  fait leur donne ; `Siren of the Shallows` est déjà une `unit` dans `cards.normalized.json` (le normaliseur la couvre,
  `#un-type-que-la-carte-dement`) ; aucune liste de `Resources/Decks/*.txt` ni scénario e2e ne porte l'une d'elles ; une
  capacité synthétisée portait déjà une cible (`[Quick-Draw]`, `[Weaponmaster]`) ; le texte de règle « *give an enemy unit
  here -2 [M] this turn* » est celui d'`Ahri, Inquisitive` (×5), dont la forme compilée est celle que la synthèse réemploie.
- **T1 — le mot-clef, écrit une fois** (831.1.b, 831.1.d, 831.1.d.1, 831.3). `TriggeredKeyword::Disarm` (`#disarm`) :
  « *When I attack* » est le `gains_attacker_designation` de l'unité (`RiftboundTriggerDetector` `#disarm-synthetise`), UNE
  capacité par unité ; `compileKeywordAbility()` (`#disarm-la-capacite`) écrit le modificateur arithmétique négatif de ce
  tour sur une unité ennemie « *here* », sans plancher, dont le X est un `DerivedAmount::ofKeywordValue(Disarm)` — la
  Disarm Value TOTALE relue à l'exécution par `LayersResolver::disarmValueOf()` (`#disarm-value`, la lecture de
  `deflectValueOf()`), X omis = 1 ([écart n°1](#ecarts-223)). Sans unité ennemie ici, l'instruction est ignorée
  (359.3.e.6). La caractéristique (831.3) se lit par `KeywordsResolver::has()` comme tout `TriggeredKeyword` (830.3).
  `Evelynn` ×3 demandait « *a facedown card HERE* » (`ControlsAFacedownCard` `#ici`, [écart n°4](#ecarts-223)).
- **T2 — l'accord sommé** (831.2) : `TriggeredKeyword::sumsItsGrants()` (`#les-accords-sommes`), lu par
  `GrantableKeywords::carriesAValue()` et `KeywordsResolver::grantableKeywordsOf()` ([écart n°2](#ecarts-223)) ; le test de
  la règle — deux `Clanging Sentry`, un Mech à Disarm 2, un seul déclenchement — avec un `Mega-Mech`
  ([écart n°3](#ecarts-223)).
- **T3 — `Kai'Sa` ×2 et `Disposal Expert`** : `ReactionGrantShape` (`#une-reaction-conditionnee`, 813.4) sur la population
  d'`ActionGrantShape` (`timingGrantsIn()`), la condition de source `SourceIsInShowdown` relue à chaque offre
  (`PermissionGrants::grantsReaction()`, `GrantedPermission::ReactionInHand`) ; le rappel fermé par « ). » lu comme « .) »
  après un `[Mot-clef]` seul (`AbilitySegmenter` `#le-rappel-ferme-par-un-point`, rad-063 seule au diff) ; « *if you
  control no other units* » écrit `at_most 0` d'unités amies, `excludes: self` (`InEffectConditionParser`
  `#you-control-no`), lu par `CountMatches` à l'entrée.
- **T4 — `Ahri, Confident` ×2** (479.4) : `GameEvent::MightReduced` (`#une-might-reduite`), crié par
  `EffectExecutor::modify()` pour une baisse arithmétique d'au moins 1 posée par un effet sur une unité du Board (siège :
  le contrôleur de l'effet ; la Location notée ; le montant `EventFact::ReducedBy`) ; la grammaire lit « *reduce the Might
  of* » (`TriggerVerbMap`) et « *by N or more* » (`TriggerClauseParser::reducedBy()`, restriction `reduced_by` →
  `ReducedByAtLeast`) ; « *here* » se compare à la Location notée (`TriggerListener::hearsAPlayHere()`).
  `EventDictionary.json` gagne ses paramètres, et le docblock nomme les deux lectures de l'identifiant
  (`#deux-lectures-dun-identifiant`).
- **T5 — la mesure** ([`#mesures`](#mesures)) et **T6 — la documentation** (ce dossier, ADR 0146, six ancres moteur,
  `plateau.md` `#un-disarm-a-lecran`, la ligne 1.101 de `database.md`, [le relevé d'entrée de Show Off](#releve-show-off)).

Les parties scénarisées : `RadianceDisarmKeywordTest` (6 — les cartes compilent et la capacité synthétisée ; un
déclenchement par unité à la désignation d'Attacker et le schéma 1.101 ; la valeur totale donnée à une ennemie ici ; sans
cible, ignorée ; deux `Clanging Sentry`, Disarm 2 ; `Evelynn` ne marque qu'avec une carte cachée ici),
`RadianceDisarmSecondTextsTest` (4 — les deux `Kai'Sa` et le rappel « ). » ; `[Reaction]` accordé en main seulement dans un
Showdown, à ses sorts ; `Disposal Expert` ; `Ahri` entend son propre `[Disarm]`, ni ailleurs ni par l'adversaire).

<a id="ecarts-223"></a>
### Écarts au cadrage, nommés

1. **Le X n'est PAS lu au déclenchement ni écrit dans l'item** : la 359.3.f.2 (« *Information referenced … will be checked
   on execution of the instruction* », l'exemple de `Yasuo, Remorseful` sur « *my Might* ») tranche contre le cadrage. La
   capacité porte un `DerivedAmount` de mot-clef relu sur la source à l'exécution — le chemin de « *equal to my [Assault]* »
   (task-164) — et une source partie du Board ne rend rien (359.3.f.2.a). Rien n'est stocké : la 1.101 ne porte pas
   d'amount de capacité synthétisée.
2. **Le prédicat de l'accord n'est pas `carriesAmount()`** : il répond `true` pour `[Hunt]` et `[Vision]`, que le cadrage
   demandait de ne pas toucher. `TriggeredKeyword::sumsItsGrants()` répond pour la seule 831.2 ; `grant_keyword:hunt:valued`
   garde son refus.
3. **`Clanging Sentry` n'est pas taguée `Mech` au corpus** (aucun tag sur rad-055-167) alors que l'exemple de la 831.2 la
   fait se donner `[Disarm]` (« *both of them will have Disarm 2* »). Un troisième défaut du corpus, NOMMÉ et non corrigé
   (aucune règle du normaliseur ne pose un tag manquant ; `cards.json` ne s'édite pas à la main) : elle accorde `[Disarm]`
   à ses Mechs et pas à elle-même. Le test de la règle est écrit avec un `Mega-Mech`.
4. **`Evelynn` ×3 n'entrait pas par effet de bord** : « *if you control a facedown card HERE* » refusait
   (`conditional:existence:facedown:filter`) — `ControlsAFacedownCard` ne lisait que « *at a battlefield* ». Le « *here* »
   (359.3.f.1) est écrit, sans champ neuf.
5. **Après T1 seul, `Clanging Sentry` entrait aussi** — `has()` lisait déjà l'accord ami d'un `TriggeredKeyword`
   (task-149) — mais sa valeur aurait été **0** jusqu'à T2 (l'accord d'un déclenché portait un 0). C'est T2 qui la rend
   juste ; la mesure de T1 seul la compte.
6. **La mesure CPU « après T1 » a tourné sur T1 + T2 + le « *here* » d'Evelynn** (T3 s'écrivait pendant la partie), et
   **« après T4 » est la mesure du code commité** (`37791f79`) : la documentation ne touche aucun code, donc les deux derniers
   points du cadrage n'en font qu'un. Les trois rendent la référence graine par graine.
7. **Deux défauts du corpus tranchés d'avance, mesurés** : rad-097 était déjà couvert par le normaliseur (aucun code) ;
   rad-063 change seule au diff de la tolérance. Le diff de corpus de toute la task est **quatre artefacts** : rad-063,
   rad-093 (`Disposal Expert`), rad-038 et rad-sp1-005 (`Ahri`).
8. **CardAst 2.187 est consommé par `Ahri` et non par `Disposal Expert`** : « *no other units* » s'écrit avec ce que le
   schéma sait dire (`at_most 0`) ; la restriction `reduced_by` est le seul champ neuf. Le schéma d'état 1.101 porte aussi
   `might_reduced` et `reduced_by`, que le cadrage ne prévoyait pas.
9. **Une baisse d'une PASSIVE ne crie pas `might_reduced`** : ce n'est pas un effet qui réduit à un instant (363) ; et un
   effet posé à 0 par le plancher de la 479.4.b ne crie pas non plus. Les deux sont nommés au docblock de l'événement.
10. **Trois tests témoins ont changé de carte refusée** : le Chosen Champion que le moteur ne sait pas exécuter
    (`RiftboundPlayCardActionTest`, `RiftboundPlayableCardsTest`) et la main injouable de l'API
    (`GameSessionUnplayableHandTest`) tenaient `Kai'Sa, Rebel` rad-063 ; `Ziggs, Short-Fused` (rad-023-167, `unresolved`) la
    remplace.
11. **Numéros relus** (RUP5) : 107.3.c, 323, 343.1, 344.1, 355.2.b, 359.3.e.6, 359.3.f.1-4, 369.3, 383.2, 383.4.e,
    383.4.e.2.a, 384, 479.4.a-f, 478.4, 740.2.a, 740.2.c, 809.2, 813.1.c.1, 813.4, 831, 832.
12. **L'écran** ne montre ni d'où vient le `-X [M]` d'un `[Disarm]`, ni le `[Reaction]` accordé à un sort en main, ni la
    réduction qu'`Ahri` entend : remontée consignée, `plateau.md` `#un-disarm-a-lecran`.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-223"></a>
### Le relevé d'entrée (main `9c51fad5`)

Couverture 260 / 1 086 / 21 ; RAD 27 · 129 · 21 ; cinq Sets à zéro refusée ; `make ast-report` 22 diagnostics / 4
`_unparsedContext` ; `report-gaps` 30 cas. Les 11 impressions avaient le refus que le tableau du fait leur donne, mot pour
mot. Aucune liste de `Resources/Decks/*.txt` ni scénario de `tests/js/e2e/` ne porte l'une d'elles.

<a id="t1-seul"></a>
### Après T1 seul — le mot-clef, sans carte spéciale

| | avant | après T1 |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 260 / 1 086 / 21 | **260 / 1 089 / 18** |
| RAD | 27 · 129 · 21 | **27 · 132 · 18** |
| Entrées | — | `Mysterious Chronomancer`, `Siren of the Shallows`, `Clanging Sentry` ([écart n°5](#ecarts-223)) |

`Evelynn` ×3 passait de `disarm` à `conditional:existence:facedown:filter`, `Ahri` ×2 à `unresolved`, `Kai'Sa` rad-sp4 à
`grant_keyword:reaction`.

<a id="couverture-223"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après T1 | après T3 | après (code commité `37791f79`) |
|---|---|---|---|---|
| Global (avec effet / sans effet / refusées) | 260 / 1 086 / 21 | 260 / 1 089 / 18 | 260 / 1 095 / 12 | **260 / 1 097 / 10** |
| RAD | 27 · 129 · 21 | 27 · 132 · 18 | 27 · 138 · 12 | **27 · 140 · 10** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | 0 refusée | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

Les onze entrent **sans effet** (des unités dont les capacités sont déclenchées ou passives). Les refus de RAD par motif,
après : `unsupported_ability` 7 (`unresolved` ×6 — Show Off ×3, `Gravity Field`, `Ziggs` ×2 —, `Neeko`
`static:condition:unresolved`), `targeting_effect` 1, `unparsed_context` 1, `unsupported_node` 1. Les déclencheurs
neutralisés restent 4 (`might_changed` ×3, `card_seen_while_looking`).

<a id="ast-223"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **22 → 18** diagnostics, `report-unparsed` **4 → 4** nœuds, `report-gaps` **30 → 26** cas. Le diff de
corpus (identifiants de liaison canonisés, schéma ignoré) est **quatre artefacts** : rad-063 (le rappel « ). »), rad-093
(« *no other units* »), rad-038 et rad-sp1-005 (« *reduce the Might of … by 1 or more* »).

<a id="cpu-223"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant (V / D, pas, cartes jouées) | après T1 | après (code commité `37791f79`) | Graines déplacées |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul aux points mesurés** : la sortie entière est identique ligne à ligne hors durée (402,1 s avant, 408,3 s
après T1, 374,4 s après). **0 gel sur 90 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passage). Le
« avant » est pris dans le worktree sur `9c51fad5`, avant toute écriture, et égale la référence de la 222 graine par
graine. Le cri `might_reduced` (64 « *modifier:might:decrease:this_turn* » résolus) n'a aucune oreille dans ces deux listes,
et la mesure le confirme. `riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-223"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 480 tests, OK** sur le code commité ; 3 notices PHPUnit, les mêmes qu'à la base — +10 tests (6 + 4), et sept témoins mis à jour : `RiftboundPlayableCardsTest` (deux listes : +6 chacune, et le champion refusé), `RiftboundPlayCardActionTest` et `GameSessionUnplayableHandTest` (la carte refusée, [écart n°10](#ecarts-223)), `RiftboundPassiveAbilityTest` (`ReactionGrantShape`), `TriggerSubjectTest` (`reduced_by`), `RiftboundRecursionProfilerTest` (107 → 109 `role: self`, les deux `Ahri`), `RadianceBombAndDeployReadersTest` (la version lue sur la constante) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 480 = somme des suites) |
| `make db-e2e` | vert, 22 scénarios montés (`js-e2e` laissé au merge) |
| `make keywords-discover` | 35 termes entre crochets, tous déclarés — 0 inconnu |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="releve-show-off"></a>
## Le relevé d'entrée de la task Show Off (832)

Fait sur l'arbre de cette task, après la mesure. **3 impressions, 3 noms**, toutes refusées `unsupported_ability` ·
`unresolved` : la grammaire ne sait pas lire « *[Show Off] [Object]* » (« *keyword 'show_off' with trailer has no
KeywordAbilityResolver mapping* ») ni la condition liée « *if you showed off …* ». La règle, relue :

```
832.1.     Show Off is a Passive Ability keyword.
832.1.b.   Show Off is formatted as "[Show Off] [Object]."
832.1.c.   Show Off is functionally short for "As you play [me/this], you may reveal [Object] from your hand and/or pick
           [Object] from among friendly game objects on the board."
832.1.c.2. The decision of whether or not to Show Off is made by the controller of the chain item with Show Off during
           the process of finalizing it.
832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off during
           finalization. Any later changes to the shown off objects will not be considered.
832.2.     Multiple instances of Show Off are treated separately.
```

| Carte | Impression | Type | L'« *[Object]* » (832.1.b.1) | Ce que la carte porte EN PLUS |
|---|---|---|---|---|
| `Primordial Roar` | rad-082-167 | spell | « *a unit* » | « *If you showed off a unit, deal damage equal to that unit's Might to a unit* » — la Might NOTÉE de l'objet montré (832.1.d.1, l'exemple même de la règle) |
| `Rousing Display` | rad-127-167 | spell | « *a card with Energy cost [7] or more* » | « *Play two 1 [M] Recruit unit tokens to your base. If you showed off, play four to your base instead* » ; le corpus finit le texte par « *instead.disa* » — une coquille qui fait un pas `unrecognized leaf effect` |
| `The Empyrean` | rad-060-167 | unit (Dragon) | « *a card* » (« *pick another friendly one* ») | « *When you play me, if you showed off a card, [Predict] equal to its Power cost, then draw 2* » — le coût de Power NOTÉ de la carte montrée |

**Ce que la task Show Off écrit une fois** : un choix optionnel de finalisation (355, 832.1.c.2) — révéler une carte de la
main et/ou désigner un objet ami du Board répondant à l'« *[Object]* » —, la NOTE de l'objet montré et de ses
caractéristiques à l'instant de la finalisation (832.1.d.1, comme la Might notée de la 808.1.d.3), et la condition liée
« *if you showed off [a X]* » que la grammaire ne classe pas. Le second défaut à tarifer : la coquille « *.disa* » de
rad-127. Il resterait ensuite `Neeko` ([221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md)) et
les six refus nommés de la [222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#disarm-a-l-attaque`, `#une-might-reduite-ici`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#reaction-accordee-en-main`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#la-disarm-value`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#une-carte-cachee-ici`, `#aucune-autre-unite`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-disarm-a-lecran` (le `-X [M]` d'un `[Disarm]`, un `[Reaction]` accordé en
  main, la réduction qu'Ahri entend : remontée d'écran).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.101** de la table des versions.
- [ADR 0146](../adr/0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md) ; `docs/adr/README.md`,
  `MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés.
