# Task 89 — les PASSIVES qui RETIRENT un droit (757-758, 054) : « *I can't be chosen by enemy spells and abilities* », « *Units can't move to base* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 11 (après la 88) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec recommandation, dont un de
GRAMMAIRE qui précède tout ; deux tranchés par la règle.** Zéro JS/CSS ; **le schéma Boardgame ne
monte pas** (une passive se relit, jamais ne se stocke — la stance de la 84) ; **le schéma CardAst
monte** (T1).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

| ligne | cartes | seul obstacle |
|---|---|---|
| `unsupported_ability:static:operation:restrict_permission` | 17 | 16 |
| `unsupported_ability:static:level:operation:restrict_permission` | 2 (Master Yi, Unstoppable ×2) | 2 |
| `unsupported_node:modifier:permission:{id}` — les six d'EFFET éclatés par la task-76 | 6 | 6 |

**24 lignes de cartes, 22 identifiants, 13 permissions distinctes.** Le refus part d'un seul site
(`ContinuousGrantShape.php:173` : tout ce qui n'est pas `grant_keyword` est refusé sous
`operation:{op}`) — les 16 passives butent donc **avant** `PassiveAbility::friendlyGrantsIn()`, qui
ne connaît que deux formes (un accord de Might, un mot-clef) et jamais la portée `self`.
Classées par PERMISSION, parce que c'est le LECTEUR qui décide ce que chacune coûte :

