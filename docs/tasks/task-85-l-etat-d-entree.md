# Task 85 — l'ÉTAT D'ENTRÉE (359.2.c/d) : « *I enter ready* », « *This enters exhausted* », « *Your tokens enter ready* »

**Cadrée le 2026-09-06, plan 10 (après la 84) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Deux ⚖️ tranchés par la règle, un avec
recommandation.** Zéro JS/CSS, **aucun schéma** : l'état d'entrée se décide au moment de l'entrée
et se stocke déjà (`exhausted`).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `cd61a47c`)

`unsupported_ability: replacement` est la **première ligne du backlog** : 32 cartes au premier
refus, **23 au seul obstacle**. Relevées une par une, **17 des 21 cartes distinctes** ne sont pas
des Replacements au sens de la 370 (« *would … instead* ») mais **l'état d'entrée** d'un permanent —
la grammaire les écrit `replacement {watchedEvent: entered_board, replacement: ready|exhaust
self}` parce que la 359.2.c fait entrer une unité **épuisée** par défaut et que « *I enter ready* »
remplace ce défaut :

| forme | cartes | ce que la carte écrit |
|---|---|---|
| **inconditionnelle, sur soi** | 5 | « *I enter ready* » — Arena Kingpin, Eager Drakehound, Vanguard Attendant, Yi Honed, Warwick Hunter (déjà `entered ready`?) ; « *This enters exhausted* » (un Gear, l'inverse de la 359.2.d) — Iron Ballista, Scryer's Bloom, Hextech Formula |
| **conditionnelle, sur soi** | 9 | « *I enter ready if you control another Dragon* » (Direwing), « *… if you have two or fewer cards in hand* » (Dunebreaker), « *… if you have a card with my name in your trash* » (Shadow Assassin), « *If a friendly unit died during your Beginning Phase this turn* » (Shadow Watcher), « *If a unit died this turn* » (Towering Pairofant), « *If an opponent controls a battlefield* » (Vayne Hunter ×2), « *… two or more other units in your base* » (Xin Zhao), « *If an opponent controls a stunned unit, I cost 2 less and enter ready* » (Monch), `[Level 3] +1 [M] and enter ready` (Scorchclaw) |
| **sur les AUTRES** | 3 | « *Other friendly units enter ready* » (Magma Wurm), « *Your tokens enter ready* » (Renata Glasc), « *Friendly units enter ready this turn* » (Bushwhack — **retardé**, task-86) |
| **vrais Replacements (370)** | 4 | Otterpus (« *would score … draw 1 instead* »), Void Hatchling, Zilean, + `static:would_instead` 5 (Zhonya, The Boss ×2, Altar of Blood) — **hors périmètre** |

```
359.2.c.  If it is a Unit, it enters the Board exhausted at the Location that was chosen.
359.2.d.  If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
805.6.    [Accelerate — « does not enter exhausted and then become ready »]
363.      Passive Abilities apply as long as their source is on the board.
370.1.c.  Replacement Effects are applied before any qualifying event has actually occurred.
```

<a id="trois-sources"></a>
## L'état d'entrée a TROIS sources, et deux sont déjà écrites (remarque Raulnet, 2026-09-06)

**`[Accelerate]` n'est pas un état d'entrée mais un COÛT** — « *pay [1][C] to have me enter ready* »
(805) : l'état est la **conséquence** d'un coût additionnel déclaré à l'annonce, et c'est ce que la
task-42 a écrit (`AdditionalCost::entersReady()`, `PlayCard:1899`). « *Enter ready* » sans coût est
une autre chose, et le corpus l'écrit à **trois endroits** :

| source | ce qui décide | exemple | état |
|---|---|---|---|
| un **coût payé** à l'annonce | le joueur, en payant (805) | `[Accelerate]` | **écrit** (42) |
| l'**instruction qui joue l'objet** | l'effet, sur son descripteur (184.1 : « *the effect may state that the token enters ready or exhausted* ») | « *Play a **ready** 3 [M] Sprite unit token* » (Sprite Burst, Trevor Snoozebottom, Sprite Mother — 16 nœuds `entersReady: true`), « *play a Gold gear token **exhausted*** » (30 nœuds `false`) | **écrit** (55, `CreatedToken::$entersReady`, `CreateToken.php:81`) |
| le **texte de la carte qui entre**, ou une **passive amie** | la carte elle-même (359.2.c remplacée) | « *I enter ready* », « *This enters exhausted* », « *Other friendly units enter ready* », « *Your tokens enter ready* » | **CETTE task** |
| une **fenêtre** | un sort résolu plus tôt (390.4) | « *Units you play this turn enter ready* » | task-86 |

**Ce que ça décide pour le site** : `PlayCard:1899` lit aujourd'hui deux sources (le type par
défaut, le coût déclaré) ; il en lira **une de plus** (la carte et les passives amies), puis la 86
une quatrième (la fenêtre). Un token, lui, passe par `CreateToken` où la 184.1 est déjà lue — et un
token « *your tokens enter ready* » (Renata) demande que **les deux sites** consultent la passive
amie : c'est le ⚖️ n°1 de T2, avec deux lecteurs et un seul producteur.

