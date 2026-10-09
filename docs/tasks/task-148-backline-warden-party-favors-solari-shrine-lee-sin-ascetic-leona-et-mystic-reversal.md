# Task 148 — `[Backline]` (826, Caitlyn + neuf compagnes), les DEUX interdits de Mageseeker Warden (355.2, 415), un choix posé à l'ADVERSAIRE (Party Favors, 355.3), un état lu au moment du fait (Solari Shrine, 423.1.a), PLUSIEURS buffs (Lee Sin Ascetic, 426.1.b.2), l'entrée sous condition de score et une passive sur les unités ENNEMIES (Leona, 469.1, 477.3.b) et le contrôle d'un Chain Item (Mystic Reversal, 329) — sept textes OGN, `ogn-068` à `ogn-080`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 19 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-23 (« Ok je confirme, a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.
>
> *(au cadrage :)* — sept ⚖️, recommandations en A ; **deux schémas possibles** (n°4 et
> n°5) qui monteraient AVEC leur ADR. Première tranche du plan 24 après la 147
> ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)).

**Cadrée le 2026-09-23, plan 24 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). Sept motifs sans parenté, chacun avec sa règle, son refus et
ses tests ; zéro JS/CSS. Les quatre restes d'OGN qui précèdent (`ogn-023` Unlicensed Armory,
`ogn-025` Blind Fury, `ogn-044` Clockwork Keeper, `ogn-048` Meditation) sont des refus NOMMÉS par
les tasks 142, 143 et 144 (un Replacement optionnel, deux trous de grammaire, un `[Exhaust]` en
coût additionnel) et ne sont pas repris ici.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `2c088c0e`, 2026-09-23 : 124/594/462, OGN 114)

| Rang | Carte | Texte | Refus | Compagnes |
|---|---|---|---|---|
| 5 | `Caitlyn, Patrolling` (ogn-068, unit 3[1] 3[M]) | *I must be assigned combat damage last. [Exhaust]: Deal damage equal to my Might to a unit at a battlefield. Use this ability only while I'm at a battlefield.* | `unsupported_keyword:backline` | **neuf** : `Soraka, Wanderer` ×3 (sfd-173, sfd-239, -star), `Enthusiastic Promoter` (unl-043), `LeBlanc, Everywhere at Once` ×2 (unl-090), `Evelynn, Entrancing` (unl-141), `Pyke, Returned` ×2 (unl-145) |
| 6 | `Mageseeker Warden` (ogn-070, unit 6[1] 5[M]) | *While I'm at a battlefield, opponents can only play units to their base. While I'm at a battlefield, spells and abilities can't ready enemy units and gear.* | `static:granted_permission:play_units_to_base` — puis `be_readied:target:each` (task-89, la seconde clause) | — |
| 7 | `Party Favors` (ogn-071, spell 3) | *Each other player chooses Cards or Runes. For each player that chooses Cards, you and that player each draw 1. For each player that chooses Runes, you and that player each channel 1 rune exhausted.* | `unsupported_node:choose_option` | `Ivern, Friend to All` ×2 (unl-177 — le contrôleur choisit un TAG, réemployé ensuite) |
| 8 | `Solari Shrine` (ogn-072, gear 3) | *When you kill a stunned enemy unit, you may exhaust this to draw 1.* | `filter.namedConditions:is_stunned:looks_back` | — |
| 9 | `Lee Sin, Ascetic` ×2 (ogn-078, unit 5[1] 5[M]) | *[Shield] [Exhaust]: Buff me. I can have any number of buffs.* | `static:granted_permission:multiple_buffs` | — |
| 10 | `Leona, Zealot` ×2 (ogn-079, unit 6[1] 6[M]) | *If an opponent's score is within 3 points of the Victory Score, I enter ready. Stunned enemy units here have -8 [M], to a minimum of 1 [M].* | `replacement:entered_board:condition:within_range` — puis la passive sur les ENNEMIS (`static:amount:range`, un camp que `friendlyGrants()` ne balaie pas) | — |
| 11 | `Mystic Reversal` (ogn-080, spell 4[3], `[Reaction]`) | *Gain control of a spell. You may make new choices for it.* | `gain_control:on_chain` (nommé par la 130) | — |

