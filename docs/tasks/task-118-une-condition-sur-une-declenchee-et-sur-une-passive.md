# Task 118 — une CONDITION sur une déclenchée (383.2.a) et sur une passive (363) : les prédicats de la task-84, lus à deux sites de plus

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` — la table de ce qu'une condition sait lire et qui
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
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` — la table gagne la
   ligne « une DÉCLENCHÉE » et « un modificateur de coût à l'origine » ; `make measures-index`.

## Hors périmètre — nommé

- **un cumul sur le tour** (`resource_spent:scope:this_turn`, Jhin) — nommé depuis la 98 ;
- **un Replacement** (Symbol of the Solari, 370) ;
- **`static:optional`** (8 au premier refus) et **`static:trigger_amplifier`** (5) : d'autres
  formes de passive, chacune sa task.

---

## Livrée — T1 (2026-09-14)

### Ce que le cadrage annonçait, et ce que la GRAMMAIRE a dit

**Trois écarts, tous trouvés en lisant les artefacts avant d'écrire une ligne.** Ils ne changent pas
les deux ⚖️ (confirmés en A) ; ils changent **qui entre**.

| Carte | Ce que le cadrage annonçait | Ce que l'artefact écrit |
|---|---|---|
| `Sona, Harmonious` (ogn-073-298) | entre par `SourceIsAtABattlefield` | sa condition est LUE, et elle bute un cran plus bas — `unsupported_field: ready.amount` (« *ready 4 friendly runes* ») |
| `Vex, Apathetic` (unl-150-219, -a) | idem | idem, et elle bute sur son SUJET — `trigger_subject_unknown: any/unrecorded` |
| `Forgotten Library` (unl-211-219) | un prédicat `SourceLocationIsControlledBy(self)` à écrire | la grammaire n'écrit **ni** le contrôleur **ni** le lieu : « *while you control this battlefield* » sort en `existence` de déterminant `self`. La lire ferait partir la capacité quand la carte dit qu'elle dort, donc elle est refusée par son nom |
| `Keeper of Law` (ven-119-166) | un compte PAR LIEU, `CountMatches` restreint à un Battlefield | la grammaire PERD le « *with exactly two units there* » — son artefact n'écrit qu'une existence de battlefield ami. Le refus n'est donc pas `condition:count:per_location` mais `condition:existence`, et **ce qui la débloquerait est la grammaire** |
| les six `static:conditional` | une condition sur `ability.condition` | elle vit **dans** le modificateur, en nœud `conditional` — d'où {@see \App\Plugin\Riftbound\Service\GameSetup\ConditionalPassiveShape}, que le cadrage n'avait pas prévu |

### Ce qui est écrit

**T1a — la condition d'une DÉCLENCHÉE (383.2.a, ⚖️ n°1 option A).** `TriggerListener` porte
`?BoardPredicate $condition` comme il porte `requiresLegion`, le détecteur la relit à chaque fait
(`RiftboundTriggerDetector::matches()` `#la-condition-dune-declenchee`, après Empowered et Legion),
et `RiftboundEffectCompiler::assertTriggerable()` la lit **au rang exact** où le refus en bloc
vivait — la déplacer plus bas ferait qu'une carte à condition illisible ET à événement non émis
deviendrait INERTE au lieu d'être refusée, donc qu'une ligne de couverture changerait de colonne sans
qu'une mécanique ait été écrite.

