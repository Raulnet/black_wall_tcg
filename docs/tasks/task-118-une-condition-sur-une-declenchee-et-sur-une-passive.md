# Task 118 — une CONDITION sur une déclenchée (383.2.a) et sur une passive (363) : les prédicats de la task-84, lus à deux sites de plus

**Cadrée le 2026-09-14, plan 17 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : une condition se RELIT au
moment que la règle nomme, rien n'est stocké.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `5d0ae913`, 2026-09-14)

Deux familles à obstacle unique, **6 + 6 cartes**, qui posent la même question à deux sites que la
task-84 n'a pas ouverts : la 84 a écrit les prédicats (`Game/Effect/Condition/`) et les a branchés
sur un `conditional` d'effet, une passive **à accord**, un modificateur de coût
(`ExistenceConditionShape` `#trois-appelants`). Restent la CONDITION d'une déclenchée
(`RiftboundEffectCompiler.php:1961`, `UnsupportedTrigger, 'condition'` — refusée en bloc) et les
passives d'une autre forme.

### `unsupported_trigger:condition` — 6 cartes

| Carte | Le texte | La condition | Le lecteur |
|---|---|---|---|
| `Forsaken Baccai` (ven-005-166), `Oasis Raider` (ven-006-166) | *If you control fewer runes than an opponent at the start of your Beginning Phase, give me +1 [M] / +2 [M] and [Ganking] this turn.* | un compte COMPARÉ à celui d'un autre siège | `CountMatches` × 2 sièges — une COMPARAISON de deux comptes, à écrire (`CountComparison` existe : lire ce qu'elle compare) |
| `Sona, Harmonious` (ogn-073-298) | *While I'm at a battlefield, ready 4 friendly runes at the end of your turn.* | la source à un Battlefield | `SourceIsAtABattlefield` — écrit |
| `Vex, Apathetic` (unl-150-219, -a) | *When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn.* | idem | idem ; le `stun` et la permission retirée sont écrits (70, 76) |
| `Forgotten Library` (unl-211-219) | *While you control this battlefield, when you play a spell, if you spent [4] or more, [Predict].* | contrôle du lieu ET un fait d'événement | `EventFactIs` (98, `energy_spent`) — écrit ; « *you control this battlefield* » — un prédicat sur le contrôleur du LIEU où est la source (190) |

### `unsupported_ability:static:conditional` — 6 cartes