**Aucune de ces sept n'est dans une liste du corpus** sauf `Party Favors` (`Ornn Poro Attack Force`,
×2). La mesure CPU se fait donc sur Lux/Garen (non-régression) et Ornn Poro / une paire au choix,
et le reste sur des plateaux montés à la main — comme la 145 pour le Split.

## 1. `[Backline]` (826) — un mot-clef d'ORDRE d'assignation, le jumeau inversé de `[Tank]`

```
826.3.   It is functionally short for "I must be assigned lethal damage after any other unit with
         the same controller as me that does not have [Backline] during the Combat Damage step."
826.4.b. … Units with Backline are invalid assignments until all units without Backline have
         lethal damage assigned to them.
465.2.c.8-9  (l'exemple du règlement cite « Caitlyn, Patrolling with the Backline ability » face à Tank)
```

`[Tank]` est une `AssignmentKeyword` (815.3) lue par `LayersResolver::hasTank()` et appliquée par
`CombatProcess` (`:404-464`, 465.2.a-d) — dont le docblock `:65` dit en toutes lettres que
« *les contraintes que Backline … posent, en plus de Tank, ne sont pas portées* ». `[Backline]` est
la même famille à l'envers : Tank dit « moi d'abord », Backline « moi en dernier », et la 465.2.c.9
tranche leur rencontre. **Aucun schéma** : un mot-clef imprimé se relit (`PrintedCharacteristics`),
et un accordé passerait par `GrantableKeywords` comme `[Deflect]` (91) — zéro occupant accordé.

**⚖️ n°1 — Option A (recommandée)** : `AssignmentKeyword` gagne `Backline`, `LayersResolver` répond
`hasBackline()` par la même liste que `hasTank()` (imprimé + accordé), et le SITE UNIQUE de
l'assignation (`CombatProcess`) ordonne : Tank d'abord, puis les sans-mot-clef, puis Backline
(826.4.b) — une assignation qui saute un rang est refusée par sa règle (`RefusalCode`), l'aveu CPU
d'assignation suit l'ordre. L'activée de Caitlyn (« *only while I'm at a battlefield* », 377.2.b)
est déjà lue par l'OFFRE (`OrderedMainPhasePolicy` `:36-43`, `PlayCard::sourceOnBoard()` 380).
**Les neuf compagnes entrent par le même `case`** et tombent, chacune, sur SON obstacle suivant
(Soraka : un Replacement de mort `would die … instead heal` ; LeBlanc : « *don't trigger* » ;
Evelynn/Pyke : un `[Hidden]` + un autre texte) — le relevé les publie une à une.

## 2. Mageseeker Warden — deux interdits sur l'ADVERSAIRE, tant que la source est à un Battlefield (355.2, 415, 054, 363)

```
355.2.a. By default, Valid locations include the controller's Base or a Battlefield the controller controls.
054.1.   … Cards that forbid actions or effects … supersede cards that allow or permit …
```

La grammaire a rangé « *opponents can only play units to their base* » en ACCORD
(`GrantedPermission`, `PassiveAbility::grantedPermissionOf()` `:610-629`, dont le docblock dit
lui-même « *une RESTRICTION que la grammaire a rangée en accord* ») : c'est le « *only* » de la
054.2 lu à l'envers — un `played_here` qui retire TOUT sauf la Base, la forme que
`PlayPermissions::forbids()` sert depuis la 100 pour `play_to_battlefield_not_conquered_this_turn`.
Ce qui change est le CAMP (les adversaires du contrôleur de la source, 740.1.a) et la CONDITION
(« *While I'm at a battlefield* », une condition de passive relue à chaque question — 118,
`ConditionalPassiveShape`). La seconde clause est le `be_readied` que la 89 a écrit pour la portée
`self` et refusé pour `target: each` **en citant cette carte** : le site unique du Readying (415)
consulte `PermissionRestrictions`, il ne manque qu'une POPULATION (« *enemy units and gear* »,
relativement à la source) au lieu de la seule source.

**⚖️ n°2 — Option A (recommandée)** : `PassivePermission` gagne `play_units_only_to_base` (une
restriction, pas un accord ; le compilateur traduit le `granted_permission` de la grammaire vers
elle, comme `OptionalPlayShape` a ramené deux grammaires à un fait — 122), lue par
`PlayPermissions::forbids()` pour les Locations d'un adversaire ; `PassiveRestriction` gagne une
POPULATION (un `TargetRequirement`, la forme de `FriendlyGrant`) pour `be_readied`, lue par le site
du Readying sur l'objet qu'on redresse ; les deux sous la condition de la source. **Aucun schéma** :
rien ne se stocke (363). Option B : la seule première clause — la carte resterait refusée sous
`be_readied:target:each`.