| permission | cartes | portée | lecteur naturel |
|---|---|---|---|
| **`chosen_by_enemy_spells`** (757-758) | Ruin Runner `sfd-105-221`, Akali, Silent `ven-038-166`/`ven-038a-166` (« *unless I'm in combat* »), Master Yi `unl-059-219`/`unl-059a-219` (`[Level 16]`), Alpha Wildclaw `unl-057-219` (« *Your units here with less Might than me* »), Twilight Shroud `ven-031-166` (un EFFET, « *this turn* ») | `self`, `self` sous niveau, amies filtrées, une cible liée | `RiftboundTargetView::admits()` — la 355.9.b : « *not a valid target … even if it meets other targeting restrictions* » |
| **`move_to_base`**, **`move_from_here_to_base`** | Determined Sentry `unl-111-219` (`self`), Minotaur Reckoner `sfd-014-221` (« *Units* », les DEUX camps), Vilemaw's Lair `ogn-295-298` (« *from here* ») | self / toutes | `StandardMove::destinations()` **ET** `destinationsByInstruction()` — la 359.3.e.6 cite Vilemaw's Lair : un Move par effet vers la Base « *will be ignored* » |
| **`played_here`**, **`play_to_battlefield_not_conquered_this_turn`** | Rockfall Path `sfd-216-221`, Perched Grimwyrm `sfd-015-221` (« *only to a battlefield you conquered this turn* », 054.2) | toutes / self | `RiftboundPlayableCards::locationsFor()` (355.2.a) ; le registre du tour (`Conquer`) pour la seconde |
| **`deal_combat_damage`** | Galio `unl-171-219` (`self`), Sacred Protector `ven-129-166` (« *unless I'm at a battlefield with exactly one other unit you control* »), Vilemaw `unl-060-219`/`unl-060a-219` (« *Enemy units here with less Might than me* ») | self / ennemies filtrées | la SOMME de la 465.2.a/b — le site que `stunned` (423.1.b) lit déjà |
| **`score_points`** | Tianna Crownguard `sfd-060-221` (« *While I'm at a battlefield, opponents can't score points* » — la SEULE dont la condition « *while* » est portée par le nœud) | `all_opponents` | les sites de la 469 |
| **`multiple_buffs`** | le token Buff `unl-t04` (« *A unit may have no more than one buff* ») | toutes | `Buff` — la 704, déjà écrite ? à mesurer |
| **`be_countered`** | Decree of Rage `ven-015-166` (un EFFET sur `self`) | l'item lui-même | `Counter::perform()` |
| **`play_cards`**, **`play_spells`** | Brynhir Thundersong `ogn-026-298`, Lilting Lullaby `unl-190-219` (des EFFETS sur un JOUEUR, « *this turn* ») | `all_opponents`, `controller_of_binding` | aucun porteur — un `ActiveEffect` vit sur un objet |
| **`activate_this_ability`** | Hungry Wolf `ven-125-166`, Xerath, Freed `unl-026-219` (« *Use only while/if…* ») | self | c'est une **use restriction** (377.2.b, `restricted`), rangée sous le mauvais mot par la grammaire |
| **`revealed_here`** | Noxus Saboteur `ogn-018-298` (« *opponents' [Hidden] cards* ») | ennemies | le Hide (811) n'a aucun producteur |

```
054.    "Can't beats Can"
054.1.  Cards that forbid actions or effects, as a broad method of determination, supersede cards
        that allow or permit that same action or effect.
054.2.  If a card specifies that an action can "only" be performed under certain circumstances, it
        cannot be performed under any other circumstances.
757.    Some Game Effects declare that a Game Object can't be chosen by a certain set of spells and
        abilities. Those effects designate the Game Object as Untargetable.
758.    Untargetable Game Objects are not legal targets for the indicated spells and abilities.
758.1.  If a Game Object becomes untargetable for a spell or ability after becoming its target and
        before it resolves, the spell or ability will mistarget on resolution.
758.2.a. … Example: Alpha Wildclaw and Vilemaw are controlled by the same player …
355.9.b. … A unit that reads "I can't be chosen by enemy spells or abilities." is not a valid
        target for any enemy spell or ability, even if it meets other targeting restrictions.
359.3.e.6. … A player plays Ride the Wind choosing to move their unit at Vilemaw's Lair to base
        … the move instruction will be ignored because Vilemaw's restriction makes the instruction
        impossible.
```

Le règlement cite **nommément** trois cartes de ce relevé (Ruin Runner 757.1, Alpha Wildclaw et
Vilemaw 758.2.a, Vilemaw's Lair 359.3.e.6). Le titre « 756. Untargetability » est un titre nu ; les
règles sont 757 et 758 — les citer sous « 756 » est l'erreur que `.agent/moteur.md` porte
aujourd'hui, à corriger au passage.

<a id="unless-perdu"></a>
**⚠️ DEUX CARTES ONT PERDU LEUR EXCEPTION À LA GRAMMAIRE, et c'est ce qui borne la task.** Akali
(« *unless I'm in combat* ») et Sacred Protector (« *unless I'm at a battlefield with exactly one
other unit you control* ») portent `condition: null` dans leur artefact, là où Tianna (« *While
I'm at a battlefield* ») porte la sienne. Un moteur qui lirait ces deux nœuds appliquerait la
restriction **en permanence** — PLUS que la carte, ce que `#grain-action` interdit — et rien dans
l'artefact ne dit que la clause a été perdue. C'est le piège que `docs/CARDAST.md` décrit :
structurellement valide, sémantiquement faux, invisible aux trois rapports. **La T1 est donc une
tranche de grammaire, avant toute ligne de moteur.**

## Mesure d'entrée (à rejouer)

Coverage **54 / 308 / 818** ; les trois lignes ci-dessus avec leurs cartes ; `grep -ci 'unless'`
sur `cards.normalized.json` (COMBIEN de cartes impriment une exception, et combien d'artefacts la
portent — la mesure de T1) ; pour les 24, le second obstacle (sonde) ; `game:measure` Lux/Garen
(référence 21-9 — aucune des 22 dans ces listes) et **`Best Of Ivern Rqutrecht`** (Vilemaw,
Vilemaw's Lair, Rockfall Path) contre `Vex Champion Deck` (référence de la 83 : 15-15, 8 758 pas) ;
Ruin Runner est dans `Ambessa Fox And Wolf` et `Renekton Draft`.

## Ce qui existe, `fichier:ligne`

- `CardAst.schema.json:3150-3156` (`grant_permission` / `restrict_permission`), `:3289-3325`
  (`permissionId`, 32 valeurs fermées), `:3333` (« *'can't'/'don't'/'must not' → restrict_permission* »),
  `:3350` (couche Ability — cité « 468-475 », périmé, les couches sont 473-480) ;
- `ContinuousGrantShape.php:173-175` — le refus ; `PassiveAbility.php:265-304` `friendlyGrantsIn()`,
  `#pas-la-portee-self` `:50-88` ; `LevelAbility::grantsIn()` `:121-127` ; `FriendlyGrant` avec
  `condition` et `sourceOnly` (task-84, relu à chaque calcul) — le MODÈLE d'une passive dérivée ;
- `RiftboundEffectCompiler::restrictionModifier()` `:5583-5623` — la seule permission d'EFFET
  lisible (`RestrictedPermission::tryFrom()`), le docblock `:5558-5577` qui nomme les six autres ;
- `RestrictedPermission.php:45-57` — UNE valeur, `Move` (144), son docblock `:32-43` (« *les 20
  passives … autre règle, autre durée, autre lecteur* ») ; `ActiveEffect.php:121-136` (`permission`,
  `amount === 0` `:185-199`) ;
- **le seul lecteur écrit** : `StandardMove::isForbiddenToMove()` `:436-461`, appelé par
  `destinations()` `:186-188` — le geste est retiré de l'OFFRE, jamais refusé au moment du geste ;
  `byInstruction()` `:175-181` `#pas-le-move-par-effet` ne le lit PAS (la 76 : « *THEY can't move
  it* » borne le joueur) ;
- **les sites vides** : `RiftboundTargetView::admits()` `:477-521` — type, tag, contrôleur, état,
  jamais l'Untargetability ; son docblock `#untargetable` `:92-106` le date (« *n'a aucun producteur,
  et ce n'est pas un oubli … 131 refusées* ») ; `Counter::perform()` `:52-71` — aucune lecture d'un
  droit avant `removeChainItem()` ; `PlayCard::begin()` `:217-280` — `assertTiming()`,
  `assertLocation()`, aucun `assertPermission()` ; `RiftboundPlayableCards::locationsFor()` ;
- le site de la SOMME de Combat que `stunned` retire (`CombatProcess`, 465.2.a/b, task-70) ; les
  sites de score de la 469 ;
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md#la-permission-retiree` ; `docs/tasks/task-76-*.md` (les six éclatés
  `:209-221`, hors périmètre `:170-177`) ; `docs/tasks/task-84-*.md` ⚖️ n°1 (la portée `self`).

## Spécification — trois tranches, un commit chacune

### T1 — GRAMMAIRE : « *unless* » est une condition, et sa perte se voit

1. **⚖️ n°1 — la clause d'exception** : **option A (recommandée)** — `Ast/Grammar/` lit « *unless
   [clause]* » sur une passive comme sa `condition` **NIÉE** (le schéma CardAst gagne ce qu'il faut
   pour l'écrire — un `negated: true` sur la condition, ou la forme `logical: not` si elle existe ;
   version CardAst +1, ADR), la même clause que « *while* » porte déjà ; ce que le parseur ne sait
   pas ranger reste **`unrecorded`** et tarifé dans `report-gaps` — jamais `null`. Mesurer d'abord
   COMBIEN de cartes impriment « *unless* » et lesquelles ont aujourd'hui `condition: null` ;
   **option B** — refuser au moteur toute passive `self` sans condition : c'est la stance de la 84,
   mais elle ne distingue pas Ruin Runner (aucune exception, entre légitimement) d'Akali (une
   exception perdue) — l'artefact des deux est identique. Le moteur ne peut pas rattraper une
   perte que la grammaire ne signale pas.
2. `make ast-report` avant/après, `report-gaps` : le compte des `unrecorded` MONTE si des clauses
   passent d'un `null` silencieux à un aveu — c'est le résultat attendu, pas un défaut ; artefacts
   régénérés, `InteractionIndex` reconstruit ; `deck-remeasure` et la baseline (`resources/
   deck-baseline/`) : un diff est attendu si des conditions apparaissent.

### T2 — le LECTEUR de chaque droit retiré, là où le droit se lit

3. **Tranché par la règle — une passive se RELIT, elle ne se stocke pas** (363, la stance de
   `FriendlyGrant`) : `PassiveAbility` gagne une sorte `PermissionRestriction` `{permission, target
   (self | filtre relatif à la source 740.1.a | all_opponents), condition, sourceOnly}`, balayée par
   le même `friendlyGrantsIn()`-like sur les DEUX Boards (une restriction est écrite par l'ADVERSAIRE
   — Vilemaw restreint des ennemies, Tianna des adversaires — la stance de `CostResolver` et non de
   `friendlyGrants()` `#chaque-ami`) ; `[Level N]` par `LevelAbility`, `Twilight Shroud` et `Decree
   of Rage` par un `ActiveEffect` `permission` (le vocabulaire de `RestrictedPermission` gagne
   `chosen_by_enemy_spells` et `be_countered`, ADR 0023 : une valeur de plus dans un champ fait
   monter la version — **mais `permission` est déjà une clef de 1.36 dont le vocabulaire est un
   enum PHP** : si la relecture LÈVE sur une valeur inconnue, la version monte ; le dire dans l'ADR).
   **Un lecteur par droit, et chaque lecteur lit les DEUX producteurs** (la passive relue, l'effet
   actif) par un seul prédicat — `#jamais-deux-listes` :
   - **`chosen_by_enemy_spells`** → `RiftboundTargetView::admits()` en dernier critère, « enemy »
     relatif au contrôleur de l'ITEM (740.1.a) ; `satisfiable()` / `satisfiableAbility()` en
     héritent (même service) ; la 758.1 (« *mistarget on resolution* ») est la 359.3.e.1 — vérifier
     que la légalité est RELUE à la résolution, sinon le nommer ;
   - **`move_to_base` / `move_from_here_to_base`** → `StandardMove::destinations()` **et**
     `destinationsByInstruction()` (359.3.e.6 : un Move par effet est ignoré — à la différence de
     la `permission: move` de la 76, qui borne le joueur) ;
   - **`played_here` / `play_to_battlefield_not_conquered_this_turn`** → `locationsFor()` ; la
     seconde lit le registre du tour (`GameEvent::Conquer`, 469.1) — et la 054.2 (« *only* ») fait
     de « *only to a battlefield you conquered this turn* » une interdiction PARTOUT AILLEURS, Base
     comprise : Perched Grimwyrm est injouable tant qu'aucun Battlefield n'a été conquis ce tour ;
   - **`deal_combat_damage`** — **⚖️ n°2** : **option A (recommandée)** — lue au site de la SOMME
     de la 465.2.a/b, exactement comme `stunned` (423.1.b) : la Might servie ne bouge pas, la
     contribution vaut zéro, l'unité meurt à sa Might pleine ; **option B** — une couche de Might à
     0 : fausse, l'unité mourrait à 0 dégât ;
   - **`score_points`** (Tianna) → les sites de la 469 lisent « un adversaire en est-il interdit ? »
     ; sa condition `named: is_at_battlefield, of: self` passe par les lecteurs de la 84 s'ils la
     savent lire — sinon refus nommé, mesuré ;
   - **`be_countered`** → `Counter::perform()` : l'instruction est ignorée (359.3.e.6), l'item
     reste ; **`multiple_buffs`** → si la 704 est déjà tenue par `Buff`, la passive est
     **inerte et la carte entre** (cas 1 de `#grain-action`) — mesurer avant d'écrire.
4. **⚖️ n°3 — ce qui n'a AUCUN porteur** : `play_cards` / `play_spells` visent un **JOUEUR** ; un
   `ActiveEffect` est posé sur un objet (477) et rien ne porte un droit retiré à un siège. **Option
   A (recommandée)** — hors périmètre, refus nommé (`modifier:permission:play_cards` reste), ce qui
   le débloquerait est un état par siège dans `Player` (schéma) ; **option B** — un `ActiveEffect`
   sur la Legend du joueur comme porteur de commodité : un mensonge de structure. De même
   `activate_this_ability` est une **use restriction** (377.2.b) que la grammaire a rangée sous
   `restrict_permission` : à re-ranger en `use_restriction` par la grammaire (T1 si ça coûte une
   ligne, sinon nommé), jamais lue ici ; `revealed_here` attend le Hide.
5. Somme close des 24 : entrantes attendues (à MESURER) — Ruin Runner, Determined Sentry, Minotaur
   Reckoner, Vilemaw's Lair, Rockfall Path, Galio, Vilemaw ×2, Alpha Wildclaw, Master Yi ×2, Decree
   of Rage, Twilight Shroud, le token Buff, Perched Grimwyrm, et Akali ×2 / Sacred Protector SI la
   T1 leur rend leur condition et que le lecteur de la 84 sait la lire (`in_combat`, un compte
   « *exactly one other unit* ») ; refusées par leur nom : Tianna (si `is_at_battlefield` n'est pas
   lu), Brynhir, Lilting Lullaby, Hungry Wolf, Xerath, Noxus Saboteur.

### T3 — la mesure

6. Lux/Garen graine par graine (référence 21-9 — aucune des 22 : identique attendu) ; **`Best Of
   Ivern Rqutrecht` / `Vex Champion Deck`** (référence 15-15, 8 758 pas) : Vilemaw's Lair interdit
   le retour à la Base, Rockfall Path interdit d'y jouer — ce sont des Battlefields, donc la
   mesure porte sur des cases que les DEUX sièges subissent ; publier le compte de `move:` et de
   cibles refusées ; **`Ambessa Fox And Wolf` / `Garen Proving Grounds`** pour Ruin Runner (une
   cible qui sort de l'offre d'en face).
7. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/13-permissions.md#la-permission-retiree` réécrit au présent
   (« *une seule permission est lisible* » cesse d'être vrai ; les 757-758 cités sous leur numéro) ;
   `RiftboundTargetView` `#untargetable` réécrit ; `docs/rules-citations.md` ; l'ADR CardAst de T1 ;
   `make measures-index`.

### Mesures de fin

`make ast-report` (T1), coverage avant/après et somme close des 24, `make test` /
`test-suites-check` / `stan` / `cs-check` / `rules-check` / `deck-remeasure` (diff de baseline
attendu et publié) / `db-e2e` (+ `js-e2e` si un plateau bouge — `cible-attendue` porte-t-il une
carte du relevé ? à vérifier), backlog.

## Hors périmètre — nommé

- **un droit retiré à un JOUEUR** (`play_cards`, `play_spells` — Brynhir, Lilting Lullaby) : aucun
  porteur, un état par siège à concevoir ;
- **`activate_this_ability`** (Hungry Wolf, Xerath) : une use restriction mal rangée — grammaire ;
- **`revealed_here`** (Noxus Saboteur) : le Hide (811.1.c) ;
- **`grant_permission`** (12 cartes, la ligne voisine) : l'autre sens, un cadrage à part ;
- **Tianna** si `is_at_battlefield` sur `self` n'a pas de lecteur — nommé, pas contourné ;
- tout JS/CSS (une candidate qui sort de l'offre n'est pas dessinée « intouchable » — remontée
  `src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`).

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07 (base `fa06ac2c`)

### T1 — la grammaire : « *unless* » est une condition NIÉE

**Combien de cartes impriment « *unless* » : SEPT**, et deux seulement sont des passives de
restriction — Akali, Silent (`ven-038-166`, `ven-038a-166`) et Sacred Protector (`ven-129-166`),
les deux que le cadrage nommait. Les cinq autres portent le mot ailleurs : `Hard Bargain`
(sfd-136-221) et `Shakedown` (ogn-033-298) l'écrivent dans un EFFET, où la grammaire le lit
déjà en nœud `unless` depuis longtemps ; `Ambessa, The Wolf` (ven-084-166, ven-084a-166)
l'écrit derrière un grant coordonné (« *I have +3 [M] and can't be dealt damage unless I'm in
combat* »), dont la seconde moitié est déjà tarifée par `ModifierGrantParser::trailingClause`.

| | avant | après |
|---|---|---|
| artefacts qui diffèrent | — | **3 / 1 180** (Akali ×2, Sacred Protector) |
| `report-unresolved`, `section: rules_text` | 0 | **1** (Sacred Protector) |
| `report-unresolved`, `section: effect_text` | 6 | 6 |
| `report-unparsed` | 0 nœud | 0 nœud |
| `report-gaps` — sites de rejet volontaire | 6 | 6 |
| `effects:coverage` | 56 / 322 / 802 | **56 / 322 / 802** |
| `deck-remeasure` | — | **429 / 429 conformes, 0 écart** |
| `resources/deck-baseline/riftbound.json` | — | **aucune distribution ne bouge** (seul `generatedAt` diffère, non commité) |

**LA LIGNE `rules_text` EST LE RÉSULTAT ET PAS UN DÉFAUT**, et c'est l'écart le plus visible de
cette task : `report-unresolved` était à zéro sur le Rules Text, et il ne l'est plus. Ce qui a
changé n'est pas la grammaire qui casse mais une perte qui devient **visible** — Sacred Protector
portait `condition: null`, c'est-à-dire le nœud de Ruin Runner au byte près, et porte désormais
un `not(unresolved)` qu'un lecteur refuse par son nom. Le compteur monte parce qu'un silence a
été remplacé par un aveu, ce que le ⚖️ n°1 (option A) demandait en toutes lettres.

**Le schéma CardAst NE MONTE PAS** — écart au cadrage, tranché par la règle et documenté en
[ADR 0052](../adr/0052-unless-est-une-condition-niee.md) : l'option A prévoyait « *ou la forme
`logical: not` si elle existe* », et elle existe. Aucun champ, aucune valeur, aucune sorte de
nœud n'est ajoutée.

### T2 — les lecteurs, et la somme close des 24

**Couverture : 56 / 322 / 802 → 56 / 328 / 796.** Six entrantes, toutes nommées :

| Carte | Droit | Ce que le moteur en fait |
|---|---|---|
| `Ruin Runner` sfd-105-221 | `chosen_by_enemy_spells` | intouchable par un sort adverse (757.1) |
| `Akali, Silent` ven-038-166 / ven-038a-166 | idem, **sous condition** | intouchable **sauf en combat** — la clause que T1 lui a rendue |
| `Determined Sentry` unl-111-219 | `move_to_base` | ne rentre pas, portée `self` |
| `Minotaur Reckoner` sfd-014-221 | `move_to_base` | les DEUX camps, `friendlyOnly: null` |
| `Vilemaw's Lair` ogn-295-298 | `move_from_here_to_base` | les unités **ici**, l'exemple de la 359.3.e.6 |

**Les 18 autres lignes du relevé restent refusées, chacune sous SON nom** — c'est le mot
`static:operation:restrict_permission` (17 cartes) qui disparaît, remplacé par :

| refus | cartes | ce qu'il attend |
|---|---|---|
| `static:permission:deal_combat_damage` | 3 | la somme de la 465.2.a/b, le site que `stunned` lit déjà |
| `static:permission:duration:until_turn` | 2 | une passive n'a pas de durée (363) — ces nœuds en portent une |
| `static:permission:duration:while_condition` | 2 | idem |
| `static:level:operation:restrict_permission` | 2 | Master Yi — un `[Level N]`, autre lecteur (824) |
| `static:permission:played_here` | 1 | `locationsFor()` (355.2.a) |
| `static:permission:play_to_battlefield_not_conquered_this_turn` | 1 | idem, plus le registre du tour (054.2) |
| `static:permission:score_points` | 1 | les sites de la 469 — **et un droit retiré à un JOUEUR** |
| `static:permission:multiple_buffs` | 1 | la 704 |
| `static:permission:revealed_here` | 1 | le Hide (811), sans producteur |
| `static:permission:target:filter:statComparisons` | 1 | `Alpha Wildclaw` — une population qui compare deux Might |
| `static:permission:be_readied` | 1 | 415 — un droit que le relevé du cadrage ne portait pas, trouvé par la mesure ; sa carte bute ailleurs (0 « seul obstacle ») |
| `unsupported_node:modifier:permission:{id}` | 6 | les six d'EFFET que la task-76 a éclatés, intacts |

**`Vilemaw` (unl-060-219) refuse sur son DROIT et non sur sa population** — `deal_combat_damage`
parle avant `statComparisons`, parce que l'ordre des contrôles décide de ce qu'un rapport donne
à lire : le droit nomme le **chantier**, la population ne nommerait que la forme du nœud.

**Liste jouable** : `PLAYABLE` 167 → **170** et `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD` 184 → **187**
— les trois mêmes cartes (`sfd-014-221`, `sfd-105-221`, `unl-111-219`), donc **l'écart entre les
deux listes ne bouge pas**. `Vilemaw's Lair` est un Battlefield qu'aucune main ne tient et Akali
n'est pas payable sur un balayage à runes Mind.

**Aucun schéma ne monte** (tranché par la règle) : une passive se relit, elle ne se stocke pas.

### T3 — les remesures CPU contre CPU (30 parties, graines 1..30)

| Paire | avant | après | ce qui bouge |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 21-9, **14 919** pas | 21-9, **14 919** pas | **rien**, graine par graine — aucune des 24 dans ces listes |
| `Best Of Ivern Rqutrecht` / `Vex Champion Deck` | 15-15, **8 758** pas, 317 cartes, 43 demi-tours max, σ 4,9 | 15-15, **8 089** pas, 307 cartes, **27** demi-tours max, σ **2,5** | −669 pas et une queue de distribution qui disparaît : `Vilemaw's Lair` retire la Base de la liste, donc une unité ne fait plus l'aller-retour qui allongeait les parties |
| `Ambessa Fox And Wolf` / `Garen Proving Grounds` | **6-24**, 10 431 pas, 68 choix de cible | **5-25**, 10 609 pas, **67** choix de cible | `Ruin Runner` sort de l'offre d'en face **une fois**, et une partie sur trente change d'issue |

**L'issue ne bouge sur aucune des deux premières paires**, et le seul mouvement d'issue est
d'**une partie sur trente** — dans le bruit, publié tel quel. Ce que ces mesures montrent vraiment
est ailleurs : la **longueur** d'une partie tombe quand une unité ne peut plus rentrer à sa Base,
et une cible **disparaît de l'offre** sans qu'aucun refus soit servi (« un geste sans verdict est
absent »).

## Écarts au cadrage — nommés

- **le schéma CardAst ne monte pas** (T1) : `logical: not` existait, l'option A le prévoyait ;
- **`report-unresolved` gagne une ligne `rules_text`**, ce que la doctrine du dépôt appelle
  d'habitude une régression. Elle n'en est pas une : c'est un aveu qui remplace un silence, et
  ⚖️ n°1 option A l'écrit (« *jamais `null`* »). Le compte est publié plutôt que caché ;
- **T2 n'écrit que TROIS des treize droits.** Les sept sans lecteur et les deux d'`ActiveEffect`
  restent refusés **par leur nom** — la ligne de backlog qui dit quel site du moteur il faudrait
  écrire —, et le ⚖️ n°3 (option A) est appliqué tel quel pour `play_cards`/`play_spells`. Ce
  qu'il faut lire est que `static:operation:restrict_permission`, un mot qui recouvrait 17 cartes
  et treize droits, n'existe plus ;
- **`activate_this_ability` n'a PAS été re-rangé par la grammaire** (T2, point 4) : c'est une use
  restriction (377.2.b) que la grammaire range sous `restrict_permission`, et le re-ranger coûte
  plus qu'une ligne — les deux cartes (`Hungry Wolf`, `Xerath, Freed`) sont refusées **ailleurs**,
  sur leur `use_restriction`, donc le déplacer n'ouvrirait personne. Mesuré, pas supposé ;
- **`DeclaredCharacteristics` gagne une TREIZIÈME map** que le format de scénario JSON ne remplit
  pas : un plateau pré-monté par `app:e2e:stage` n'interdit donc rien, et le côté sûr est celui-là.
