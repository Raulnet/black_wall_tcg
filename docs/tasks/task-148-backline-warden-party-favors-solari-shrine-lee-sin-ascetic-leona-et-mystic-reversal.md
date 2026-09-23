# Task 148 — `[Backline]` (826, Caitlyn + neuf compagnes), les DEUX interdits de Mageseeker Warden (355.2, 415), un choix posé à l'ADVERSAIRE (Party Favors, 355.3), un état lu au moment du fait (Solari Shrine, 423.1.a), PLUSIEURS buffs (Lee Sin Ascetic, 426.1.b.2), l'entrée sous condition de score et une passive sur les unités ENNEMIES (Leona, 469.1, 477.3.b) et le contrôle d'un Chain Item (Mystic Reversal, 329) — sept textes OGN, `ogn-068` à `ogn-080`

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