## 3. Party Favors — un MODE que l'ADVERSAIRE choisit, puis deux branches (355.3, 355.10.d.2, 411.1)

« *Each other player chooses Cards or Runes* » est, en Duel, UN joueur (355.10.d.2 — la 485 ne met
qu'un adversaire en face) qui tranche entre deux branches : c'est la 355.3 (`ModeQuestion`,
`SuspensionStage::Mode`, `mode:{rang}:{k}`) posée à l'AUTRE siège (`SuspendedResolution::$seatIndex`,
la 97 : « *la première question posée à l'autre siège en pleine résolution* »), et « *For each player
that chooses X* » se lit en Duel comme LA branche retenue. Le nœud `choose_option` n'a aucune branche
dans `flattenInto()` (`RiftboundEffectCompiler.php:5778-5944`) ; la grammaire l'écrit avec un
`chooser` (`all_opponents` ici, `controller` pour Ivern) et des `for_each` sur l'option.

**⚖️ n°3 — Option A (recommandée)** : le compilateur SYNTHÉTISE un nœud `choice` à N modes — la
forme de la 129 pour « *top or bottom* » —, chaque mode portant les pas gardés par SON option, et
`ModeQuestion` gagne un SIÈGE demandé (le chooser, résolu en Duel : l'adversaire) ; l'aveu CPU
`first_mode` répond pour l'adversaire. **Ivern** (« *choose a tag among Bird, Cat, Dog, Poro* », la
valeur réemployée comme FILTRE plus loin) est la même synthèse à quatre modes, le tag substitué à
la compilation dans chaque branche — si le réemploi n'est pas un filtre, Ivern reste nommé
(`choose_option:chosen_option:{usage}`). Aucun schéma : `SuspensionStage::Mode` (1.30) et
`$seatIndex` (97) existent. Option B : un dixième arrêt `Option` — la 355.3 dit déjà la même chose.

## 4. Solari Shrine — un état LU AU MOMENT DU FAIT (423.1.a, 359.3.e.13, 124.1)

```
359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect can
            "look back" at its characteristics before it changes zones.
```

`CardInstance::moveTo()` remet `stunned` à zéro au changement de zone (124.1), le détecteur regarde
APRÈS le Cleanup, donc « *a stunned enemy unit* » sur `permanent_killed` répondrait `false` par
construction — le refus est nommé depuis la 80 (`SubjectCondition::survivesAZoneChange()`), et ce
qui le débloquerait est écrit au même endroit : « *un instantané des attributs dans `EmittedEvent`,
c'est-à-dire une montée de schéma* ». **La 1.53 a ouvert la porte** : `EventFacts` porte désormais un
BOOLÉEN (`additional_cost_paid`), donc un fait binaire mesuré y a sa place.

**⚖️ n°4 — Option A (recommandée), SCHÉMA 1.56 + ADR** : `EventFacts` gagne `stunned` (423.1.a),
posé par le site unique du Kill (`Kill::perform()`, AVANT `moveTo()` — la stance du `reveal` de
la 421.4, « *would* ») sur le cri `permanent_killed`, ABSENT quand l'objet n'était pas Stunned, et
lu par `SubjectCondition::Stunned` au look-back au lieu de refuser. `buffed` (705) reste NOMMÉ et
non écrit : zéro occupant au corpus sur un fait de look-back. Option B : rien — la carte reste dehors
avec sa raison.

## 5. Lee Sin, Ascetic — PLUSIEURS Buffs (426.1.b.2, 703, 704)

```
426.1.b.2. Some effects may grant a Game Object permission to be Buffed multiple times. Such an
           effect ignores this restriction.
```

`CardInstance::$buffed` est un BOOLÉEN (« *la 702.3 borne un compte à un* », `#un-booleen`, schéma
1.17) : aucune relecture ne peut distinguer un buff de N. La permission est déjà nommée des deux
côtés (`GrantedPermission::multiple_buffs`, refusé dans `PassiveAbility::grantedPermissionOf()`).

**⚖️ n°5 — Option A (recommandée), SCHÉMA 1.57 + ADR** : `buffed: bool` devient `buffs: int` — la
seule ligne de la table des versions après la 1.49 où une clef change de FORME, et la lecture d'un
payload 1.56 est EXACTE : `buffed: true` = un compteur, `false` = zéro. `isBuffed()` = `buffs > 0`,
`Buff` n'ajoute au-delà de un QUE si la permission est accordée à l'objet (426.1.b.2, relue —
363), `spendBuff()` décrémente, la couche 703 compte `+1 [M]` par compteur, `is_buffed` (76) et
`FriendlyGrant::$state` (145) ne bougent pas. Option B : un second champ `extraBuffs` — deux
vérités pour un compte.

## 6. Leona, Zealot — une condition d'entrée sur le SCORE, et une passive sur les unités ENNEMIES avec un plancher (469.1, 359.2.c, 477.3.b, 740.1.a)

La première clause est le TROISIÈME appelant de `NearVictoryShape` (140 — `conditional` et
`cost_modifier` la lisent déjà ; `EntryStateShape::conditionIn()` `:366-399` ne connaît que trois
lecteurs) : **une ligne**, aucun schéma. La seconde est double : « *Stunned enemy units here* » est
une passive qui vise les ENNEMIS — or `LayersResolver::friendlyGrants()` `#chaque-ami` ne balaie que
le camp de la source (la 131 a refusé `Forbidding Waste` pour « *un second périmètre de collecte* »)
— et « *to a minimum of 1* » sur une passive est ce que la 92 a nommé `static:amount:range`, « *zéro
occupant* » : Leona en est le premier.

```
477.3.b. When an arithmetic effect from a source that is not a passive ability has a limitation
         that applies, it is limited at the time of its application …
```

Lue à l'envers : une passive n'est PAS snapshottée, sa limitation se relit à chaque passe du point
fixe (476) — `min(8, Might − 1)` recalculé, ce que `FriendlyGrant` sait faire pour sa condition
et son état (145). **⚖️ n°6 — Option A (recommandée)** : `EntryStateShape` gagne `NearVictoryShape` ;
`FriendlyGrant` gagne un CAMP (`controller: enemy`, 740.1.a, lu sur la population de l'AUTRE siège
par le même `BoardPopulation`) et un `minimum` relu à chaque passe ; la collecte de
`LayersResolver` visite les grants des deux Boards pour l'objet calculé (le périmètre que la 131
nommait) — `Forbidding Waste` (les DEUX camps) entre par ricochet ou reste nommé, mesuré. Aucun
schéma. Option B : la condition d'entrée seule — la carte resterait refusée sur sa passive.

