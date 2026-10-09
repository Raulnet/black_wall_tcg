# Task 122 — trois formes de passive : une permission ACCORDÉE de jeu, un AMPLIFICATEUR de déclenchement, un état d'entrée à CONDITION (355.2.b, 383.1, 359.2.c)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 18 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : une passive se RELIT
(363), un état d'entrée se décide à l'instant de l'entrée (85), et un déclenchement amplifié est
un `PendingTrigger` de plus au moment de la détection.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `f716d8de`, 2026-09-14)

Trois familles de passive, **14 cartes**, chacune sur un lecteur qui existe à une valeur près :

### `static:optional` — 8 au premier refus, 5 uniques

| Carte | Le texte | Ce que c'est |
|---|---|---|
| `Dauntless Vanguard` (sfd-093-221), `Deadbloom Predator` (ogn-161-298) | *You may play me to an occupied enemy battlefield.* | une permission ACCORDÉE de jeu (355.2.b) — la 93 en lit quatre (`GrantedPermission`), celle-ci n'y est pas |
| `Sai Scout` (ogn-174-298), `Sneaky Deckhand` (ogn-176-298) | *You may play me to an open battlefield.* | idem, une cinquième valeur — « open » = un lieu qu'aucune unité n'occupe (170.11) |
| `Undying Legion` (unl-025-219) | *[Legion] — You may play me from your trash for [3][Fury].* | un coût ALTERNATIF depuis le Trash (829, la forme du `[Flow]`) sous `[Legion]` (111, une activée dépendante → ici une PERMISSION dépendante) — **à mesurer**, sinon refusée par son nom |

### `static:trigger_amplifier` — 5 cartes

| Carte | Le texte | Ce que c'est |
|---|---|---|
| `Karthus, Eternal` (ogn-236-298) | *Your [Deathknell] effects trigger an additional time.* | chaque Deathknell ami (808) part DEUX fois |
| `Blue Sentinel` (unl-087-219, -a) | *Your hold effects for holding here trigger an additional time.* | les « *when I hold* » des unités à CE lieu partent deux fois |
| `Red Brambleback` (unl-029-219, -a) | *Your conquer effects for conquering here trigger an additional time.* | idem pour « *when I conquer* » |

### `replacement:entered_board:condition:existence` — 5 cartes

| Carte | Le texte | Ce que c'est |
|---|---|---|
| `Direwing` (sfd-094-221) | *I enter ready if you control another Dragon.* | l'état d'entrée (85) à condition d'EXISTENCE (84 : `UnitExists`, tag `Dragon` — la 113 lit les tags) |
| `Shadow Assassin` (ven-013-166) | *I enter ready if you have a card with my name in your trash.* | idem, une existence dans le TRASH (une zone hors Board — `BoardPopulation` ne la balaie pas) |
| `Vayne, Hunter` (ogn-035-298, sfd-223-221, -star) | *If an opponent controls a battlefield, I enter ready.* | idem, `UnitExists`… non : un LIEU contrôlé par l'adversaire (190.2) |

```
355.2.b. (une carte peut être jouée à d'autres Locations si un effet le permet)
383.1.   (un déclenchement part une fois par fait — l'amplificateur en fait deux)
359.2.c. (une Unit entre épuisée — l'état d'entrée remplacé, task-85)
```

## Ce qui existe, `fichier:ligne`

- `Game/Layers/GrantedPermission.php` (93) — quatre valeurs, chacune sa règle ; `PlayDestinations`
  (355.2.a) et `PlayPermissions::forbids()` (100) — l'ordre accord PUIS restriction ;
- `Service/GameSetup/RiftboundTriggerDetector.php:253` `collect()`, `:165` `place()` — où un
  `PendingTrigger` naît ; `#le-plafond-dordre` (`MAX_ORDERED` = 4) ;
- `Service/GameSetup/EntryStateShape.php:144,175,350-359` — la condition d'entrée « lue par les
  TROIS lecteurs de la 84 », `:188` (« *une passive d'entrée conditionnelle n'a aucun occupant* »),
  le refus `replacement:entered_board:condition:existence` ; `EntryStateResolver` (85) ;