| Carte | Le texte | Ce que c'est | Issue |
|---|---|---|---|
| `Rage Amplifier` (ven-018-166) | *Your units have +1 [M]. If I'm [Empowered], they have +2 instead.* | un accord dont le MONTANT dépend de la source | `FriendlyGrant` porte déjà `condition` (84) ; ici c'est un montant conditionnel — la forme de la 116, à la couche 477.3, relu à chaque passe (la borne de la 476 tient : Empowered n'est pas une Might) |
| `Keeper of Law` (ven-119-166) | *I cost [2][Order] less if you control a battlefield with exactly two units there.* | un `CostModifier` à condition de COMPTE au lieu | `static:cost_modifier:condition:existence` est écrit (59/84) ; « *exactly two* » est une comparaison `=` sur une population au lieu — `CountMatches` avec `atSourceLocation` ? non : « *a battlefield* », n'importe lequel — un compte PAR lieu, à écrire ou à refuser par son nom |
| `Void Drone` (sfd-010-221) | *I cost [2] less to play from anywhere other than your hand.* | un `CostModifier` conditionné à l'ORIGINE du jeu | l'origine est connue au site unique du Total Cost (`PlayCard::fromOrigin()`, 419.1.a) — un prédicat `origin != hand`, nouveau, sans balayage |
| `Jhin, Meticulous Killer` (unl-089-219, -a) | *If you've spent [4] or more to play a spell this turn, you may play me for [Mind].* | un coût ALTERNATIF à condition de cumul | `resource_spent:scope:this_turn` — **refusé par son nom** depuis la 98 (un cumul sur le tour) ; reste dehors |
| `Symbol of the Solari` (ogn-227-298) | *If a combat where you are the attacker ends in a tie, recall ALL units instead.* | un Replacement (370) sur l'issue d'un Combat | **reste dehors**, par son nom (`static:would_instead`) |

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/RiftboundEffectCompiler.php:1961` — le refus en bloc de `trigger.condition` ;
  `TriggerListener` (le compilé d'une déclenchée, avec ses `alternatives` de la 95 et le
  `dependsOnLegion` de la 111) ; `RiftboundTriggerDetector` — le site où une déclenchée PART, et
  où la 111 lit déjà le registre ;
- `Service/GameSetup/ExistenceConditionShape.php` `#trois-appelants` — le lecteur de grammaire
  d'une condition, à quatre appelants demain ; `PassiveAbility.php:330,435,634` — `conditionOf()` ;
  `Game/Effect/Condition/*` — les prédicats (`CountMatches`, `CountComparison`, `UnitExists`,
  `SourceIsAtABattlefield`, `EventFactIs`, `AllOf`, `Not`…) ;
- `Game/Layers/FriendlyGrant.php:91` — `condition` (84) ; `Game/Play/CostResolver.php` et
  `CostModifier` `#derive-jamais-stocke` — le site unique du Total Cost, où l'origine du jeu est
  connue ;
- `.agent/moteur.md#compter-comparer-exister` — la table de ce qu'une condition sait lire et qui
  peut la porter.

## Spécification — deux tranches, un commit chacune

### T1 — la condition d'une déclenchée

1. **⚖️ n°1 — OÙ la condition d'une déclenchée se lit** : **option A** — à la DÉTECTION
   (`RiftboundTriggerDetector`, le site de la 812.1.c de la 111) : la 383.2.a fait d'une condition
   une partie de la Condition de déclenchement, donc une déclenchée dont la condition est fausse **ne
   part pas** — elle n'est pas posée puis retirée. Le prédicat est un `BoardPredicate` de la 84,
   lu par `ExistenceConditionShape` (quatrième appelant, préfixe `trigger:condition:`), et
   `TriggerListener` le porte comme il porte `dependsOnLegion`. **Option B** — poser sur la Chain et
   lire à la résolution (359.3.e) : ferait partir une capacité que la 383.2.a dit inactive.
2. **Les prédicats qui entrent** : `SourceIsAtABattlefield` (Sona, Vex — 3 cartes), `EventFactIs`
   pour Forgotten Library **si** « *while you control this battlefield* » se lit — un prédicat
   `SourceLocationIsControlledBy(self)` (190.2, lu sur `Battlefield::controller`) —, et la
   **comparaison de deux comptes** (Forsaken Baccai, Oasis Raider) : `CountComparison` à deux
   populations (les runes de `self` contre celles d'`opponent`), à écrire si elle ne compare qu'un
   compte à une constante. Ce qu'un prédicat ne lit pas est refusé **par son nom**
   (`trigger:condition:{forme}`), jamais en bloc.
3. **⚖️ n°2 — les passives à condition, par forme** : **option A** — trois formes entrent, chacune
   par le lecteur qui existe : `Rage Amplifier` par un **montant conditionnel** sur `FriendlyGrant`
   (la forme de la 116 lue à la 477.3, relue à chaque passe — Empowered n'est pas une Might, la
   476 tient) ; `Void Drone` par un `CostModifier` conditionné à l'**origine** du jeu (lu au site
   unique du Total Cost, où `PlayCard` connaît l'origine — 419.1.a) ; `Keeper of Law` par un compte
   PAR LIEU (`CountMatches` restreint à un Battlefield, « *any battlefield* » = il en existe un où
   le compte vaut exactement 2) **si** `BoardPopulation` sait borner à un lieu, sinon refusée par
   son nom (`static:cost_modifier:condition:count:per_location`). Jhin (cumul sur le tour) et
   Symbol of the Solari (Replacement) **restent refusées par leur nom**. **Option B** — n'entrer que
   Rage Amplifier : les deux modificateurs de coût ont chacun un lecteur qui existe à un champ près.
4. Tests : Sona à la Base ne readie rien, à un Battlefield readie 4 ; Vex stunne une unité jouée
   par l'adversaire seulement quand elle est à un Battlefield ; Forsaken Baccai avec moins / autant
   / plus de runes que l'adversaire ; Rage Amplifier Empowered ou non (+1 / +2, relu après un
   Disempower) ; Void Drone joué depuis la main (plein tarif) et depuis le Trash ou la Champion Zone
   (−2) ; Keeper of Law à 1, 2, 3 unités sur un lieu.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **77/467/636**), la somme close des douze, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 270 pas**) et une paire qui porte Vex, Sona, Forsaken Baccai ou Rage Amplifier.
   0 gel. Le compte de déclenchées parties / non parties par condition, relu des snapshots.
6. Documentation : ce dossier ; `.agent/moteur.md#compter-comparer-exister` — la table gagne la
   ligne « une DÉCLENCHÉE » et « un modificateur de coût à l'origine » ; `make measures-index`.

## Hors périmètre — nommé

- **un cumul sur le tour** (`resource_spent:scope:this_turn`, Jhin) — nommé depuis la 98 ;
- **un Replacement** (Symbol of the Solari, 370) ;
- **`static:optional`** (8 au premier refus) et **`static:trigger_amplifier`** (5) : d'autres
  formes de passive, chacune sa task.
