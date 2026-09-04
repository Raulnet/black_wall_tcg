# Task 64 — `[Level]` (824) : la première Dependent Ability lue sur une ressource du JOUEUR, et l'XP qui se dépense (730.2)

**Cadrée le 2026-09-04, TROISIÈME task du plan 6 (après la 63) — affectée à OPUS** (`opus-moteur`,
effort medium). **Le ⚖️ n°1 de ce dossier est CONFIRMÉ par Raulnet le 2026-09-04.**
**Prérequis : la task-61 mergée** — sa T1 (`[Hunt]`, 823) a écrit le premier
écrivain de `Player::$xp` (`gain_xp`, 730.1) et sert `projection.seats[i].xp` ; sans lui, une
condition sur l'XP serait vraie ou fausse pour toujours. **Discipline de contexte** : jamais un fichier
>400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ;
coverage par `--format=json --output=fichier` + script filtré ; `make test` par `tail -6` ; grouper
les commandes indépendantes dans UN appel. **Règle transverse** : rejoue la mesure d'entrée ;
contradiction de périmètre → arrêt et rapport. Les mesures s'écrivent dans **ce dossier**
(`## Mesures`), `.agent/mesures.md` est un index généré. **Trois tranches** : le prédicat, la
passive de Level, le coût en XP — chacune se livre et se mesure seule.

## Le fait

```
824.1.    Level is a Dependent Keyword.   824.1.a. formatted as "[Level [N][>] [Text]".
824.1.b.  It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
824.1.b.1 The [Text] here is the Dependent Ability.
824.1.c.  As long as the controlling player has [N] XP, then the Dependent Ability will be Active
          on the card with Level.
824.1.c.1 (changement de contrôleur → réévalué sur l'XP du NOUVEAU contrôleur)
824.1.d.  Inactive as soon as the controlling player has less than [N] XP.
729.      XP is a resource that is accrued, spent, or otherwise modified by Players.
729.2.    XP is Public Information.     730. XP can be Gained and Spent.
730.1.    To Gain XP, increase the value of XP marked on the Player.
730.2.    To Spend XP, reduce the value of XP marked on the Player.
731.      XP is not a Game Object. (cannot be targeted, readied, or exhausted)
```

**La grammaire a DÉSUCRÉ le mot-clef** : zéro artefact ne porte `keywordId: level`. Chaque
`[Level N]` est un `static` dont la `condition` est une `comparison` (`operator:
greater_than_or_equal`, `left: stat_ref xp of self`, `right: constant N`), ou un `logical` (un ET
de deux comparaisons — `Concentrate`, `Master Yi, Unstoppable`), et dont le corps est le `[Text]`.
**`of: self` y désigne le JOUEUR contrôleur (824.1.c), jamais l'objet** — c'est l'homonyme de la
portée `self` que la task-43 T2 a refusée, et le piège de nommage n°1 de cette task : les deux
« self » ne sont pas la même question.

**Empowered est le gabarit** (`EmpoweredAbility::isDependentAbility()`, task-41) : une Dependent
Ability ne pose AUCUN `ActiveEffect` — `ActiveEffect` n'a pas de champ condition, et le compilateur
refuse `while_condition` pour cette raison — elle est **RELUE à chaque lecture** par
`LayersResolver::continuousGrants()`, sans relancer le point fixe de la 476. Level suit le même
régime avec une condition de plus : au lieu de `$card->isEmpowered()`, `player(controller)->xp() >= N`.
La 824.1.c.1 (changement de contrôleur) est alors vraie sans une ligne : la relecture lit le
contrôleur COURANT.

## Mesure d'entrée (2026-09-04, `main` `90ed1df` — à REJOUER après le merge de la 61)

Coverage de sortie de la task-60 : **32 / 185 / 963**, `inert` 7, listes 96 / 105 ; la 61 déplace tout.

