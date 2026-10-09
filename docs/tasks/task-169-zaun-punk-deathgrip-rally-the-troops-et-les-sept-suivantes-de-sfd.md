# Task 169 — SFD, rangs 160 à 190 : de Zaun Punk à Forgefire Cape

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-29 (plan 27, sixième task)**, part au merge de la 168. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : la condition « if you paid the additional cost »
(164), la note prise à la mort (165, Lonely Poro), la sélection « any number » (165), le filtre par
tag sans type (166), le handler `attach` (164), le remplacement optionnel de la mort (160).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Zaun Punk | 160 | `targeting_effect` | `conditional:then:kill` | — |
| Deathgrip | 163 | `unsupported_node` | `modifier:amount:stat_ref` | Azir Emperor, Leblanc Tempo Primer |
| Rally the Troops | 166 | `targeting_effect` | `delayed:applied:buff:determiner:self` | Lux Infinite 1, Lux Infinite Combo |
| Unsung Hero | 167 | `unsupported_node` | `conditional:look_back` | Fiora Champion |
| Soraka, Wanderer (×3) | 173 | `unsupported_ability` | `would_instead:die:condition` | — |
| Xin Zhao, Vigilant | 176 | `unsupported_ability` | `replacement:entered_board:condition:zone:base` | — |
| Azir, Sovereign (×2) | 177 | `targeting_effect` | `optional:move:determiner:any` | Azir Emperor, Best Of Ivern |
| Danger Zone | 182 | `targeting_effect` | `modifier:filter:no_type` | Rumble Champion, Rumble Mecha Zero |
| Relentless Pursuit | 184 | `unsupported_field` | `optional:attach` | — |
| Forgefire Cape | 190 | `unsupported_keyword` | `unique` | Ornn Poro Attack Force |

Dix textes, treize impressions.

## 1. Zaun Punk — « *You may kill a friendly gear as an additional cost to play me. When you play me, if you paid the additional cost, kill a gear* » (356.2.b.1, 356.7, 357.2.a, 383.2.a.1, 428)

La forme de la 164 avec un coût additionnel **non standard** (tuer un gear ami, 356.7) et un
`kill` ciblé. 357.2.a : le coût est payé même si la mort est remplacée. Attendue entrée par la 164
ou la 166 : **constater d'abord**.

## 2. Deathgrip — « *Kill a friendly unit to give +[M] equal to its Might to another friendly unit this turn. Draw 1* » (204.3.b, 740.4.a.1, 355.10.c.1, 355.16, 808.1.d.3, 477.3.b)

Un coût **dans l'instruction** d'un sort (740.4.a.1 : payé à la résolution). L'unité tuée n'est
**pas une cible** (355.10.c.1) ; l'autre l'est, et elle ne peut pas être celle qu'on tuera (355.16).
Le montant est la Might de l'unité tuée, **notée avant** sa mort (`stat_ref`, le refus — la note de
la 165). Si le kill est impossible, pas d'effet (203.3) — mais « Draw 1 » est une instruction à
part, qui s'exécute. `[Reaction]` écrit.

## 3. Rally the Troops — « *When a friendly unit is played this turn, buff it. Draw 1* » (390.2, 391, 392, 419.4.a, 426.1.b)

Un **Delayed Trigger** (390.2) créé par le sort, actif jusqu'à la fin du tour, indépendant de toute
source sur le Board (392). « it » est l'unité dont le jeu a déclenché — la liaison de l'événement,
pas la source (`determiner:self`, mauvaise lecture). 419.4.a : déclenché quand le jeu est
**complété**. `[Action]` écrit. La carte est dans les deux listes Lux Infinite.

## 4. Unsung Hero — « *[Deathknell] — If I was [Mighty], draw 2* » (808.1.d.3, 708, 710)

La note de mort de Lonely Poro (165), lue sur la **Might courante** au moment de la mort (710, pas
711 : la carte était sur le Board). Attendue entrée par la 165 : constater.

## 5. Soraka, Wanderer — « *I must be assigned combat damage last. — If another unit you control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it* » (465.2.c.6, 465.2.c.7, 826, 370.4, 373.2, 374, 455)