`TriggerConditionShape` est le **quatrième aiguilleur** et non un quatrième lecteur de forme : les
trois `*ConditionShape` existants sont appelés tels quels, et ce qui lui est propre est la **liste
des formes qu'il a le droit de lire** — une comparaison entre autres, ce qu'une passive ne peut pas
(la 476 n'a rien à protéger à la détection). La négation (ADR 0052) est récursive dans l'aiguilleur.

**T1b — la comparaison de DEUX comptes (355.9, 740.1.a).** `CountsCompare` décrit ses deux
populations par le même `TargetRequirement` et les balaie par le même `BoardPopulation` que
`CountMatches` ; les deux côtés sont lus relativement au **même** siège, donc le prédicat répond à
l'envers pour l'autre joueur sur le même plateau. `ComparisonConditionShape` la lit (son
`comparison:count` à 2 nœuds est vidé) et refuse chaque côté par son nom.

**T1c — les passives à condition (⚖️ n°2 option A).** `ConditionalPassiveShape` déballe un nœud
`conditional` de modificateur ; `PassiveAbility` traduit un `replacesPrevious` en **deux accords que
rien ne peut satisfaire ensemble** (`#un-montant-conditionnel`), et `CostModifierShape` voit
désormais à travers l'enveloppe. `PlayOriginRequirement` porte l'origine d'un acte de jeu —
**pas** un `BoardPredicate`, elle n'interroge aucun plateau — et `CostResolver::totalFor()` la reçoit
en `playedFrom` de ses **trois** appelants : `PlayCard::complete()` (`$item->origin`), le `play` de la
419.3 (Trash ou Bannissement) et l'offre, qui la DÉRIVE de la zone qui tient l'instance parce
qu'`among()` traverse la main et la Champion Zone dans le même passage.

**T1d — le « *here* » d'un LIEU, côté CIBLAGE.** `RiftboundTargetView::locationOf()` résout
désormais le « here » d'une carte de Battlefield à son **propre index**
(`#la-carte-dun-lieu-est-le-lieu`), la lecture que `PermissionRestrictions::sources()` faisait déjà
côté PASSIVES depuis la task-89. Défaut trouvé par la task-117 et confié à cette task ; il est
ANTÉRIEUR à l'une comme à l'autre.

### Un élargissement ASSUMÉ, et son coût mesuré

`SourceConditionShape` lit désormais tout état de `TargetState` (`#letat-est-le-quatrieme`) — c'était
le seul moyen de donner `is_empowered` à `Rage Amplifier` sans écrire un second dictionnaire de noms,
ce que `#jamais-deux-listes` refuse. Ce dictionnaire sert **quatre** appelants, donc l'élargissement
les touche tous les quatre :

- **une entrante de plus** : `Wizened Elder` (ogn-065-298, « *While I'm buffed, I have an additional
  +1 [M]* »), qui était refusée sous `static:condition:named:is_buffed` ;
- **un refus déplacé** : la seconde porteuse d'`is_buffed` tombe désormais sur
  `static:grant_keyword:ganking:no_continuous_reader` — sa condition est lisible, son mot-clef ne
  l'est pas ;
- **deux lignes de test rectifiées** : `conditional:named:is_empowered` et
  `static:condition:named:is_buffed` deviennent `:subject` — ce qui refuse n'est plus le NOM mais la
  **portée** que la 359.3.f.1 exige. Aucun des six états ne lit une Might, donc le point fixe de la
  476 ne se relance pas.

## Mesures

### La couverture — `make effects-coverage`, avant / après

| | jouables | sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (`cdb38845`) | 81 | 473 | 626 | 4 |
| après | **81** | **478** | **621** | 4 |

**CINQ cartes entrent, et aucune ne sort.** `playable` ne bouge pas d'un cran : les cinq sont des
**unités**, donc elles entrent en « sans effet » — jouer une unité n'exécute rien (383.3), sa
capacité part plus tard.

| Carte | Par quoi elle entre |
|---|---|
| `Forsaken Baccai` (ven-005-166) | la condition d'une déclenchée + la comparaison de deux comptes |
| `Oasis Raider` (ven-006-166) | idem |
| `Rage Amplifier` (ven-018-166) | le montant conditionnel d'une passive (`… instead`) |
| `Void Drone` (sfd-010-221) | la remise conditionnée à l'ORIGINE du jeu |
| `Wizened Elder` (ogn-065-298) | l'élargissement de `SourceConditionShape` à `TargetState` |

### La somme close des DOUZE du cadrage, plus `Dusk Rose Lab`

| Carte | Avant | Après |
|---|---|---|
| `Forsaken Baccai` (ven-005-166) | `unsupported_trigger: condition` | **entre** |
| `Oasis Raider` (ven-006-166) | `unsupported_trigger: condition` | **entre** |
| `Sona, Harmonious` (ogn-073-298) | `unsupported_trigger: condition` | `unsupported_field: ready.amount` |
| `Vex, Apathetic` (unl-150-219) | `unsupported_trigger: condition` | `trigger_subject_unknown: any/unrecorded` |
| `Vex, Apathetic` (unl-150a-219) | `unsupported_trigger: condition` | `trigger_subject_unknown: any/unrecorded` |
| `Forgotten Library` (unl-211-219) | `unsupported_trigger: condition` | `unsupported_trigger: condition:existence:determiner:self` |
| `Rage Amplifier` (ven-018-166) | `unsupported_ability: static:conditional` | **entre** |
| `Keeper of Law` (ven-119-166) | `unsupported_ability: static:conditional` | `unsupported_ability: static:cost_modifier:condition:existence` |
| `Void Drone` (sfd-010-221) | `unsupported_ability: static:conditional` | **entre** |
| `Jhin, Meticulous Killer` (unl-089-219) | `unsupported_ability: static:conditional` | `unsupported_ability: static:condition:comparison` |
| `Jhin, Meticulous Killer` (unl-089a-219) | `unsupported_ability: static:conditional` | `unsupported_ability: static:condition:comparison` |
| `Symbol of the Solari` (ogn-227-298) | `unsupported_ability: static:conditional` | `unsupported_ability: static:condition:logical:and` |
| `Dusk Rose Lab` (unl-209-219) | sans effet — et sa déclenchée **retirée** à chaque tour | sans effet, **et sa déclenchée cible** |

**`unsupported_trigger: condition` vaut ZÉRO** (6 → 0) et `unsupported_ability: static:conditional`
vaut **ZÉRO** (6 → 0) : les deux motifs opaques disparaissent, et les sept cartes qui restent dehors
portent chacune le nom de leur chantier.

### Les deux entrantes hors cadrage, et le refus déplacé

| Carte | Avant | Après |
|---|---|---|
| `Wizened Elder` (ogn-065-298) | `unsupported_ability: static:condition:named:is_buffed` | **entre** |
| la seconde porteuse d'`is_buffed` | `unsupported_ability: static:condition:named:is_buffed` | `unsupported_ability: static:grant_keyword:ganking:no_continuous_reader` |

### Les deux paires CPU contre CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

<a id="cpu-118"></a>

| Paire | Score | Pas | Terminées | Gels |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | **14-16** | **17 270** | 30/30 | **0** |
| `Leblanc Tempo Primer` / `Renekton Draft` — avant (`cdb38845`) | 23-7 | 12 568 | 30/30 | 0 |
| `Leblanc Tempo Primer` / `Renekton Draft` — après | 23-7 | **12 919** | 30/30 | **0** |

**La paire de référence est IDENTIQUE au caractère près** — 14-16 et 17 270 pas, la valeur publiée
depuis la task-107 : aucune des deux listes ne porte l'une des cinq entrantes ni un lieu qui cible
« ici ».

**La seconde paire est celle qui porte le travail**, et elle a été choisie pour ça :
`Leblanc Tempo Primer` joue `Dusk Rose Lab` (le « here » d'un lieu) et `Renekton Draft` joue
`Oasis Raider` (la comparaison de deux comptes). **Le score ne bouge pas** (23-7) ; ce qui bouge est
ce qui se passe :

| | avant | après |
|---|---|---|
| `cost_gated` résolus | **0** | **53** |
| choix de cible | 32 | **61** |
| résolutions | 358 | **420** |
| `modifier:grant_keyword:ganking:this_turn` | **0** | **3** |
| `modifier:might:increase:this_turn` | 165 | 174 |

### Le compte de déclenchées PARTIES / NON PARTIES, relu des SNAPSHOTS

Les deux comptes ci-dessous sont **re-dérivés des 12 949 snapshots** de la seconde paire — le
prédicat rejoué à la main sur l'état écrit, jamais lu d'un compteur du moteur.

| Capacité | Occasions | Elle part | Elle ne part pas |
|---|---|---|---|
| `Oasis Raider` — « *If you control fewer runes than an opponent at the start of your Beginning Phase* » | **4** (elle est au Board au début de SON tour) | **3** (moins de runes que l'adversaire) | **1** (autant ou plus) |
| `Dusk Rose Lab` — « *At the start of your Beginning Phase, you may kill a unit you control here* » | **83** (Beginning Phases de son contrôleur) | **53** | **30** (aucune unité amie AU LIEU — 383.3.a.2) |

**Les 3 d'Oasis Raider sont EXACTEMENT les 3 `ganking` du tableau d'effets** : la re-dérivation et le
moteur tombent sur le même nombre, ce qui est le seul contrôle que ces deux mesures puissent se
donner l'une à l'autre.

**Les 53 de `Dusk Rose Lab` sont 53 `rescost:decline:p0:unl-209-219:0` au journal** — la politique CPU
DÉCLINE (`declines_optional_costs`), donc personne ne tue ni ne pioche : ce qui a changé n'est pas une
issue mais le fait que **la question se pose**. Avant, les **83** partaient et étaient retirées
aussitôt sous `chain:no_legal_target`, parce que `RiftboundTargetView::locationOf()` ne savait pas
qu'une carte de Battlefield EST le lieu. Les **30** qui restent non parties le sont pour la bonne
raison — aucune unité amie n'est à ce lieu-là — et non parce que le moteur ne sait pas lire « here ».