| Ce qui lit ou dépense l'XP | Compte | Refus courant |
|---|---|---|
| `static` à condition `stat_ref xp` — **19 cartes, 29 nœuds** (26 `comparison`, 3 `logical`) | 19 | `static:condition:comparison` / `static:condition:logical` (`PassiveAbility`), `static:cost_modifier:condition:*` (`CostModifierShape`, 3 nœuds) — **jamais** `unsupported_keyword` |
| coût `resource: xp` sur une activation ou un `[Equip]` (« *Spend N XP:* », `Shepherd's Heirloom`) | **19 artefacts** | `activated_cost:xp` (la stance nommée dans `AdditionalCostShape`, aucune forme de coût) |
| `has_gained_xp_this_turn` (une condition nommée) | 1 nœud | plus profond, hors périmètre |

Les 19 de Level : `Bandle Soldier` (3), `Combat Experience` (6), `Concentrate` (6/11), `Gemhand
Hunter` (6) H, `Gustwalker` (3) H, `Honeyfruit` (6), `Master Yi, Tempered` ×2 (6) H, `Master Yi,
Unstoppable` ×2 (3/6/11/16), `Mosstomper` (3) H, `Scorchclaw` (3) H, `Skyward Strike` (6), `Soul
Sword` (3), `Targonian Visionary` (11), `Wuju Apprentice` (6) H, `Wuju Master` ×3 (6/11). **H = porte
aussi `[Hunt]` : 7 cartes, et non les 12 que le dossier de la 61 annonce** — l'écart se mesure et se
publie, il ne se recopie pas.

**Ce que le `[Text]` FAIT, par nature** (29 nœuds) — c'est ce qui borne le périmètre :

| Nature du `[Text]` | Nœuds | Sort |
|---|---|---|
| `modifier` `arithmetic/increase/might` (+1, +3, +4) sur `self` | 10 | **T2** |
| `modifier` `ability/grant_keyword` (`ganking`, `deflect`) sur `self` | 4 | **T2** (les deux sont dans `GrantableKeywords`) |
| `cost_modifier` `own_play_cost` (`Concentrate`, `Master Yi, Unstoppable`) | 3 | **T1** (le dictionnaire de `CostModifierShape`) |
| `replacement` (« *enter ready* », `Bandle Soldier`, `Wuju Master`), `activated` (`Honeyfruit`), `action` (`Skyward Strike`), `triggered` (`Wuju Apprentice`), `restrict_permission` (Level 16) | 12 | **hors périmètre, nommés** : un `static` dont le corps est une NATURE (une capacité gagnée) et non un modificateur — `ContinuousGrantShape::assertIsModifier()` les refuse AVANT la condition, sous `static:{kind}` |