Deux capacités. La première est une contrainte d'assignation (465.2.c.6) : c'est le texte de
`[Backline]` (826) écrit en toutes lettres — `AssignmentKeyword` existe, vérifier que la grammaire
les fait converger. La seconde est un remplacement de mort **obligatoire** et **conditionnel** :
même lieu, autre unité du contrôleur, Might strictement inférieure. **370.4 cite cette carte** :
elle s'applique aux morts simultanées à la sienne. **373.2 aussi** : un remplacement ne s'applique
qu'en **une séquence** sur un ensemble d'événements simultanés. `DeathReplacementShape` lit les
remplacements sans condition ; la condition est le refus. La comparaison de Might se fait au moment
de l'événement.

## 6. Xin Zhao, Vigilant — « *I enter ready if you have two or more other units in your base* » (369.3, 364.3.a, 805.6)

Un remplacement d'entrée conditionnel (369.3, l'exemple de Master Yi) : la condition compte les
**autres** unités du contrôleur à sa **Base**, lue au moment où l'unité entre. `EntryStateShape`
existe ; la condition d'existence bornée à une zone est le refus. `[Tank]` écrit.

## 7. Azir, Sovereign — « *When I attack, you may move any number of your token units to this battlefield* » (383.4.e, 383.3.a, 355.13, 185.1, 449.1, 450)

La sélection « any number » de la 165, filtrée par la nature **jeton** (185.1) et le contrôle,
vers le battlefield de la source. Les unités qui arrivent pendant un Combat : relire 464 au
lancement pour savoir si elles reçoivent une désignation — ne pas le supposer. `[Accelerate]`
écrit. La carte est dans deux listes.

## 8. Danger Zone — « *Give your Mechs +1 [M] this turn* » (355.10.d, 477.3.b, 820.1.d)

Un `modifier` collectif filtré par tag seul (la 166, Bubble Bot) : aucun choix, aucune cible
(355.10.d). L'ensemble est matérialisé à l'application (`AffectedObjects`, la 56) : un Mech joué
après n'en profite pas. `[Reaction]`, `[Repeat] [1][A]` écrits.

## 9. Relentless Pursuit — « *Move a friendly unit. You may attach an Equipment with the same controller to it. This turn, that unit has "When I conquer, you may move me to my base"* » (420.1, 434, 383.3.a.3, 390.4, 477.2.a)