- `Game/Effect/Condition/UnitExists.php`, `BoardPopulation` (84) ; `TargetRequirement::$zone`
  (88, le Trash) ; `Battlefield::$controller` (190) ;
- `LegionAbility` (111), `AlternatePlayCost` (`flow`, 65).

## Spécification — trois tranches, un commit chacune

### T1 — la permission accordée

1. **⚖️ n°1 — deux valeurs de plus de `GrantedPermission`** : **option A** —
   `play_to_occupied_enemy_battlefield` (un Battlefield où l'ennemi a des unités, 170.11.a) et
   `play_to_open_battlefield` (un Battlefield sans unité, 170.11.c), lues par `PlayDestinations`
   comme les quatre autres (accord puis restriction, 054.1). Le prédicat est une lecture du Board,
   rien n'est stocké. `Undying Legion` : si `AlternatePlayCost` sait porter une condition de
   `[Legion]` (la 812.1.c relue à l'offre, comme la 111 la relit à la détection), elle entre ;
   sinon refusée par son nom (`static:optional:alternate_cost:legion`). **Option B** — une seule
   valeur « `play_to_any_battlefield` » : dirait plus que les deux cartes.

### T2 — l'amplificateur

2. **⚖️ n°2 — un déclenchement amplifié est un `PendingTrigger` de PLUS à la détection** :
   **option A** — `RiftboundTriggerDetector::collect()` relit les passives `trigger_amplifier`
   actives (363) sur les objets du siège dont la déclenchée part, et si l'une s'applique (Karthus :
   la déclenchée est un `[Deathknell]` ; Blue Sentinel / Red Brambleback : l'événement est un
   `held`/`conquered` à CE lieu — `atSourceLocation`), le lot gagne une **seconde copie** du même
   `PendingTrigger` (383.1 : « *once for each time* » — l'amplificateur fait deux fois) ; l'ordre
   du lot suit la 383.3.d, la copie juste après l'original. **Rien n'est stocké** : la copie est
   un item de plus dans `pendingTriggers` (1.24), déjà porté. Deux amplificateurs ne se cumulent
   pas au-delà de ce que chacun dit (« *an additional time* » ×2 = trois fois, à mesurer si
   occupant). **Option B** — résoudre l'item deux fois : la 383.3.d ordonne des ITEMS, pas des
   résolutions.
3. `MAX_ORDERED` (4) : un lot doublé peut le dépasser — Lux Proving Grounds pose quatre
   déclenchements simultanés (`#le-plafond-dordre`) ; avec Karthus ce serait huit. Si un lot
   dépasse 4, le geste incrémental que le docblock nomme depuis la 40 est **hors périmètre** : le
   dire, mesurer, et refuser l'amplificateur par son nom si c'est le seul moyen de ne pas geler
   (`static:trigger_amplifier:lot_over_max`).

### T3 — l'état d'entrée conditionnel, et la mesure

4. **⚖️ n°3 — la condition d'entrée par les prédicats de la 84** : **option A** —
   `EntryStateShape::conditionIn()` accepte une `existence` lue par `ExistenceConditionShape` (le
   cinquième appelant), évaluée par `EntryStateResolver` à l'instant de l'entrée : Direwing
   (`UnitExists` avec tag `Dragon`, `excludesSource`), Vayne (un lieu contrôlé par l'adversaire —
   un prédicat `OpponentControlsABattlefield`, 190.2, lu sur `Battlefield::$controller`) ;
   Shadow Assassin (une existence dans le TRASH, par NOM) : `BoardPopulation` ne balaie pas le
   Trash — **refusée par son nom** (`replacement:entered_board:condition:existence:zone:trash`) sauf
   si `TargetRequirement::$zone` (88) rend la population du Trash lisible sans une seconde
   dérivation, auquel cas elle entre. **Option B** — n'entrer que Direwing.
5. `make effects-coverage` avant/après (référence **85/481/614**), la somme close des quatorze, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Karthus, Blue Sentinel, Red Brambleback ou
   Vayne. 0 gel. Le compte de déclenchements amplifiés, d'entrées prêtes par condition, de jeux
   à un lieu accordé.
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/13-permissions.md#la-permission-accordee` (six valeurs),
   `#letat-dentree` (la condition d'existence), une phrase sous « Les déclenchements »
   (l'amplificateur) ; `make measures-index`.

## Hors périmètre — nommé

- **le geste incrémental d'ordonnancement** au-delà de 4 (383.3.d) ;
- **Undying Legion** si `AlternatePlayCost` ne porte pas de condition ;
- **une existence dans une zone hors Board** (Shadow Assassin) si le Trash ne se balaie pas.

## Mesures

### T1 — la permission accordée (2026-09-15)

**Couverture `make effects-coverage`**, corpus de 1 180 cartes :

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant (`fe06c1b4`) | 89 | 483 | 608 | 4 |
| après T1 | 89 | **489** | **602** | 4 |

**+6 exécutables**, et la somme est CLOSE sur les **neuf** nœuds `static:optional` du corpus
(mesurés sur les artefacts, là où le cadrage en annonçait cinq) :

| Carte | Ce qu'elle imprime | Verdict |
|---|---|---|
| `Dauntless Vanguard` (sfd-093-221) | *You may play me to an occupied enemy battlefield.* | **entre** — `play_to_occupied_enemy_battlefield` |
| `Deadbloom Predator` (ogn-161-298) | la même phrase | **entre** |
| `Sai Scout` (ogn-174-298) | *You may play me to an open battlefield.* | **entre** — `play_to_open_battlefield` |
| `Sneaky Deckhand` (ogn-176-298) | la même phrase | **entre** |
| `Miss Fortune, Buccaneer` (ogn-193-298, ogn-193a-298) | la même phrase **plus** « *Friendly units may be played to open battlefields* » | **entrent** — la carte écrit les DEUX grammaires du même droit, et sa seconde capacité nommait déjà `play_to_open_battlefield` |
| `Ocean Drake` (ven-115-166) | la même phrase, plus « *you may return a non-Dragon unit* » | **descend d'une couche** : `targeting_effect: optional:return` |
| `Endless Riches` (ven-022-166) | *You may play cards from your trash.* | reste refusée — une permission de **JOUEUR** que rien ne porte (`static:optional:from:trash`) |
| `Undying Legion` (unl-025-219) | *[Legion] — You may play me from your trash for [3][Fury].* | reste refusée **par son nom** : `static:optional:alternate_cost:legion` (⚖️ n°1 — `AlternatePlayCost` n'a qu'une valeur et ne porte aucune condition) |

**Deux seulement entrent dans la LISTE JOUABLE** (`RiftboundPlayableCardsTest`, 241 → 243 à plateau
vide, 269 → 271 avec une unité) : `Sai Scout` et `Sneaky Deckhand` sont en Energy pure, les quatre
autres impriment un Power qu'un balayage à douze runes Mind ne paie pas (164.2.b,
`src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`). L'écart entre les deux listes reste à 28.

**Trois attentes de test ont bougé, et aucune n'est un correctif** : deux refus passent d'un mot de
FORME (`static:optional`) au chantier qu'ils nomment (`LegionAbilityTest`, `PlayEffectShapeTest`),
et la somme close des « you may » refusés monte de **42 à 43** — `Ocean Drake` y **entre** en
descendant d'une couche, ce que le docblock de ce compteur annonce depuis la task-99.

**`make test` 3 273 → 3 284** (11 tests de plus, `RiftboundOptionalPlayGrantTest`), `make stan`
propre, `make cs` 0 fichier, `make test-suites-check` vert.

### T2 — l'amplificateur de déclenchement (2026-09-15)

**Couverture `make effects-coverage`** :

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| après T1 | 89 | 489 | 602 | 4 |
| après T2 | 89 | **494** | **597** | 4 |

**+5 exécutables**, et la somme est CLOSE : les **cinq** cartes `static:trigger_amplifier` du
corpus entrent, trois textes pour cinq impressions.

| Carte | Le texte | Ce que le détecteur vérifie |
|---|---|---|
| `Karthus, Eternal` (ogn-236-298) | *Your [Deathknell] effects trigger an additional time.* | le fait est un `permanent_killed` qui nomme **la source** de la capacité amplifiée (808.1.d) |
| `Blue Sentinel` (unl-087-219, unl-087a-219) | *Your hold effects for holding here trigger an additional time.* | le `held` (469.2) a été crié au Battlefield où l'amplificateur se trouve (359.3.f.1) |
| `Red Brambleback` (unl-029-219, unl-029a-219) | *Your conquer effects for conquering here trigger an additional time.* | idem pour un `conquered` (469.1) |

**Deux entrent dans la LISTE JOUABLE** (243 → 245 à plateau vide, 271 → 273 avec une unité) : les
deux impressions de `Blue Sentinel`. Les trois autres impriment un Power qu'un balayage à douze
runes Mind ne paie pas (164.2.b). L'écart entre les deux listes reste à 28.

**⚠️ LE PLAFOND DE LA 383.3.d EST ATTEINT MAIS PAS FRANCHI.** `MAX_ORDERED` vaut **4**, et un lot
doublé pourrait le dépasser — `permutations()` **lèverait**. Mesuré sur 30 parties
`Annie Proving Grounds` / `Leblanc Tempo Primer` (qui porte `Karthus, Eternal`) : **22 lots de 2,
2 lots de 3, 1 lot de 4, aucun de 5**. Le geste **incrémental** reste hors périmètre et
l'amplificateur n'a donc PAS été refusé par son nom — mais c'est un chiffre à relire à chaque
entrante qui écoute, pas une garantie.

**Sanity CPU contre CPU** (30 parties, graines 1..30, `php -d memory_limit=4G`) :
`Annie Proving Grounds` / `Leblanc Tempo Primer` — **0-30**, 11 606 pas, **30/30 terminées, 0 gel**.

**`make test` 3 284 → 3 298** (14 tests de plus, `RiftboundTriggerAmplifierTest`), `make stan`
propre, `make cs` 0 fichier.

### T3 — l'état d'entrée à CONDITION, et la mesure (2026-09-15)

**Couverture `make effects-coverage`** :

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant la task (`fe06c1b4`) | 89 | 483 | 608 | 4 |
| après T1 | 89 | 489 | 602 | 4 |
| après T2 | 89 | 494 | 597 | 4 |
| après T3 | 89 | **499** | **592** | 4 |

**+5 exécutables**, nommées une par une (diff des listes de cartes refusées, motif par motif) :

| Carte | Le texte | Ce qui la fait entrer |
|---|---|---|
| `Direwing` (sfd-094-221) | *I enter ready if you control another Dragon.* | un **TAG** du corpus (150.2) décrit la population, lu sur la couche 0 par `BoardPopulation` |
| `Vayne, Hunter` (ogn-035-298, sfd-223-221, sfd-223-star-221) | *If an opponent controls a battlefield, I enter ready.* | un prédicat à part (190.2) — un Battlefield est une **case** (141.1.a.1) et non un objet posé sur le Board |
| `Poro Herder` (ogn-061-298) | *When you play me, if you control a Poro, buff me and draw 1.* | **une entrante hors de la famille d'entrée** : le même lecteur de tag, par l'appelant `conditional` d'`ExistenceConditionShape` |

**Somme close des huit nœuds `replacement:entered_board` à condition d'existence du corpus** :

| Carte | Verdict |
|---|---|
| `Direwing`, `Vayne, Hunter` ×3 | **entrent** |
| `Shadow Assassin` (ven-013-166) | refusée **par son nom** — `replacement:entered_board:condition:zone:trash` (⚖️ n°3 : le Trash n'est pas balayé par `BoardPopulation`, et une condition lue depuis la couche 0 ne peut pas dépendre du balayage de zone de `RiftboundTargetView` sans en faire une seconde dérivation) |
| `sfd-071-221` (« *another Mech* ») | **descend d'une couche** : son tag se lit, et elle bute sur `static:grant_keyword:ganking:no_continuous_reader` (task-113) |
| `Xin Zhao, Vigilant` (sfd-176-221) | inchangée — `condition:zone:base` |
| `Monch` (unl-035-219) | inchangée — elle compilait déjà (un état, 423.1.a) |

**Le motif `replacement:entered_board:condition:existence` (5 cartes) a DISPARU** : ce qui reste de
cette famille nomme sa zone.

## Mesures CPU contre CPU

**30 parties, graines 1..30, `php -d memory_limit=4G`, `deck_plan` des deux côtés.**

| Paire | Avant (`fe06c1b4`) | Après | Gels |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | **14-16, 17 226 pas** | **14-16, 17 226 pas** — identique | 0 / 0 |
| `Annie Proving Grounds` / `Leblanc Tempo Primer` (joue `Sai Scout`, `Sneaky Deckhand`, `Karthus, Eternal`) | 0-30, 10 190 pas, 486 cartes jouées | **0-30, 11 606 pas, 588 cartes jouées** | 0 / 0 |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` (joue `Direwing`, `Blue Sentinel`) | 7-23, 16 703 pas, 1 172 résolutions | **12-18, 18 235 pas, 1 303 résolutions** | 0 / 0 |

**La paire de référence ne bouge pas d'un pas** — aucune des quatorze cartes n'y figure, et c'est
ce qui rend les deux autres lisibles.

<a id="le-plafond"></a>
### ⚠️ LE PLAFOND DE LA 383.3.d A ÉTÉ FRANCHI, ET C'EST UNE MESURE QUI L'A TROUVÉ

La troisième paire **levait** au premier Hold que `Blue Sentinel` amplifie :

```
Rule 383.3.d: 6 simultaneous triggers cannot be offered as an enumerated order (the ceiling is 4)
```

Trois capacités déclenchées d'un même siège, doublées, valent **six** entrées — donc 720 ordres.
Le cadrage autorisait alors de **refuser l'amplificateur par son nom**
(`static:trigger_amplifier:lot_over_max`), « *si c'est le seul moyen de ne pas geler* ». Ce n'en
était pas le seul, et l'autre est plus juste : **ce qui est permuté est le GROUPE et non l'entrée**
(`RiftboundOrderTriggersActions` `#deux-copies-restent-ensemble`). Deux `PendingTrigger` identiques
champ pour champ sont deux copies d'une même capacité, et elles sont posées côte à côte — trois
groupes, six ordres, et les six items atteignent la Chain.

Trois propriétés, chacune tenue par un test :

- **c'est OFFRIR MOINS que la 383.3.d**, et c'est nommé : la règle laisse intercaler une autre
  capacité entre deux instances, et cet ordre-là n'est pas offert — la stance de l'ADR 0006 ;
- **rien n'est stocké** : l'identité de deux entrées est une fonction PURE de leur payload
  (`PendingTrigger::jsonSerialize()`), donc **aucun schéma ne monte** et `MAX_ORDERED` reste à 4 ;
- **deux `[Deathknell]` d'un MÊME permanent restent distincts** (808.2.a) — deux `abilityIndex`,
  deux capacités, et non deux copies d'une seule.

**Ce que le groupage ne change pas, mesuré** : `Lux Proving Grounds` / `Garen Proving Grounds` rend
**14-16 et 17 226 pas** avec et sans lui, et `Annie Proving Grounds` / `Leblanc Tempo Primer`
**0-30 et 11 606 pas** — les lots de ces deux paires n'ont aucune copie à grouper.

## Ce qui reste hors périmètre, nommé

- **le geste incrémental d'ordonnancement** au-delà de 4 (383.3.d) — inchangé, et le groupage le
  repousse sans le remplacer : cinq capacités **distinctes** simultanées lèveraient toujours ;
- **`Undying Legion`** — un coût ALTERNATIF sous `[Legion]`, refusé par son nom
  (`static:optional:alternate_cost:legion`) : `AlternatePlayCost` n'a qu'une valeur et ne porte
  aucune condition ;
- **`Shadow Assassin`** — une existence dans une zone hors Board
  (`replacement:entered_board:condition:zone:trash`).

**`make test` 3 273 → 3 304** (31 tests de plus), `make stan` propre, `make cs` 0 fichier,
`make test-suites-check` vert.
