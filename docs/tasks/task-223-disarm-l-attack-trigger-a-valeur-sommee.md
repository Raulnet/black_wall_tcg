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