**Ce que le moteur fait déjà** : `PlayCard.php:1895-1905` décide l'état d'entrée en **un seul
appel** — `$entersReady = $isNonUnitGear || [Accelerate] déclaré` puis `setExhausted(!$entersReady)`
— avec le commentaire « *805.6 : does not enter exhausted and then become ready* ». `CreatedToken`
(55) a le même site pour un token. **La 805 est un état d'entrée écrit par la règle ; cette task
écrit ceux que la CARTE écrit**, au même site, une lecture de plus.

## Mesure d'entrée (à rejouer)

Coverage **après la 84** ; la ligne `replacement` (32) + `static:would_instead` (5) +
`static:replacement`/`static:empowered:replacement`/`static:level:replacement` (1+2+1) avec leurs
cartes, **triées entrée / vrai Replacement** par `watchedEvent: entered_board` ; pour chaque
conditionnelle, la condition est-elle écrite par la 84 (compte, comparaison, existence) ou par la 75
(registre : « *a unit died this turn* ») ; `game:measure` Lux/Garen et **une paire portant `Eager
Drakehound`, `Vanguard Attendant` ou `Vayne, Hunter`** (`Lux Proving Grounds` porte-t-elle Vayne ?).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Play/PlayCard.php:1895-1905` — **le site** (359.2.c/d + 805.6) ;
  `AdditionalCost::entersReady()` (`:250`) — la source « coût » ; `CreatedToken.php:36-60`
  `#le-descripteur-ecrit-letat` et `CreateToken.php:78-81` — la source « instruction » (184.1),
  **déjà lue** : un token « *ready* » entre prêt, un Gold « *exhausted* » entre épuisé ;
- `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php` — les passives amies (363), la
  condition (`#la-condition-na-aucun-occupant` — la 84 la remplit), `#pas-la-portee-self` ;
  `RiftboundEffectCompiler::assertStaticAbility()` ; `EmpoweredAbility`, `LevelAbility` (les deux
  Dependent Abilities, dont **Scorchclaw** « *[Level 3] enter ready* ») ;
- `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` (75) — « *if a unit died this turn* »
  (Towering Pairofant), « *during your Beginning Phase* » (Shadow Watcher — le registre porte-t-il
  la phase ? sinon nommer) ;
- `src/Plugin/Riftbound/Game/Effect/Condition/` (84) — `CountMatches`, la comparaison de main ;
- `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` — `friendlyGrantsIn()` `#chaque-ami` : le
  balayage des passives **amies** sur le Board — « *Other friendly units enter ready* » (Magma Wurm)
  est une passive amie lue **à l'entrée d'une autre unité**, pas une couche de Might ;
- `docs/tasks/task-42-*.md` T1 — `[Accelerate]` entre prête : « *l'unité entre PRÊTE (359.2.d)* ».

## Spécification — trois tranches, un commit chacune

### T1 — l'état d'entrée écrit sur SOI, inconditionnel