**Quatre faits du moteur** : `BoardPredicate` (task-59) est fermé par construction, quatre
implémentations, **aucune ne lit une ressource du joueur** — et le `seatIndex` qu'il reçoit EST le
contrôleur (740.1.a), donc `PlayerXpAtLeast` s'y insère sans changer la signature ; `Player::xp()` +
`addXp()` (le lecteur, et l'écrivain de la 61) — **pas de `spendXp()`** ; les coûts non standard d'une
activation (357.2, task-29 T2) sont **trois** formes fermées, `exhaust`, `kill`, `spend_buff`, servies
par `paidWith` ; la task-43 T2 a refusé `static:target:self` **en entier** pour une raison DATÉE
(`PassiveAbility.php` `#self`, `Crimson Pigeons` dont l'artefact a perdu une clause, 14/15 montants
DÉRIVÉS refusés de toute façon par 478-479).

## Références

`BoardPredicate` + ses quatre implémentations (`ChampionZoneIsEmpty`, `SourceIsAtABattlefield`,
`SourceIsInShowdown`, `UnitIsAlone`), `CostModifierShape::predicateFor()` (le dictionnaire fermé),
`CostModifier`/`CostResolver` (131.4, dérivé jamais stocké), `LayersResolver::continuousGrants()`
(`#chaque-ami`, la relecture d'Empowered), `EmpoweredAbility::isDependentAbility()`, `PassiveAbility`
(`#self`, `conditionName()`), `ContinuousGrantShape::assertIsModifier()`, `GrantableKeywords`,
`Player::$xp`/`xp()`/`addXp()`, `ActivationCosts`, `RiftboundActivateAction::coveredByPool()`/`pay()`,
`RiftboundOptionalBaseCost` (`paidWith`), `AdditionalCostShape` (la stance `activated_cost:xp`),
`RiftboundPassiveAbilityTest #crimson-pigeons` (le refus daté), `docs/tasks/task-43-static.md` T2,
`docs/tasks/task-41-empowered.md`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,
`docs/tasks/task-61-hunt-quick-draw-vision.md` T1. Règles : 824, 729-731, 740.1.a, 476-480, 357.2,
377, 818.1.c.4.

## Spécification

### T1 — le prédicat, et les trois `cost_modifier` de Level

1. **`PlayerXpAtLeast(int $n)`** implémente `BoardPredicate` : `$board->player($seatIndex)->xp() >= $n`,
   règle 824.1.c, label `xp>={n}`. Le `seatIndex` reçu est le contrôleur de la source (740.1.a) —
   c'est le « *you* » de la 824.1.b. **`logical: and`** de comparaisons (les 3 nœuds `logical`) :
   une conjonction de prédicats, écrite comme une composition et jamais comme un cinquième prédicat.
   Le `right` doit être une `constant` : un `right` dérivé (aucun au corpus, vérifier) refuse sous un
   motif nommé.
2. **`CostModifierShape` gagne `xp` dans son dictionnaire** de conditions (`is_at_battlefield`,
   `is_in_showdown`, `is_in_combat` → + `xp`), ce qui fait entrer les 3 nœuds
   `static:cost_modifier:condition:*` (`Concentrate` : « *costs 2 less* », `Master Yi, Unstoppable`).
   Le résolveur relit à chaque calcul (131.4), donc un XP gagné entre l'offre et le paiement fait
   BAISSER le prix — le contraire du cas de la 59 (une source qui meurt fait remonter), mesuré par un
   test dans les deux sens.

### T2 — la passive de Level sur le chemin des couches

3. **⚖️ n°1 — rouvrir `static:target:self`, BORNÉ. Tranché : oui, pour la seule forme « condition
   sur une ressource du joueur + montant CONSTANT (ou mot-clef accordé) sur `self` ».** Les deux
   raisons datées de la 43 T2 ne portent pas sur cette forme : les montants DÉRIVÉS restent refusés
   (478-479, rien ne bouge), et `Crimson Pigeons` reste refusée par sa condition (« *while I'm
   attacking with another unit* » n'est pas une ressource). Le test `#crimson-pigeons` reste ROUGE
   pour la même raison, redaté. Ce qu'on ouvre est une PORTE d'un seul battant : `self` + `xp` ;
   `self` + une autre condition reste `static:condition:{kind}`.
4. **La relecture, pas un `ActiveEffect`** : `LayersResolver::continuousGrants()` (ou son voisin
   pour l'Arithmetic) lit l'artefact à chaque calcul, évalue `PlayerXpAtLeast` sur le contrôleur
   COURANT de la carte (824.1.c.1 gratuite), et pose le `+N` ou le mot-clef comme Empowered le fait
   — sans relancer le point fixe de la 476 (le docblock `#chaque-ami` l'écrit déjà pour Empowered :
   dire ici que c'est la seconde source qui s'y range). **Deux niveaux sur une même carte**
   (`Concentrate` 6/11, `Master Yi` 3/6/11/16) sont deux nœuds indépendants : chacun vrai ou faux
   seul, jamais « le plus haut ».
5. **Ce qui entre et ce qui ne le fait pas, mesuré** : 14 nœuds (10 Might + 4 mots-clefs) sur 29
   sont de la forme ouverte ; les 12 autres tombent sous `static:{kind}` et sont NOMMÉS (le tableau
   ci-dessus). Une carte à plusieurs nœuds entre si TOUS ses nœuds compilent — `Master Yi,
   Unstoppable` (Level 16 `restrict_permission`) reste donc refusée, et c'est le résultat attendu.
   Chaque carte qui entre change les deux listes de corpus : publier.

### T3 — l'XP qui se DÉPENSE (730.2) : la quatrième forme de coût non standard

6. **`Player::spendXp(int $n)`** — 730.2, le miroir d'`addXp()`, qui LÈVE si `$n > xp()` (une
   ressource ne va pas sous zéro, et l'offre doit l'avoir vérifié avant). **`ActivationCosts` gagne
   la forme `xp`** à côté d'`exhaust`, `kill`, `spend_buff` (task-29 T2) : couverte ssi
   `xp() >= N`, payée par `spendXp()`, servie dans `paidWith` comme `xp:{n}` — un identifiant, jamais
   une phrase. `AdditionalCostShape` retire sa stance `activated_cost:xp` et la remplace par la forme.
7. **Deux porteurs** : les activations « *Spend N XP:* » (`Crowd Favorite`, `Enthralling Protector`,
   `Blood Rose`, `Keeper of the Hammer` ×3, `Megatusk`, `Voidreaver` ×3…) et l'`[Equip]` de
   `Shepherd's Heirloom` (818.1.c.4 : un Equip peut coûter autre chose qu'une rune) — le même
   `ActivationCosts`, donc le même code. Mesurer lesquels des 19 ENTRENT : la plupart ont un effet
   refusé plus profond (`[Buff] me`, `Stun`…) et ne bougent que de motif. **Un siège CPU n'active
   jamais** : l'occupant réel est le chemin HTTP depuis un plateau monté à la main (`activate:` avec
   un XP suffisant → `paidWith: ['xp:2']`, XP décrémenté ; insuffisant → `unavailable` sous
   `not_payable`).

### Mesures de fin

Par tranche : coverage avant/après avec la somme close **19 + 19** (Level / XP dépensé, en distinguant
la carte qui porte les deux : `Shepherd's Heirloom` n'est pas Level), `inert`, les deux listes de
corpus, `GameEvent` inchangé, **zéro schéma** (rien n'est stocké : la condition est relue, l'XP est
déjà dans le payload). `game:measure` Lux/Garen graine par graine + une paire `unl-` choisie pour
Hunt ET Level dans la même liste (les 7 H) : publier l'XP par partie, le nombre de tours où au moins
un Level est actif, et la `might` servie qui monte quand l'XP franchit N — la première mesure où
la 61 et la 64 se lisent ensemble. `make test`/`test-suites-check`/`stan`/`cs`/`rules-check`.
Documentation : ce dossier, `.agent/moteur.md` (une ligne : le `LayersResolver` a une seconde
Dependent Ability, et `BoardPredicate` lit une ressource du joueur), `.agent/routing.md` (`paidWith`
gagne `xp:{n}`), `.agent/plateau.md` (l'XP est déjà une remontée de la 61 ; ajouter « la Might qui
monte avec l'XP » à `#unite-blessee`, un cinquième producteur), `EffectDictionary` si une entrée
bouge, `make measures-index`.

## Hors périmètre — nommé

Les 12 nœuds de Level dont le corps est une NATURE (`replacement`, `activated`, `action`,
`triggered`, `restrict_permission`) — une capacité GAGNÉE sous condition est un mécanisme à part,
et `Level 16` n'a qu'un occupant ; `has_gained_xp_this_turn` (1 nœud) ; l'écart 7/12 du dossier
de la 61 (mesuré, publié, non expliqué ici) ; `Crimson Pigeons` et toute passive `self` dont la
condition n'est pas une ressource ; un `right` dérivé dans la comparaison ; une politique CPU qui
active ; tout JS/CSS (l'affichage de l'XP est une remontée de la 61, celui d'un Level actif en est
une de plus : « ce niveau est atteint » est une DONNÉE servie via `might`, pas un pixel).