## 7. Mystic Reversal — le contrôle d'un CHAIN ITEM, et des choix qu'on REFAIT (329, 355.15, 189)

La 130 l'a nommé (`gain_control:on_chain`, « *un chantier de Chain* ») : la cible est un Chain Item
(355.9.a.2), qui a son contrôleur (329 — `ChainItem::$controllerIndex`) et des choix FIGÉS (355.15).
« *You may make new choices for it* » demande de ROUVRIR l'étape 2 sur un item finalisé — cibles,
modes, coûts additionnels déclarés — pour un autre siège, puis de le refermer. Zéro deck, zéro
compagne.

**⚖️ n°7 — Option A (recommandée)** : NOMMÉ et non écrit dans cette task, avec ce qui le
débloquerait — `ChainItem::transferControl()` (329) plus la réouverture de l'étape 2 par les
énumérateurs existants (`RiftboundTargetChoice`, `RiftboundModeChoice`) au nom du nouveau
contrôleur ; le refus reste `gain_control:on_chain`. Option B : l'écrire ici — une tranche à elle
(un arrêt de RE-finalisation qui n'existe pas), sur une carte que personne ne joue. C'est la
stance de la 144 pour Twisted Fate ; l'ADR 0074 §2 ne l'interdit pas : la carte reste à son rang,
nommée, et son chantier est cadré.

## Ce qui existe, `fichier:ligne`

- `Game/Combat/CombatProcess.php:65,404-464` (465.2, Tank lu, Backline nommé), `Game/Layers/
  AssignmentKeyword`, `LayersResolver::hasTank()`, `RiftboundEffectCompiler::assertIgnorableKeyword()`
  `:4496-4569` ; `Game/Play/ActivationRestriction.php:78-136` ;
- `Service/GameSetup/PassiveAbility.php:610-629` (`grantedPermissionOf()`), `Game/Layers/
  GrantedPermission.php:65-70`, `Game/Layers/PassivePermission.php:75-158`, `Game/Play/
  PlayPermissions.php` (`forbids()`, 054.2), `PermissionRestrictions`, le site du Readying (415) ;
- `RiftboundEffectCompiler::flattenInto()` `:5778-5944`, `Game/Effect/ModeQuestion`,
  `RiftboundModeChoice`, `SuspendedResolution::$seatIndex` (97), `EffectStep::$byEachSeat` (107) ;
  `Ast/Grammar/SequenceEffectParser.php:4757` (le nœud `choose_option`, `chooser`) ;
- `RiftboundEffectCompiler::subjectConditions()` `:4340-4366` (le refus `looks_back`), `Game/Trigger/
  SubjectCondition.php:38-84`, `EmittedEvent::$facts` (1.42, 1.53 booléen), `Game/Action/Kill.php`,
  `CardInstance::moveTo()` `:458-467` ;
- `Game/CardInstance.php:86,104,582-612,637` (`$buffed`, `#un-booleen`, `spendBuff()`),
  `Game/Action/Buff.php`, la couche 703 dans `LayersResolver` ;
- `Service/GameSetup/EntryStateShape.php:366-399`, `NearVictoryShape.php` (140),
  `Game/Layers/FriendlyGrant.php:104-154` (`$condition`, `$sourceOnly`, `$tags`, `$state`),
  `LayersResolver::friendlyGrants()` `#chaque-ami`, `ModifierInstruction::$minimum` (92) ;
- `RiftboundEffectCompiler::assertControlsABoardObject()` `:10459-10500`, `Game/Chain/ChainItem.php:
  24,147-164` (`$controllerIndex`, `$choices`).

## Tranches

- **T1** — Backline (⚖️ n°1), Warden (⚖️ n°2), Leona (⚖️ n°6) : trois lectures sans schéma, les
  neuf compagnes relevées une à une.
- **T2** — Party Favors et Ivern (⚖️ n°3) : le mode posé à l'adversaire.
- **T3** — Solari Shrine (⚖️ n°4, schéma 1.56 + ADR) puis Lee Sin (⚖️ n°5, schéma 1.57 + ADR) —
  les numéros se lisent sur `main` au lancement (la 147 peut prendre le 1.56).
- **T4 — la mesure** : couverture globale ET par Set (base **124/594/462**, OGS 0 / OGN 114 /
  SFD 112 / UNL 126 / VEN 110), Lux/Garen (**10-20 / 18 622**), `Ornn Poro Attack Force` / une
  paire, 30 parties, 0 gel, la somme close des sept textes et des onze compagnes, `make db-e2e`,
  `make js-e2e` ; Mystic Reversal nommé (⚖️ n°7). Sections du plugin dans leur fichier de
  mécanique, `make moteur-index GAME=riftbound`, `make adr-index`, `make measures-index`,
  `make rules-index GAME=riftbound`.

## Sortie attendue

−6 textes OGN au moins (Caitlyn, Warden, Party Favors, Solari Shrine, Lee Sin ×2, Leona ×2 = 8
impressions), plus ce que Backline et Ivern emmènent ; deux schémas ; Mystic Reversal nommé avec son
chantier ; les écarts publiés (les compagnes de Backline et leur obstacle suivant, Forbidding Waste).

## Livrée

<a id="livree"></a>
**Livrée le 2026-09-23 en quatre tranches** (`931e9f10` T1, `528cf56b` T2, `eb5d0570` T3a,
`c715a3eb` T3b, T4 la mesure), **deux schémas et leurs ADR** — **1.57**
([ADR 0080](../adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md)) et **1.58**
([ADR 0081](../adr/0081-schema-1-58-plusieurs-buffs.md)) —, **aucune ligne de JS ni de CSS**, et la
grammaire **ne bouge pas** : `choose_option` est SYNTHÉTISÉ par le compilateur, aucun artefact à
régénérer. Les numéros de schéma sont ceux de `main` au lancement : la 147 avait pris la 1.56.

| # | Texte | Ce qui est écrit | ⚖️ |
|---|---|---|---|
| 1 | `[Backline]` (826) | `AssignmentKeyword::Backline`, `LayersResolver::hasBackline()` (les trois sources de `hasTank()`), `CombatProcess::inAssignmentOrder()` : Tank, les autres, Backline (465.2.c.6) ; Tank + Backline se range sous Tank (465.2.c.8, convention nommée) | n°1, A |
| 2 | `Mageseeker Warden` | `PassivePermission::PlayUnitsOnlyToBase` — la restriction que la grammaire range en accord, lue par `PlayPermissions::forbids()` (et le jeu depuis la face cachée) ; `be_readied` sur une POPULATION (`PassiveRestriction::$cardTypes`, « *units and gear* »), lue par `Ready` **sous un effet seulement** ; les deux sous « *While I'm at a battlefield* » | n°2, A |
| 3 | `Party Favors` | `OptionChoiceShape` synthétise `choose_option` en `choice` à N modes ; `ModeQuestion::$askedToAnOpponent` ; l'arrêt `Mode` s'ouvre au siège d'en face puis se referme, le Process of Play reprend chez le contrôleur ; « *you and that player each* » = `each_player` en Duel | n°3, A |
| 4 | `Solari Shrine` | `EventFacts::stunned` posé par `Kill::announce()` avant `moveTo()`, relu au look-back — **schéma 1.57** | n°4, A |
| 5 | `Lee Sin, Ascetic` ×2 | `buffed: bool` → `buffs: int`, `GrantedPermission::MultipleBuffs` relue par `Buff::place()` — **schéma 1.58** | n°5, A |
| 6 | `Leona, Zealot` ×2 | `EntryStateShape` gagne `NearVictoryShape` ; `FriendlyGrant::$enemyOnly` (la collecte visite l'autre Board) et `FriendlyGrant::$minimum` (relu à chaque passe) | n°6, A |
| 7 | `Mystic Reversal` | **NOMMÉ, non écrit** (`#mystic-reversal`) | n°7, A |

<a id="ecarts"></a>
### Les écarts au cadrage, nommés

- **`Caitlyn, Patrolling` ne passait PAS par son seul mot-clef** : le cadrage lisait sa borne
  d'usage (« *Use this ability only while I'm at a battlefield* ») comme déjà servie par l'offre.
  Elle ne l'était pas — la grammaire l'écrit en QUEUE d'effet (`restrict_permission:
  activate_this_ability`), refusée sous `modifier:permission:activate_this_ability`. La T1 la lit en
  `ActivationRestriction::AtABattlefield` (377.2.b), avec son verdict (`not_at_a_battlefield`) et son
  refus doublé (`source_not_at_a_battlefield`) ; **`Xerath, Freed` et `Ultrasoft Poro`, qui butaient
  sur la même forme, entrent avec elle**. `Hungry Wolf` (une condition de tour) garde le refus ;
- **Party Favors se tranche à l'étape 2 et non en résolution** (`OptionChoiceShape` `#le-moment`) :
  le ⚖️ n°3 a retenu le mode, et ce qui change est un MOMENT — l'adversaire décide avant la fenêtre de
  la 359.3.c. Aucune carte du corpus ne réagit à ce choix ;
- **Party Favors n'est jouée dans AUCUNE partie CPU** : ses deux exemplaires sont au **Sideboard**
  d'`Ornn Poro Attack Force`, donc la paire mesurée ne peut pas la tirer ;
- **la population de `be_readied` n'est lue que sous un EFFET** : la grammaire n'écrit pas « *spells
  and abilities* », et c'est la PORTÉE qui porte la distinction (`PassivePermission`
  `#seulement-sur-soi`) — l'Awakening Phase redresse toujours les unités d'en face ;
