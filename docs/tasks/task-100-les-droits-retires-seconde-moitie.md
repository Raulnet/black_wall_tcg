# Task 100 — les DROITS RETIRÉS, seconde moitié (757-758, 415, 425, 054.2) : ce que la 89 n'a pas lu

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