Trois instructions : un Move ciblé (destination au choix, 449.1), une attache **optionnelle**
décidée à la résolution (383.3.a.3 par analogie : un « may » en cours d'effet) avec la relation
« same controller » d'Angle Shot (164), et l'octroi d'une **capacité déclenchée** pour le tour
(477.2.a, couche 2). `BorrowedAbilitiesShape` / `ContinuousGrant` portent des mots-clefs ; une
capacité écrite entre guillemets est un texte à compiler à part et à attacher à l'unité pour la
durée. `[Action]` écrit.

## 10. Forgefire Cape — « *[Unique]. [Equip] [A]* » ; Effect Text « *When I attack or defend, deal 2 to all enemy units here* » (825.1, 825.3, 825.4, 818, 718.3)

Le refus est `unsupported_keyword:unique`. **825.4 : « Cards with Unique have no additional effects
during gameplay »** — c'est une contrainte de construction de deck (825.3.a). Le mot-clef entre donc
dans `PrintedOnlyKeyword` (ou l'équivalent : connu, sans effet de moteur) ; la contrainte de deck
est une affaire de validation de liste, hors de cette task et nommée. Cela ferme **trois** cartes
d'un coup — celle-ci, Rabadon's Deathcrown et Shurelya's Requiem (170) — à condition que leur
Effect Text compile : celui-ci est un déclencheur « attack or defend » à dégâts collectifs.

## Ce qui existe (fichiers)

- `AdditionalCostShape.php`, `CardAdditionalCost.php`, `ConditionalInstruction.php` (164) ;
- `CostGatedInstruction.php`, `RiftboundResolutionCost.php`, `DerivedStat.php`, la note de mort (165) ;
- `DelayedAbilityShape.php`, `RiftboundDelayedAbilityReader.php`, `Game/Delayed/*` ;
- `DeathReplacementShape.php`, `Game/Replacement/*`, `Game/Layers/AssignmentKeyword.php` ;
- `EntryStateShape.php`, `ExistenceConditionShape.php`, `EntryStateResolver.php` ;
- `MoveZoneShape.php`, `RiftboundTokenIdentity.php`, `Game/Combat/*` ;
- `AffectedObjects.php`, `TargetTag.php` ;
- `BorrowedAbilitiesShape.php`, `ContinuousGrantShape.php`, `ActiveEffect.php` ;
- `Game/Layers/PrintedOnlyKeyword.php`, `KeywordsResolver.php`.

## Tranches

- **T1** — les constats et les petites formes : Zaun Punk (n°1), Unsung Hero (n°4), Danger Zone
  (n°8), Forgefire Cape (n°10, `[Unique]`), Xin Zhao (n°6).
- **T2** — Deathgrip (n°2), Rally the Troops (n°3), Azir (n°7).
- **T3** — Soraka (n°5), Relentless Pursuit (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; `Azir Emperor Of The Sands` contre `Garen`
  (Deathgrip, Azir — première référence si elle n'en a pas), une paire `Lux Infinite` (Rally the
  Troops), `Rumble Champion Deck` / `Garen` (Danger Zone) ; Lux/Garen identique attendu ; 30
  parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions), et deux de plus si `[Unique]` fait entrer les cartes de la 170 en
avance. Un schéma possible (la capacité accordée pour le tour de Relentless Pursuit, si
`ActiveEffect` ne sait porter qu'un mot-clef).

## Livrée

Worktree `agent-task-169`, **opus-moteur**, 2026-10-01. **Les dix textes du dossier sont entrés, et le reliquat de la 167
avec eux** : quatre l'étaient à l'entrée (constatés), les six autres entrent, `Akshan, Mischievous` et `Bard, Mercurial` ×3
aussi, et `[Unique]` fait entrer `Rabadon's Deathcrown` et `Shurelya's Requiem` (170) en avance. SFD refusées 39 → **25**,
couverture 179 / 751 / 250 → **182 / 763 / 235** ([`#couverture-169`](#couverture-169)). Schéma d'état **1.73**
([ADR 0107](../adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md)) ; CardAst inchangé
(2.167), cinq artefacts changent.

- **T1 — constats et petites formes.** `Zaun Punk`, `Unsung Hero`, `Danger Zone`, `Azir, Sovereign` ×2 : entrés à
  l'entrée (164, 165, 166), constatés. `[Unique]` rejoint les mots-clefs ignorés du compilateur (825.3.a, 825.4,
  `RiftboundEffectCompiler` `#unique-est-une-contrainte-de-deck`) : la contrainte de construction est déjà tenue par
  `RiftboundDeckLegality`. `Forgefire Cape` entre avec son `[Equip]` (son Effect Text écoute) ; `Rabadon's Deathcrown` et
  `Shurelya's Requiem` entrent, leur `[Equip]` reste refusé tant que leur Effect Text n'est pas honoré
  (`#effect-text-honore`). `Xin Zhao, Vigilant` : « *two or more other units in your base* » est une présence bornée à
  la Base du contrôleur (`ExistenceConditionShape` `#dans-ta-base`, `BoardPopulation`, 369.3, 141.1.a.1).
- **T2 — Deathgrip, Rally the Troops, Akshan, Bard.** `Deathgrip` : la grammaire lie « *another* » à l'unité que la
  phrase tue (`EffectWrapperParser`, 355.16) ; le montant noté (165) était déjà lu. `Rally the Troops` : l'antécédent
  nu d'un déclencheur retardé (`{role: event_param}` sans `eventParam`) est l'objet du fait (`#le-it-nu`, 390.2,
  359.3.f.3) ; `Nami, Headstrong` (UNL) entre par la même forme. `Akshan, Mischievous` (⚖️ n°2 de la 167, en A) : la
  condition « *if you paid the additional cost* » couvre les trois instructions (383.2.a.1,
  `AstAssembler::foldPaidCostCondition()`), le Move va à la Base du LANCEUR (`#vers-ta-base`, 449.1), le contrôle est
  borné par la présence d'Akshan sur le Board (`#tant-que-la-source`, 477.1.a, 390.5.b — `Cleanup`
  `#rendre-le-controle`, puis la 323.7), l'Equipment s'attache à lui. `Bard, Mercurial` ×3 : la question de la 449.1
  bornée aux Battlefields open (`#un-battlefield-open`, 170.11.c), UNE case pour toutes les unités du rang
  (`#n-objets-une-case`, 355.13).
- **T3 — Soraka, Relentless Pursuit.** `Soraka, Wanderer` ×3 : « *I must be assigned combat damage last* » était déjà
  `[Backline]` (826, forme longue) ; le remplacement de mort conditionnel compare les deux Might courantes avant
  l'événement (`DeathReplacement` `#moins-de-might-que-moi`, 370.1.c), « *here* » rendu à la grammaire. `Relentless
  Pursuit` : l'attache optionnelle d'un Equipment DÉCRIT au rang lié (`#attacher-un-equipment-decrit`, 434, 740.1) et
  la capacité déclenchée accordée pour le tour (`#accordee`, 477.2.a) — un effet actif `grant_ability` adressé, écouté
  par le détecteur comme une capacité de l'unité, relu sous la section `granted`.
- **T4 — la mesure, et le gel qu'elle a trouvé** ([`#cpu-169`](#cpu-169)) : 355.16 tenue sur l'exclusion d'un rang
  antérieur (`TargetRequirement` `#lautre-que-celui-la`).
- **T5 — la documentation.** Schéma 1.73 et ADR 0107 ; `.agent/` du plugin par ancre ; aucun JS.

<a id="ecarts-169"></a>
### Écarts au cadrage, nommés

1. **Numéros** : relus au `grep -nE "^NNN\."`. La **390.4** citée pour `Relentless Pursuit` est la Delayed Passive
   Ability ; « *This turn, that unit has "…"* » est un effet de la couche Ability (477.2.a) avec une durée, lu comme
   tel. La **805.6** citée pour `Xin Zhao` est `[Accelerate]` (l'analogue « *enters ready* »), sans rôle ici. Le dépôt
   cite **383.4.a** (les Play Effects) pour « l'objet auquel le fait est arrivé » depuis la task-138
   (`#lobjet-du-fait-est-lantecedent`) ; la règle qui le dit est la **359.3.f.3** — corrigé dans ce que la task écrit,
   **nommé et non réécrit** ailleurs (une passe de citations, pas un effet de bord).
2. **Un seul commit de code pour T1 → T3** (`Task-169 T1-T3`) : le compilateur, `EffectStep` et l'exécuteur portent
   les trois tranches, et les scinder aurait demandé des états intermédiaires écrits à la main. Le gel trouvé en T4 a
   son propre commit.
3. **Le gel de la mesure** : la graine 1 d'`Azir Emperor Of The Sands`/`Garen` laissait `Deathgrip` Pending sans rien
   à payer — la seule unité amie désignée au premier rang, le second sans réponse. La 355.16 lie désormais le rang
   exclu (comme la Location et le contrôleur) ; « *up to one other* » ne contraint rien. **`Convergent Mutation`**
   (ogn-108-298) n'est plus offerte avec une seule unité amie : elle l'était, un gel latent du même ordre, antérieur.
4. **Le « you may » perdait des champs** : la reconstruction d'un pas optionnel n'énumérait ni `attachesToStep` ni
   trois autres champs écrits depuis (`#ce-que-le-you-may-perdait`) — l'attache de `Relentless Pursuit` partait sans
   Top-Most. Corrigé ; aucune carte du corpus ne change de verdict.
5. **Akshan — « *move an ENEMY unit to base* » n'est plus refusé** : `RiftboundEffectCompilerTest` tenait le refus de
   `role: controller` sur une cible ennemie (task-83, « deux lectures de base »). Le corpus écrit `controller_of_binding`
   pour « *their base* », donc `controller` n'a qu'une lecture, « *your base* » ; le test l'affirme désormais.
6. **Akshan — le contrôle reste un état de l'objet** : l'effet actif porte la fenêtre et le siège d'avant, pas une
   couche recalculée (ADR 0107). Un second changement de contrôle posé par-dessus rendrait, au départ d'Akshan, le
   siège noté au premier ; aucune carte ne pose les deux.
7. **Relentless Pursuit — la section `granted` et `borrowedCardId`** plutôt qu'un champ d'adresse neuf sur l'item :
   chaque site qui recompile un item par `borrowedCardId ?? cardId` la relit sans changer. Seul l'effet d'une carte
   adresse une capacité accordée (`grant_ability:in_ability`), et une capacité accordée autre que déclenchée garde son
   refus (`Dominus` passe de `modifier:operation:grant_ability` à `grant_ability:activated`, VEN, toujours refusée).
8. **Soraka — 370.4 et 373.2 non tenues** : le point d'interception voit une mort à la fois, et une source qui meurt
   en même temps n'est plus balayée ; la séquence unique de la 373.2 n'a pas d'occupant mesuré. Nommé dans
   `#moins-de-might-que-moi`.
9. **Deathgrip — 740.4.a.1** : le kill est le premier rang et le montant la Might notée à son départ (165) ; un kill
   ignoré (cible partie) ne note rien et le second rang ne donne rien de plus.
10. **Akshan — la condition repliée** ne l'est que pour `paid_additional_cost`, la seule tête qui précède plusieurs
    phrases au corpus ; la 383.2.a.1 vaut pour toute condition qui suit la Condition, et une autre forme se lira le
    jour où une carte l'écrira.
11. **Écran** : aucune question neuve — la case de `Bard` est l'arrêt `location`, l'attache et le « *move me* » de
    `Relentless Pursuit` des « you may » ; l'ordre des déclenchements imprime `granted[N]` comme `rules_text[N]`. Zéro
    ligne de JS, rien à consigner dans `plateau.md`.
12. **Entrées en avance** : `Rabadon's Deathcrown`, `Shurelya's Requiem` (170) ; `Nami, Headstrong` (UNL).
13. **Les listes** : `Rally the Troops` est au SIDEBOARD de `Lux Infinite 1` et au MAIN DECK de `Lux Infinite Combo`
    (paire mesurée) ; `Akshan` au SIDEBOARD d'`Ambessa Fox And Wolf` (mesurée quand même, identique) ; `Deathgrip` au
    main deck d'`Azir Emperor` (jamais joué par `deck_plan` en 30 parties) et de `Leblanc Tempo Primer` ; `Forgefire
    Cape` et `Shurelya's Requiem` au main deck d'`Ornn Poro Attack Force`.

## Mesures

<a id="releve-169"></a>
### Le relevé d'entrée — `main` `3c46a794`, avant toute ligne de code

Couverture 179 / 751 / 250 ; refusées OGN 0 / OGS 0 / SFD 39 / UNL 116 / VEN 95. Quatre cartes du dossier entrées (`Zaun
Punk`, `Unsung Hero`, `Azir, Sovereign` ×2, `Danger Zone`), six sous les refus que le lancement nommait. 4 015 tests PHP,
schéma 1.72.

<a id="couverture-169"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `3c46a794`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 179 / 751 / 250 | **182 / 763 / 235** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 39 · 209 · 39 | **42 · 220 · 25** |
| UNL | 26 · 146 · 116 | **26 · 147 · 115** |
| VEN | 21 · 112 · 95 | 21 · 112 · 95 |

Comparaison carte à carte des deux `var/set-coverage.json` — **15 cartes entrent**, une change de nom de refus :

| Set | Cartes |
|---|---|
| SFD (avec effet) | `Deathgrip`, `Rally the Troops`, `Relentless Pursuit` |
| SFD (sans effet) | `Soraka, Wanderer` ×3, `Xin Zhao, Vigilant`, `Forgefire Cape`, `Akshan, Mischievous`, `Bard, Mercurial` ×3, `Rabadon's Deathcrown`, `Shurelya's Requiem` |
| UNL | `Nami, Headstrong` |
| VEN (nom du refus) | `Dominus` : `modifier:operation:grant_ability` → `grant_ability:activated` |

**CardAst** : 5 artefacts sur 1 180 changent (`sfd-109-221`, `sfd-163-221`, `sfd-173-221`, `sfd-239-221`,
`sfd-239-star-221`), `make ast-report` identique avant/après (7 `UNRESOLVED_NODE`, aucun contexte perdu). Les 25 SFD qui
restent sont hors de ce dossier (rangs 18 à 249).

<a id="cpu-169"></a>
### Les six paires CPU — `riftbound:game:measure --no-debug`, `deck_plan`, 30 parties, graines 1..30

Le « avant » est **rejoué** sur le code de `main` `3c46a794` dans ce worktree, depuis une copie figée (`var/base169`, ses
artefacts compris). Les jeux se comptent dans `session_decisions` (`play:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task après (fois / parties) |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique | aucune |
| `Azir Emperor Of The Sands Germany Rocklho` / `Garen` | 0-30 / 13 150 / 0 | **0-30 / 13 150 / 0** — identique | `Deathgrip` 0 |
| `Lux Infinite Combo` / `Garen` | 0-30 / 21 480 / 0 | **0-30 / 22 127 / 0** | `Rally the Troops` 25 / 25 |
| `Ornn Poro Attack Force` / `Garen` | 17-13 / 19 113 / 0 | **13-17 / 18 542 / 0** | `Forgefire Cape` 12 / 12, `Shurelya's Requiem` 6 / 6 |
| `Leblanc Tempo Primer` / `Garen` | 8-22 / 17 400 / 0 | **6-24 / 18 184 / 0** | `Deathgrip` 27 / 21 |
| `Ambessa Fox And Wolf` / `Garen` | 9-21 / 16 348 / 0 | **9-21 / 16 348 / 0** — identique | aucune (`Akshan` au sideboard) |

**Chaque déplacement a sa carte**, graine par graine :

- **Lux/Garen**, **Azir Emperor/Garen**, **Ambessa/Garen** : identiques à l'unité près. `Deathgrip` n'est jamais joué
  par `deck_plan` dans la paire Azir.
- **Lux Infinite Combo/Garen** : même score, aucune graine ne change de vainqueur ; `Rally the Troops` joué 25 fois (un
  buff par unité jouée ensuite ce tour) — 647 pas de plus.
- **Ornn Poro Attack Force/Garen** : 17-13 → 13-17 ; les graines 14, 15, 20, 23, 28 passent à Garen et la 19 à Ornn,
  toutes avec `Forgefire Cape` ou `Shurelya's Requiem` joué.
- **Leblanc Tempo Primer/Garen** : 8-22 → 6-24 ; les graines 4, 5, 10 passent à Garen et la 27 à Leblanc, toutes avec
  `Deathgrip` joué (une unité amie tuée pour en grandir une autre).

**Un gel trouvé, corrigé, et la mesure rejouée** : la première passe « après » s'est arrêtée à la graine 1
d'`Azir Emperor`/`Garen` (« *left a Pending Chain Item nothing can pay* » — `Deathgrip` sur la seule unité amie,
[écart 3](#ecarts-169)). Les six paires ont été rejouées après le correctif : **0 gel sur les 180 parties « après »** (et 0 sur les 180 « avant »).
**La référence Lux/Garen du plan reste 12-18 / 21 614.**

<a id="gardes-169"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 022 tests, OK** (3 notices PHPUnit préexistantes) — 4 015 à l'entrée, +8 (`SpiritforgedRanksOneSixtyToOneNinetyTest`), −1 (la ligne `Xin Zhao` d'`EntryStateShapeTest`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make ast-report` | identique : 5 artefacts changent |
| `make test-suites-check` | vert (4 022 = somme des suites) |
| `make db-e2e` + `make js-e2e` | **98 passed** (13,6 min) ; `js-e2e-full` non rejoué — aucun plateau pré-monté, aucun JS ne bouge |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; 1 924 références, 0 cassée ; pire répertoire 106 709 / 150 000 ; index des ADR régénéré (ADR 0107) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

Rejouer la mesure : `riftbound:game:measure --no-debug --deck1=… --deck2=… --runs=30` sur la base de dev (`make db`,
puis `cache:clear --no-debug`), `docker compose exec -T php php var/set-coverage.php` (la couverture par Set).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#un-battlefield-open`, `#vers-ta-base` (neuves) ;
- `…/moteur/07-etat-dentree-replacement-retardees.md` — `#dans-ta-base`, `#moins-de-might-que-moi`, `#le-it-nu` (neuves) ;
- `…/moteur/09-banish-burn-zones-controle.md` — `#tant-que-la-source` (neuve) ;
- `…/moteur/10-ciblage.md` — `#another-que-lunite-tuee`, `#attacher-un-equipment-decrit` (neuves) ;
- `…/moteur/14-couts-additionnels.md` — `#la-condition-couvre-tout-leffet` (neuve) ;
- `…/moteur/16-grain-du-refus-et-declenchements.md` — `#accordee`, `#unique-sans-effet` (neuves) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.73** de la table des versions ([ADR 0107](../adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md)) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ;
- `src/Plugin/Riftbound/.agent/plateau.md` : rien (aucune question neuve) ; `.agent/*.md` racine (`@`-importés) : **rien**.