- **aucun `RefusalCode` d'assignation** : le cadrage prévoyait qu'une assignation qui saute un rang
  soit refusée par sa règle ; l'assignation est un pas du MOTEUR, personne ne l'envoie ;
- **`Forbidding Waste` reste dehors** : ses deux camps (`controller: null`) visent un périmètre que la
  collecte ne balaie pas (la carte d'un LIEU), et son premier refus reste
  `condition:alone:controller:any`.

<a id="mystic-reversal"></a>
### Mystic Reversal — nommé, pas écrit (⚖️ n°7)

« *Gain control of a spell. You may make new choices for it.* » garde son refus
`gain_control:on_chain`. Ce qui le débloquerait est un chantier de Chain à lui : `ChainItem::
transferControl()` (329 — l'item a son propre contrôleur) **plus** la réouverture de l'étape 2 d'un
item FINALISÉ — cibles, modes, coûts additionnels déclarés, tous figés par la 355.15 — au nom du
nouveau contrôleur, par les énumérateurs existants (`RiftboundTargetChoice`, `RiftboundModeChoice`),
puis sa re-finalisation. C'est un arrêt qui n'existe pas (on ne revient jamais d'un item Finalized
vers l'étape 2), sur une carte qu'aucune des 37 listes ne porte.

## Mesures

<a id="mesures"></a>

<a id="couverture-148"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`0be3e916`) | après | écart |
|---|---|---|---|
| jouables avec effet | 124 | **125** | +1 |
| exécutables sans effet | 594 | **604** | +10 |
| **refusées** | **462** | **451** | **−11** |
| déclencheurs neutralisés | 4 | 4 | 0 |

<a id="couverture-par-set-148"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| **OGN Origins** | 353 | 50 | 197 | 114 | **106** (−8) |
| SFD Spiritforged | 287 | 25 | 150 | 112 | **112** |
| UNL Unleashed | 288 | 23 | 142 | 126 | **123** (−3) |
| VEN Vendetta | 228 | 18 | 100 | 110 | **110** |

<a id="somme-close-148"></a>
### La somme close — les sept textes et leurs compagnes, carte par carte

| Carte | Avant | Après |
|---|---|---|
| `Caitlyn, Patrolling` (ogn-068) | `unsupported_keyword:backline` | **entre** (la borne d'usage de queue, `#ecarts`) |
| `Mageseeker Warden` (ogn-070) | `static:granted_permission:play_units_to_base` | **entre** |
| `Party Favors` (ogn-071) | `unsupported_node:choose_option` | **entre** |
| `Solari Shrine` (ogn-072) | `filter.namedConditions:is_stunned:looks_back` | **entre** |
| `Lee Sin, Ascetic` ×2 (ogn-078, 078a) | `static:granted_permission:multiple_buffs` | **entrent** |
| `Leona, Zealot` ×2 (ogn-079, 079a) | `replacement:entered_board:condition:within_range` | **entrent** |
| `Mystic Reversal` (ogn-080) | `gain_control:on_chain` | **inchangé — nommé** (`#mystic-reversal`) |
| `Enthusiastic Promoter` (unl-043) | `unsupported_keyword:backline` | **entre** |
| `Soraka, Wanderer` ×3 (sfd-173, sfd-239, -star) | `unsupported_keyword:backline` | `unsupported_ability:would_instead:die:condition` |
| `LeBlanc, Everywhere at Once` ×2 (unl-090, 090a) | `unsupported_keyword:backline` | `unsupported_ability:static:trigger_suppressor` |
| `Evelynn, Entrancing` (unl-141) | `unsupported_keyword:backline` | `targeting_effect:optional:move:filter:namedConditions:is_different_location` |
| `Pyke, Returned` ×2 (unl-145, 145a) | `unsupported_keyword:backline` | `trigger_subject_unknown:filtered/unrecorded` |
| `Ivern, Friend to All` ×2 (unl-177, 177a) | `unsupported_node:choose_option` | `unsupported_node:choose_option:chosen_option:grant_tag` |
| `Xerath, Freed` (unl-026) | `modifier:permission:activate_this_ability` | **entre** (hors cadrage, la même forme que Caitlyn) |
| `Ultrasoft Poro` (unl-160) | `modifier:permission:activate_this_ability` | **entre** (idem) |

**Onze impressions entrent** (8 OGN, 3 UNL), **huit compagnes de Backline sur neuf** tombent sur leur
obstacle suivant — une seule entre, `Enthusiastic Promoter` —, et `Mystic Reversal` reste à son rang
avec son chantier écrit.

<a id="cpu-148"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=dev`

```bash
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Ornn Poro Attack Force" --deck2="Lux Proving Grounds" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Vi Champion Deck" --deck2="Best Of Ivern Rqutrecht" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Vex Champion Deck" --deck2="Lux Proving Grounds" --runs=30
```

Les « avant » sont rejoués sur le code de `0be3e916` (`git checkout 0be3e916 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Command`, la même base,
les mêmes artefacts, puis restauré). **Aucune des sept cartes cadrées n'est au main deck d'une
liste** : `Party Favors` ×2 est au **Sideboard** d'`Ornn Poro Attack Force`. Les deux paires de plus
portent trois ENTRANTES de ce chantier — `Xerath, Freed` (`Vi Champion Deck`), `Ultrasoft Poro`
(`Best Of Ivern Rqutrecht`), `Enthusiastic Promoter` (`Vex Champion Deck`).

| | Lux / Garen | Ornn Poro / Lux | Vi / Ivern | Vex / Lux |
|---|---|---|---|---|
| Victoires avant → après | 10 / 20 → **10 / 20** | 7 / 23 → **7 / 23** | 17 / 13 → **16 / 14** | 0 / 30 → **0 / 30** |
| Pas avant → après | 18 622 → **18 622** | 22 654 → **22 654** | 14 190 → **14 214** | 13 876 → **13 933** |
| Cartes jouées avant → après | 1 078 → **1 078** | 1 142 → **1 142** | 592 → **607** | 745 → **751** |
| Demi-tours après (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | 17 / 38 / 24.3 / 4.5 | 17 / 29 / 21.7 / 2.9 | 17 / 27 / 20.7 / 2.9 |
| Terminées / gels / exceptions | 30/30 · 0 · 0 | 30/30 · 0 · 0 | 30/30 · 0 · 0 | 30/30 · 0 · 0 |

**LA PAIRE DE RÉFÉRENCE ET ORNN NE BOUGENT D'AUCUN PAS**, graine par graine (Lux / Garen : « *Par
graine : 17,21,25,22,18,20,19,23,33,…* » identique ; Ornn : « *17,28,31,25,32,…* » identique) — le
résultat attendu, aucune de leurs cartes jouées n'étant touchée. **`Vi / Ivern` bouge** : `Xerath,
Freed` et `Ultrasoft Poro` s'activent désormais (+15 cartes jouées), et cinq graines changent de
longueur (1 : 27 → 19, 6 : 24 → 22, 8 : 23 → 21, 10 : 22 → 26, 29 : 22 → 21). **`Vex / Lux` ne change
aucune longueur** (« *17,22,23,21,18,…* » identique) et joue 6 cartes de plus : `Enthusiastic
Promoter` est posé.

<a id="batteries-148"></a>
### Les batteries

| Garde | Résultat |
|---|---|
| `make test` | **3 656 tests, 60 856 assertions, OK** — 3 notices PHPUnit préexistantes |
| `make test-suites-check` | 3 656 = la somme des suites |
| `make stan` / `make cs` | aucune erreur / 0 fichier corrigé |
| `make rules-check` | vert |
| `make check-anchors` | 0 référence cassée |
| `make moteur-check GAME=riftbound` | l'index correspond |
| `make adr-index` | 82 ADR, aucun diff |
| `make db-e2e` puis `make js-e2e` | **68 passed** (10,5 min) |

## Journal des .agent

**`.agent/moteur.md` et `.agent/database.md` racine ne reçoivent rien** (ADR 0076). Les sections
vivent dans le plugin, au présent, une ancre par section neuve :

- **`moteur/18-charge-utile-et-structure-du-tour.md`** gagne `#backline` (826, 465.2.c.6) et
  `#un-camp-ennemi-et-un-plancher` (740.1.a, 477.3.b) avant `#le-snapshotting`, dont la phrase sur une
  passive limitée est réécrite au présent ;
- **`moteur/13-permissions.md`** gagne `#le-only-dun-adversaire` (054.2, 415) et `#plusieurs-buffs`
  (426.1.b.2, schéma 1.58) ; la phrase sur `activate_this_ability` renvoie à la borne d'usage ;
- **`moteur/16-grain-du-refus-et-declenchements.md`** gagne `#la-borne-en-queue-deffet` (377.2.b) ;
- **`moteur/05-destinations-modes-et-retrait.md`** gagne `#un-mode-pose-a-ladversaire` (355.3, 485) ;
- **`moteur/17-sujet-des-declenchements.md`** gagne `#un-etat-note-par-le-fait` (423.1.a, schéma
  1.57) ; `#le-sujet-est-un-objet` dit au présent ce qui en est sorti.

**`database.md`** (plugin) gagne les lignes **1.57** et **1.58**. **`plateau.md`** consigne trois
remontées, zéro ligne de JS : le compte de Buffs non servi (`#unite-blessee`), le mode posé à
l'adversaire et les deux identifiants sans phrase (`#un-mode-a-lautre-siege`).

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`), `docs/adr/README.md` (`make adr-index`) et
l'index du règlement (`make rules-index GAME=riftbound`).
