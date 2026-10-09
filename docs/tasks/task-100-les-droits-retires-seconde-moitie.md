# Task 100 — les DROITS RETIRÉS, seconde moitié (757-758, 415, 425, 054.2) : ce que la 89 n'a pas lu

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 14 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Quatre ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS ; **le schéma
Boardgame monte** (⚖️ n°2) : `RestrictedPermission` — la valeur d'`activeEffects[].permission` —
gagne deux valeurs (ADR 0033 : une valeur de plus fait monter la version).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `1918e8a6`, 2026-09-07)

La 89 a écrit `PermissionRestrictions` et lu **trois** droits (`chosen_by_enemy_spells`,
`move_to_base`, `move_from_here_to_base`) ; les autres refusent par leur nom, et le relevé les
range par LECTEUR. **Sept entrent ici, six sont autre chose qu'un droit et restent dehors, nommés** :

| droit | règle | cartes | ce que la carte écrit | lecteur |
|---|---|---|---|---|
| `deal_combat_damage` | 465.2.a/b | Galio, Indefatigable `unl-171-219` ; Vilemaw `unl-060-219`/`060a` (« *Enemy units here with less Might than me* » — un `statComparisons`, la 101) | « *I don't deal combat damage* » | `CombatProcess::totalMight()` `:935-948`, le site même où `isStunned()` retire une contribution (423.1.b) |
| `played_here` | 355.2.a | Rockfall Path `sfd-216-221` (Best Of Ivern, Kai'Sa) | « *Units can't be played here* » | `RiftboundPlayableCards::locationsFor()` — il AJOUTE des cases, il n'en retire jamais |
| `be_countered` (par un EFFET) | 425.1 | Decree of Rage `ven-015-166` | « *This can't be countered* » | `Counter::perform()` `:52-71`, aucune lecture avant `removeChainItem()` |
| `chosen_by_enemy_spells` sous `[Level N]` | 757, 824 | Master Yi, Unstoppable `unl-059-219`/`059a` | « *[Level 16] I can't be chosen…* » | l'aiguillage : `LevelAbility::isDependentAbility()` (`:1743`) intercepte AVANT `PassiveAbility::isRestriction()` (`:1754`) et ne connaît que des accords — il manque `LevelAbility::restrictionsIn()` |
| `chosen_by_enemy_spells` par un EFFET | 757 | Twilight Shroud `ven-031-166` (Shen) | « *It can't be chosen by enemy spells and abilities this turn* » | `RiftboundTargetView::admits()` lit la passive ; il doit lire aussi `ActiveEffect::$permission` — **schéma** |
| `be_readied` | 415 | Maduli the Gatekeeper `unl-144-219` (« *I can't be readied* ») ; Mageseeker Warden `ogn-070-298` (« *spells and abilities can't ready enemy units and gear* ») | | **aucun** — `Ready` (415) n'a pas de site de lecture |
| `play_to_battlefield_not_conquered_this_turn` | 054.2 | Perched Grimwyrm `sfd-015-221` | « *Play me only to a battlefield you conquered this turn* » | `locationsFor()` + le registre du tour (1.35, `conquered` par ce siège) |

```
757.     Some Game Effects declare that a Game Object can't be chosen by a certain set of spells and
         abilities. Those effects designate the Game Object as Untargetable.
758.1.   If a Game Object becomes untargetable for a spell or ability after becoming its target and
         before it resolves, the spell or ability will mistarget on resolution.
054.1.   Cards that forbid actions or effects … supersede cards that allow or permit …
054.2.   If a card specifies that an action can "only" be performed under certain circumstances, it
         cannot be performed under any other circumstances.
465.2.a. Sum the Might of all Attacking Units.  465.2.b. Sum the Might of all Defending Units.
415.1.b. A Unit that is already Ready cannot be Readied again.
425.1.   Countering is the act of negating the execution, activation, or otherwise playing of a
         card or ability by a player.
```

**Ce qui n'est PAS un droit retiré, et reste dehors nommé** : trois « *Use my abilities only
while…* » que la grammaire range en `restrict_permission` alors que c'est la **377.2.b** (Renata,
Ultrasoft Poro, Xerath, Hungry Wolf — la 102 les lit comme restrictions d'usage) ; deux durées
« *until your third turn* » (Forgotten Monument, Ol' Poro — un compteur de tours PAR JOUEUR que
rien ne porte) ; trois droits retirés à un **JOUEUR** (Brynhir « *opponents can't play cards* »,
Lilting Lullaby « *can't play spells* », Tianna « *opponents can't score points* » — aucun porteur,
un `ActiveEffect` vit sur un objet) ; le compteur de buffs (Buff token, Lee Sin) ; le Hide (Noxus
Saboteur).

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` (toutes les lignes `static:permission:*`,
`static:level:*`, `modifier:permission:*`) ; Lux/Garen (12-18, 17 121 pas) identique — aucune
porteuse ; **Best Of Ivern Rqutrecht (Vilemaw, Vilemaw's Lair, Rockfall Path) / Shen Champion Deck
(Twilight Shroud, Sacred Protector)** 30 parties avant/après ; **Ambessa Fox And Wolf (Ruin Runner) /
Kai'Sa (Rockfall Path)** en seconde paire. Galio, Maduli, Mageseeker, Master Yi, Decree of Rage,
Perched Grimwyrm ne sont dans aucune liste — les prouver sur plateau monté à la main.

## Ce qui existe, `fichier:ligne`

- `Game/Layers/PassivePermission.php` (3 valeurs), `PermissionRestrictions::forbid()`,
  `PassiveRestriction`, `PassiveAbility::restrictionsIn()` `:570-622`, `restrictionOf()` `:601-609`
  (refuse toute `duration ≠ permanent`), `restrictedPopulation()` `:637` ;
- `RiftboundEffectCompiler::assertStaticAbility()` `:1719` — l'ordre `CostModifierShape` →
  `LevelAbility::isDependentAbility()` `:1743` → `isRestriction()` `:1754` → `isPermissionGrant()` `:1765` ;
- `Game/Layers/RestrictedPermission.php:45-57` — une valeur (`move`), `ActiveEffect::$permission`
  (1.36), lu par `StandardMove::isForbiddenToMove()` `:583` ;
- `RiftboundTargetView::admits()` `:677-681` (757, la passive), `CombatProcess::totalMight()`
  `:935-948`, `Counter::perform()` `:52-71`, `RiftboundPlayableCards::locationsFor()` `:523`,
  `TurnLedger::occurrencesBefore()` (1.35), `GameEvent::Conquered` ;
- `Boardgame::SCHEMA_VERSION` = `1.42` ; dernier ADR 0059.

## Spécification — trois tranches, un commit chacune

### T1 — les passives (757, 465, 355.2.a, 054.2, 824)

1. **⚖️ n°1 — le PÉRIMÈTRE** : **option A (recommandée)** — les sept droits du tableau, chacun sur
   un site déjà écrit ou un site unique à écrire ; les six autres formes restent dehors **par leur
   nom** ; **option B** — tout lire : les durées et les droits de joueur demandent chacun un porteur
   qui n'existe pas, et les « *Use only* » sont une autre règle.
2. `PassivePermission` gagne `deal_combat_damage`, `played_here`, `be_readied`,
   `play_to_battlefield_not_conquered_this_turn` (chacune citant sa règle) ; `LevelAbility` gagne
   `restrictionsIn()` (le miroir de `grantsIn()`), appelé au même aiguillage — Master Yi sous
   `[Level 16]` est relu comme un accord de niveau, jamais stocké (824.1.c).
3. **⚖️ n°3 — `be_readied` et la SOURCE du ready** : **option A (recommandée)** — un lecteur unique
   dans l'action `Ready` (415), qui reçoit la **source** du geste (une tâche de tour — 315 — ou un
   effet) : Maduli refuse tout, Mageseeker Warden ne refuse que « *spells and abilities* » (son texte)
   et laisse la Beginning Phase readier ; **option B** — tout refuser : Mageseeker figerait les
   unités ennemies pour la partie, plus que la carte.
4. **⚖️ n°4 — « *only to a battlefield you conquered this turn* » (054.2)** : **option A
   (recommandée)** — `locationsFor()` gagne un FILTRE (il n'en avait aucun — la 89 lit le Move, la 93
   ajoute des cases) : `played_here` retire un Battlefield, et le « *only* » de Perched Grimwyrm
   retire TOUT ce qui n'est pas un Battlefield portant un fait `conquered` de ce siège au registre du
   tour (1.35) — la Base comprise ; l'ordre est accord (93) PUIS restriction (054.1), et le test de
   la 93 sur le Move gagne son jumeau sur le Play ; **option B** — hors périmètre : deux cartes, un
   lecteur écrit.
5. `deal_combat_damage` : `totalMight()` gagne un `continue` jumeau d'`isStunned()` lisant
   `forbid(unit, DealCombatDamage)` ; Vilemaw (« *with less Might than me* ») bute sur sa population
   à `statComparisons` — la 101 la lit, ici elle descend nommée.

### T2 — les effets (schéma 1.43)

6. **⚖️ n°2 — un droit retiré PAR UN EFFET** : **option A (recommandée)** — `RestrictedPermission`
   gagne `chosen_by_enemy_spells` (Twilight Shroud, « *this turn* », 317.2.c) et `be_countered`
   (Decree of Rage, `duration: permanent` — un sort sur la Chain jusqu'à sa résolution, donc « *this
   turn* » de fait), donc **schéma 1.43** (ADR : « *tout droit retiré par un effet est un Move* ») ;
   `RiftboundTargetView::admits()` et `Counter::perform()` lisent `ActiveEffect::$permission` **par le
   même `forbid()`** que la passive (une seule question, deux sources — la stance de
   `PermissionRestrictions`) ; **option B** — les deux cartes en réserve : deux lecteurs existent
   déjà, il ne manque que la valeur.
7. `play_cards` / `play_spells` (un JOUEUR) restent refusés par leur nom : un `ActiveEffect` vit sur
   un objet, et ce qui les débloquerait est un état par siège, à cadrer avec Tianna.

### T3 — la mesure

8. Coverage avant/après, somme close des 19 nœuds relevés (entrantes attendues : Galio, Rockfall Path,
   Decree of Rage, Master Yi ×2, Twilight Shroud, Maduli, Mageseeker Warden si sa seconde passive —
   `play_units_to_base`, la 93 — ne bute pas, Perched Grimwyrm ; descendues nommées : Vilemaw ×2 sur
   `statComparisons`, Alpha Wildclaw idem) ; **Ivern / Shen** et **Ambessa / Kai'Sa** avant/après ;
   Lux/Garen identique ; tests sur plateau monté : Galio en Combat n'apporte rien à la somme et meurt
   à sa Might entière ; Rockfall Path retire une case de l'offre ; Decree of Rage survit à un
   « *Counter a spell* » (l'item reste, le contre fait « *nothing* », 359.3.e.6) ; Maduli ne readie ni
   à la Beginning Phase ni par effet, Mageseeker seulement par effet ; Perched Grimwyrm n'est offerte
   qu'après un Conquer et nulle part avant.
9. Documentation : ce dossier ; l'ADR 1.43 ; `.agent/database.md` (une ligne) ; `.agent/moteur.md`
   (`#la-permission-retiree` : les valeurs, les lecteurs, ce qui reste) ; `.agent/routing.md`
   (`gestures` : une case retirée est ABSENTE, jamais grisée — une phrase) ; `make rules-index` ;
   `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 19, schéma 1.43 avec son ADR, deux paires CPU publiées.

## Hors périmètre — nommé

- **un droit retiré à un JOUEUR** (Brynhir, Lilting Lullaby, Tianna) : un état par siège ;
- **une durée « *until your third turn* »** (Forgotten Monument, Ol' Poro) : un compteur de tours par
  joueur — `turnNumber` existe, le tour d'un JOUEUR n'est nulle part ;
- **« *Use only while…* »** (Renata, Ultrasoft Poro, Xerath, Hungry Wolf) : la 377.2.b, mal rangée —
  la 102 ;
- **le compteur de buffs** (Buff token, Lee Sin), **le Hide** (Noxus Saboteur), **Sacred Protector**
  (`condition:unresolved`, grammaire), **Alpha Wildclaw et Vilemaw** (`statComparisons`, la 101) ;
- tout JS/CSS.


<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

### La couverture

```
riftbound:effects:coverage
```

| | avant | T1 | après |
|---|---|---|---|
| jouables avec effet | 69 | 69 | **70** |
| exécutables sans effet | 385 | 390 | **390** |
| refusées | 726 | 721 | **720** |
| déclencheurs neutralisés | 4 | 4 | **4** |

| refus | avant | après |
|---|---|---|
| `unsupported_ability: static:permission:deal_combat_damage` | 3 | **0** |
| `unsupported_ability: static:permission:played_here` | 1 | **0** |
| `unsupported_ability: static:permission:play_to_battlefield_not_conquered_this_turn` | 1 | **0** |
| `unsupported_ability: static:permission:be_readied` | 1 | **0** |
| `unsupported_ability: static:level:operation:restrict_permission` | 2 | **0** |
| `unsupported_node: modifier:permission:be_countered` | 1 | **0** |
| `unsupported_node: modifier:permission:chosen_by_enemy_spells` | 1 | **0** |
| `unsupported_ability: static:permission:target:filter:statComparisons` | 1 | **3** |

<a id="somme-close-100"></a>
### La somme close des ONZE cartes relevées

Le cadrage comptait **19 nœuds** ; ce qu'ils portent est **onze** cartes, et chacune a une issue.

| carte | issue |
|---|---|
| `Galio, Indefatigable` unl-171-219 | **entrée** — « *I don't deal combat damage* » (465.2.a) |
| `Rockfall Path` sfd-216-221 | **entrée** — « *Units can't be played here* » (355.2.a) |
| `Perched Grimwyrm` sfd-015-221 | **entrée** — « *Play me only to a battlefield you conquered this turn* » (054.2). ⚠️ Elle **n'entre dans aucune des deux listes jouables** : sur un plateau où rien n'a été conquis, elle porte `no_legal_location` — la mesure de sa propre règle |
| `Master Yi, Unstoppable` unl-059-219 / `059a` | **entrées** — « *[Level 16] I can't be chosen…* » (757 + 824) |
| `Twilight Shroud` ven-031-166 | **entrée** — le droit retiré par un EFFET (757, schéma 1.43). Elle entre dans la **seconde** liste seule : elle cible une unité amie |
| `Decree of Rage` ven-015-166 | refusée, motif **DÉPLACÉ** → `targeting_effect: deal_damage:filter:domainIds` (« *Deal 4 to an enemy Calm unit* » — un filtre de domaine, qu'aucune cible ne lit). Son `be_countered` compile |
| `Maduli the Gatekeeper` unl-144-219 | refusée, motif **DÉPLACÉ** → `unsupported_node: conditional:comparison:right:stat_ref` — sa capacité ACTIVÉE compare une Might sommée. Son « *I can't be readied* » est lu, et un test le prouve sur plateau monté |
| `Vilemaw` unl-060-219 / `060a` | refusées, **DESCENDUES** → `static:permission:target:filter:statComparisons` (« *Enemy units here with less Might than me* », la 101) |
| `Mageseeker Warden` ogn-070-298 | refusée, **INCHANGÉE** → sa passive d'accord `play_units_to_base` (la 93). Son `be_readied` sur une POPULATION est refusé par son nom (`be_readied:target:each`, un test le tient) |

**11 = 6 entrées + 2 déplacées + 2 descendues + 1 inchangée.**

<a id="cpu-100"></a>
### Les remesures CPU contre CPU (30 parties, graines 1..30)

| paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18, 17 121 pas | **12-18, 17 121 pas** — identique |
| `Best Of Ivern Rqutrecht` / `Shen Champion Deck` | 4-26, 12 446 pas | **4-26, 12 456 pas** |
| `Ambessa Fox And Wolf` / `Kai Sa Daughter Of The Void By Prohell` | 6-24, 12 953 pas | **6-24, 12 953 pas** — identique |

**Aucune paire ne GÈLE** : les trois concluent leurs 30 parties (« sans gagnant : 0 »).

**La première ne porte aucune carte entrante**, et l'égalité **au pas près** est ce qui le vérifie.

**La deuxième joue une entrante, et le tableau des effets le dit** :
`modifier:might:restrict_permission:this_turn` passe de **0 à 26** — `Twilight Shroud`, jouée 26
fois par `Shen Champion Deck`, avec ses 27 hausses de Might qui l'accompagnent
(`modifier:might:increase:this_turn` 70 → 97). Vingt-six unités deviennent Untargetable pour un
tour, et **l'issue ne bouge pas** (4-26) : aucune des 26 protections n'a changé une partie, ce qui
est le résultat et non un défaut — la politique adverse ne cible presque jamais ces unités-là. Les
cartes jouées montent de 504 à 524, les pas de 12 446 à 12 456.

**La troisième est identique au pas près**, alors que `Kai'Sa` porte `Rockfall Path` : le lieu n'est
jamais celui qu'une unité vise dans ces trente parties, donc le filtre de la 355.2.a n'a rien à
retirer. C'est une mesure de ce que le corpus laisse jouer, pas une absence de lecteur.

<a id="ecarts-100"></a>
## Écarts au cadrage — nommés

1. **⚖️ n°3 (`be_readied` et la SOURCE du ready) n'est pas exprimable, et la portée le remplace.**
   Le cadrage voulait que le lecteur reçoive la source du geste pour que `Maduli` refuse tout et que
   `Mageseeker Warden` ne refuse que « *spells and abilities* ». **La grammaire n'écrit pas cette
   distinction** : les deux cartes produisent le même `permissionId: be_readied`, et rien dans
   l'artefact ne dit « *spells and abilities* » — un paramètre de source aurait été un champ
   qu'aucune donnée ne remplit. Ce qui porte la décision à sa place est la **portée** : le droit est
   honoré sur sa propre source (`Maduli`, exact) et refusé par son nom sur une population
   (`static:permission:be_readied:target:each`). Le moteur applique donc **moins** que la carte et
   jamais plus — l'inverse aurait figé les unités ennemies pour toute la partie, le dommage même
   pour lequel l'option B avait été écartée. Zéro occupant de plus : `Mageseeker` est déjà refusée
   par son autre passive.
2. **`Decree of Rage` n'entre pas, et sa protection n'est OBSERVABLE dans aucune partie.** Le
   cadrage l'annonçait entrante ; son `be_countered` compile bel et bien, et c'est un **autre** nœud
   qui la refuse (un filtre de domaine sur sa cible). Et même compilée, la protection ne servirait
   pas : la grammaire écrit son « *can't be countered* » comme un pas de sa **RÉSOLUTION**, donc
   l'effet se pose une fois le sort résolu — l'item a alors quitté la Chain (359.3.d). Le lecteur
   est écrit, éprouvé sur un plateau monté à la main, et le producteur qui le rendrait réel (une
   lecture **statique** du texte à la finalisation) est nommé plutôt que promis.
3. **`UnplayableReason` gagne une valeur que le cadrage ne prévoyait pas — `no_legal_location`
   (355.2).** Le filtre du ⚖️ n°4 peut retirer **toutes** les cases d'une carte qui entre sur le
   Board (c'est le cas de `Perched Grimwyrm` avant le premier Conquer du tour), et l'offrir sans
   destination aurait produit la « carte cliquable et refusée » que `RiftboundSeatOffer` `#filtre`
   existe pour empêcher. Le vocabulaire est fermé et le front **imprime** l'identifiant.
4. **Un droit lu depuis la MAIN ne peut porter aucune condition**, et le refus est écrit avec le
   droit : un `BoardPredicate` s'évalue sur une source du Board, et une carte en main n'en est pas
   une. Zéro occupant au corpus.
5. **`Maduli the Gatekeeper` reste refusée** là où le cadrage l'annonçait entrante : son « *I can't
   be readied* » est lu, mais sa capacité **activée** compare une Might sommée
   (`conditional:comparison:right:stat_ref`), ce qui est un autre chantier.

## Ce qui reste hors périmètre — inchangé

Les six formes que le cadrage nomme (droits de joueur, durées « *until your third turn* »,
« *Use only while…* », le compteur de buffs, le Hide, `statComparisons`), plus les quatre
`permissionId` d'effet sans lecteur (`play_cards`, `play_spells`, `activate_this_ability` ×2). Zéro
JS/CSS.