1. **Tranché par la règle** : `replacement {watchedEvent: entered_board, subject: self,
   replacement: ready|exhaust self}` sans `filters` est une **caractéristique d'entrée** de la
   carte (359.2.c remplacée par le texte de la carte), lue par `RiftboundPrintedCharacteristics`
   (ou le lecteur courant des caractéristiques imprimées) comme `entersReady: bool|null` — `null`
   = le défaut de la règle. `PlayCard:1899` la lit à côté de `[Accelerate]` : **une lecture de
   plus au même site**, `setExhausted()` appelé **une fois** (805.6). Le compilateur cesse de
   refuser cette forme sous `replacement` ; toute autre `watchedEvent` reste `replacement`, par son
   nom (`replacement:{event}`).
2. Un Gear « *enters exhausted* » (Iron Ballista) : l'inverse, même champ, `false`.
3. Coverage : `replacement` 32 → N, somme close carte par carte (Scryer's Bloom retombe sur son
   coût `kill this`, Arena Kingpin sur son activation ?).

### T2 — CONDITIONNEL, et sur les AUTRES

4. `filters[]` sur l'entrée = la condition (`existence`, `comparison`, le registre) lue par
   `ExistenceConditionShape` (84) — **relue à l'entrée**, jamais stockée ; une condition que la 84
   refuse laisse la carte refusée sous **le nom de la condition** et non sous `replacement`.
   Shadow Assassin (« *a card with my name in your trash* ») : un compte au Trash par nom — le
   `TargetRequirement` a-t-il une zone ? sinon nommer.
5. **⚖️ n°1 — « *Other friendly units enter ready* » / « *Your tokens enter ready* »** : une
   **passive amie** (363) lue à l'entrée d'une autre unité — **option A (recommandée)** : le site
   de `PlayCard:1899` interroge `PassiveAbility::friendlyGrantsIn()` étendu d'une sorte
   `entry_state` (le balayage `#chaque-ami` existe, la sorte manque), avec le filtre de la passive
   (`unit`, `friendly`, `token`, `excludes: self`) ; **option B** : un `ActiveEffect` — refusée, une
   passive ne se stocke pas (363, `#derive-jamais-stocke`). Magma Wurm et Renata entrent si leur
   filtre compile.
6. **Tranché par la règle — l'ordre** : « enter ready » écrit par la carte, par `[Accelerate]`, ou
   par une passive amie disent tous **prêt**, et « *enters exhausted* » **épuisé** ; si les deux
   s'appliquent à la même entrée (un Gear « *enters exhausted* » sous une passive « *your gear enter
   ready* » — **aucun occupant au corpus**, mesurer), c'est la 370.2 (un remplacement par événement)
   et l'ordre de la 476 (le contrôleur choisit) — **refuser par son nom** plutôt que trancher sans
   occupant.

### T3 — la mesure

7. Lux/Garen graine par graine (Vayne Hunter est-elle dans une liste ? — si oui la partie **bouge** :
   une unité prête au tour où elle entre peut bouger le même tour, 144.2) ; la paire de la mesure
   d'entrée : unités entrées prêtes par leur texte / par condition vraie / par une passive amie, et
   ce que ça change (Moves supplémentaires au tour d'entrée).
8. Documentation : ce dossier ; `.agent/moteur.md` (§ « Ce que l'OFFRE porte » : l'état d'entrée ;
   `PlayCard:1899` trois lectures) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close (32 + 5 + 4), listes de corpus, `make test` / `test-suites-check`
/ `stan` / `cs` / `rules-check` / `db-e2e`, backlog (la ligne `replacement` ne porte plus que les
vrais Replacements, **renommée** `replacement:{event}`).

## Hors périmètre — nommé

- **les vrais Replacements (370)** — « *would … instead* » : Otterpus, Void Hatchling, Zilean, Zhonya,
  The Boss, Altar of Blood, Symbol of the Solari — un point d'interception **avant** l'événement
  (370.1.c), une task à part et un ⚖️ de conception ;
- **« *this turn* »** (Bushwhack, Confront, Sun Disc — « *units you play this turn enter ready* ») —
  task-86, qui réutilise le site de T2 avec une fenêtre ;
- « *a card with my name in your trash* » si le filtre n'a pas de zone ;
- tout JS/CSS.
