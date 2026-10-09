# Task 64 — `[Level]` (824) : la première Dependent Ability lue sur une ressource du JOUEUR, et l'XP qui se dépense (730.2)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

---

## Livrée — 2026-09-04

Trois tranches, trois commits WIP, sur `d468f50`.

| Tranche | Ce qui est écrit |
|---|---|
| **T1** (`90a0065`) | `PlayerXpAtLeast`, `PlayerXpBelow`, `AllOf` — les deux premiers `BoardPredicate` à lire une ressource du **joueur** (729) et non un objet du plateau (731) ; `XpConditionShape`, le lecteur PARTAGÉ des deux familles ; `xp` entre au dictionnaire de `CostModifierShape` |
| **T2** (`557d1d6`) | `LevelAbility` (le lecteur du `[Text]`, partagé entre le compilateur et la source imprimée), `LevelGrant` (un `ContinuousGrant` + son SEUIL), `PrintedCharacteristics::levelGrants()` — la **septième** source du `LayersResolver` et la **quatrième** du `KeywordsResolver` |
| **T3** (`473db42`) | `Player::spendXp()` (730.2), `ActivationCosts::$xp`, `PlayCard::assertXpPayable()`, `paidWith` qui gagne `xp:{n}` |

### Les trois écarts au cadrage, nommés

1. **`PlayerXpBelow` n'était pas demandé** (T1) : les cinq conditions `logical` du corpus sont des
   **bandes** (`xp >= 3 et xp < 6`) que la grammaire produit en désucrant des niveaux successifs, et
   la borne haute est la 824.1.d. Sans elle, la tranche n'aurait fait entrer personne.
2. **L'XP est un CHAMP d'`ActivationCosts` et non un `case` d'`ActivationCost`** (T3). Le cadrage
   écrit « `ActivationCosts` gagne la forme `xp` à côté d'`exhaust`, `kill`, `spend_buff` » ; cette
   énumération est fermée par une phrase — « *la source paie avec elle-même* » (`#self`) — et l'XP
   est marqué sur le **JOUEUR** (729.1) sans être un Game Object (731). Lui donner un `case`
   rendrait fausse la seule phrase qui borne la famille, et « cet objet peut-il payer ? » n'aurait
   plus de réponse uniforme. Il porte en outre un **montant**, qu'un `case` ne transporte pas. Il se
   paie **quand même** à la 357.2 et voyage dans le **même** `paidWith`.
3. **La 821 refuse un coût d'`[Equip]` en XP** (T3) : `equipCostOf()` rend `null` sur une composante
   XP. Un `[Equip]` se paie **sans activer la capacité** (821.1.c.6), donc ce chemin rend un
   `CardCost` que `PaymentSolver` couvre et n'a **aucun site** où dépenser autre chose. Le coût est
   LU (la 729 le compte depuis cette task) et reste **illisible pour la 821** —
   `Shepherd's Heirloom` (unl-158-219) en est l'unique occupant, et le recensement des 40 Equipment
   reste à **32** lisibles avec un motif renommé.

### Ce que le CADRAGE annonçait et que la MESURE corrige

- **`Shepherd's Heirloom` n'écrit PAS son XP dans un `costChoices`** : elle l'écrit en coût
  d'activation ordinaire (`abilities[].costs[]`), et c'est `Conscription` (unl-140-219) qui porte le
  `costChoices`. Le cadrage avait interverti les deux.
- **`Scorchclaw` (unl-016-219) accorde son `[Level 3]` et reste refusée** — quatre cartes accordent,
  trois entrent dans les listes de corpus. La lecture est une propriété de l'**artefact**, l'offre
  une propriété du **moteur entier**, et `RiftboundPassiveAbilityTest`
  `#un-seul-lecteur-du-niveau` mesure l'écart dans les deux sens.

## Mesures

<a id="coverage-64"></a>
### `riftbound:effects:coverage` — entrée et sortie

Entrée mesurée sur `d468f50` (le point de départ du worktree), sortie sur `473db42`.

| | jouables | sans effet | refusées | inertes |
|---|---|---|---|---|
| **entrée** (`d468f50`) | 34 | 205 | 941 | 7 |
| après **T1** | 35 | 205 | 940 | 7 |
| après **T2** | 35 | 208 | 937 | 7 |
| après **T3** (sortie) | **35** | **215** | **930** | **7** |

**`inert` ne bouge pas d'un cran** et `GameEvent` non plus : aucun émetteur n'est né, aucun
déclencheur n'a changé de verdict. **Zéro schéma ne monte** — rien n'est stocké : la condition de
niveau est **relue** à chaque calcul (`ActiveEffect` n'a pas de champ condition), et l'XP était déjà
dans le payload depuis la task-61.

Les motifs qui bougent, somme close :

| Motif | entrée → sortie | Ce qu'il dit |
|---|---|---|
| `static:condition:comparison` | 14 → **3** | la condition d'un niveau n'est plus la forme d'un nœud mais un prédicat |
| `static:cost_modifier:condition:logical` | 3 → **0** | les bandes de `Concentrate` et `Master Yi, Unstoppable` |
| `activated_cost:xp` | 10 → **0** | la 729 est comptée |
| `static:level:target:each` | 0 → **3** | `Wuju Master` ×3 — « *Your units have…* » sous une condition de joueur |
| `static:level:operation:restrict_permission` | 0 → **2** | `Master Yi, Unstoppable`, son Level 16 |
| `static:level:{replacement,duration,action,triggered}` | 0 → **1** chacun | les quatre autres natures, hors périmètre et nommées |
| `replacement` | 30 → 31, `static:triggered` 9 → 8, `static:action` 4 → 3, `static:replacement` 2 → 1 | des refus qui descendent d'une couche |

**Les DEUX listes de corpus gagnent HUIT lignes chacune, et l'écart reste 11** :
112 → **120** (plateau vide) et 123 → **131** (une unité au Board).

| Entrante | Par quelle tranche | Ce qui la bloquait |
|---|---|---|
| `Concentrate` (unl-091-219) | T1 | une remise sur son propre coût, sous une bande d'XP |
| `Gustwalker` (unl-075-219) | T2 | « *[Level 3] I have +1 [M] and [Ganking]* » — les deux couches de la 477 |
| `Gemhand Hunter` (unl-094-219) | T2 | « *[Level 6] I have +1 [M]* » |
| `Targonian Visionary` (unl-098-219) | T2 | « *[Level 11] I have +3 [M]* » |
| `Crowd Favorite` (unl-102-219) | T3 | « *Spend 2 XP:* » |
| `Megatusk` (unl-126-219) | T3 | « *Spend 3 XP:* » |
| `Shepherd's Heirloom` (unl-158-219) | T3 | « *Spend 1 XP:* » sur son `[Equip]` |
| `Enthralling Protector` (unl-162-219) | T3 | « *Spend 2 XP:* » |

**La somme close du cadrage tient : 19 + 19.** Dix-neuf cartes portent un `[Level]` désucré
(29 nœuds) et dix-neuf un coût `resource: xp` — dont **douze** en coût d'ACTIVATION, les seules que
T3 couvre ; les sept autres l'écrivent dans un `costChoices` ou dans un `cost` d'instruction (419.3)
et restent dehors. Aucune carte n'est dans les deux ensembles.

<a id="cpu-64"></a>
### La remesure CPU contre CPU

`riftbound:game:measure`, 30 parties, graines 1..30.

**Paire de référence, `deck_plan` des deux côtés — RIEN NE BOUGE, au chiffre près :**

| `Lux Proving Grounds` / `Garen Proving Grounds` | task-63 | task-64 |
|---|---|---|
| Résultat | 24-6, 30/30 | **24-6, 30/30** |
| Demi-tours (min/max/moy/σ) | 17 / 40 / 23,7 / 4,9 | **17 / 40 / 23,7 / 4,9** |
| Pas | 12 645 | **12 645** |
| Effets résolus | `draw` 185, `deal_damage` 96, `kill` 51, `modifier:might` 19 | **identiques** |

C'est le résultat attendu et il se lit : **aucun des deux decks ne porte de `[Level]` ni de coût en
XP**, donc trois tranches de moteur ne déplacent pas une graine.

**La paire qui PORTE les deux mécaniques**, `Vex Champion Deck` contre elle-même — 5 cartes de
niveau, 3 de `[Hunt]` (l'écrivain d'XP de la task-61) et 1 coût en XP dans la même liste :

| | avant (`d468f50`) | après (`473db42`) |
|---|---|---|
| Résultat | 22-8, 30/30 | 19-11, 30/30 |
| Demi-tours (min/max/moy/σ) | 17 / 51 / 22,6 / 6,6 | 17 / 39 / **23,3** / 5,2 |
| Pas | 8 520 | **9 104** |
| Cartes jouées | 199 | **230** |
| Taps (`add:`) | 705 | **905** |
| Résolutions | 98 | **101** |
| `gain_xp` résolus | 98 | **101** |

⚠️ **Elle ne se joue PAS sous `deck_plan`, et le motif est un défaut ANTÉRIEUR à cette task** :
`ChainCriteriaFactory` refuse le playbook de `Vex Champion Deck` (« *carries no chain
`event:unit_stunned`* … *It does carry: nothing at all* ») — **sur `d468f50` comme sur cette
branche**. La mesure est donc prise sous `unplayable_first_turn` des deux côtés, une politique
nommée, et les deux colonnes sont comparables entre elles et à rien d'autre.

**+31 cartes jouées et +200 taps pour 30 parties**, soit environ une carte de plus par partie : c'est
`Megatusk`, le seul exemplaire de cette liste que T3 fait entrer. Les cinq cartes de niveau de ce
deck ne compilent toujours pas.

<a id="lxp-en-partie"></a>
### L'XP en partie, lue dans les snapshots

`select max((state->'players'->i->>'xp')::int) …` sur les 30 sessions de chaque bloc :

| | avant | après |
|---|---|---|
| XP maximal atteint | **10** | **10** |
| parties où un siège atteint **3** (le seuil de `[Level 3]`) | 22 / 30 | **22 / 30** |
| parties où un siège atteint **6** | 8 / 30 | 5 / 30 |

**Le seuil le plus bas est franchi dans 22 parties sur 30, et AUCUN accord de niveau ne s'applique
jamais** — c'est la mesure la plus utile de ce dossier, et elle est négative :

- **aucun deck du corpus ne porte l'une des trois cartes de niveau qui compilent**
  (`Gustwalker`, `Gemhand Hunter`, `Targonian Visionary`) — vérifié sur les 36 listes ;
- **un siège CPU n'active jamais** (`.agent/moteur.md`), donc la dépense d'XP de T3 n'a **aucun
  occupant** en partie CPU contre CPU non plus.

Les deux mécanismes sont donc éprouvés au **moteur** (unitaire) et sur le **chemin HTTP** depuis un
plateau monté à la main, jamais par une partie réelle. **Ce qui le débloquerait n'est pas une carte
mais une politique CPU qui active** — le même mur que `order_triggers`, `[Accelerate]` et
`[Empower]` (`.agent/plateau.md`).

Le chiffre qui MONTE de 98 à 101 est `gain_xp`, c'est-à-dire la task-61 : les parties divergent dès
que l'offre change, donc trois déclenchements de plus sont du bruit de divergence et non un effet
mesuré de cette task.

### Ce que la documentation gagne, et ce qu'elle ne gagne pas

`EffectDictionary.json` et `KeywordDictionary.json` **ne bougent pas** : `gain_xp` (740, RESOURCE)
et `level` (824, avec son paramètre `threshold`) y sont déjà exacts, et **dépenser de l'XP est un
COÛT et non un effet** — il n'a rien à faire dans un dictionnaire d'effets.

`docs/rules-citations.md` est régénéré (`make rules-index`) : 21 653 → **21 913** citations,
1 272 → **1 274** règles distinctes, et les **115** citations vers un numéro inexistant sont
**inchangées** — cette task n'en ajoute aucune.

## Hors périmètre — ce qui reste dehors après la livraison

Tout ce que le cadrage nomme, plus deux constats de mesure :

- les **12 nœuds** de niveau dont le corps est une NATURE (`replacement`, `activated`, `action`,
  `triggered`, `restrict_permission`) — désormais comptés sous `static:level:{sorte}` ;
- les **7 cartes** dont le coût en XP vit dans un `costChoices` ou dans un `cost` d'instruction ;
- **le playbook de `Vex Champion Deck`**, qui déclare une chaîne que la liste ne porte pas
  (défaut antérieur, reproduit sur `d468f50`) ;
- **15 tests de `tests/Api/DeckChainsControllerTest.php`** rouges **sur `d468f50` comme ici**, en
  base de test reconstruite — probablement le même défaut que le précédent. Aucun n'est touché par
  cette task, et aucun n'a été « réparé » pour rendre un rapport vert.

<a id="rouges-du-worktree"></a>
**⚠️ CORRECTION DATÉE (Fable, 2026-09-04, après le merge `dec4456`) : ces deux rouges N'EXISTENT PAS
sur `main`.** Rejoué à la racine après le merge, artefacts CardAst **régénérés** (`riftbound:ast:generate`)
pour que le vert ne soit pas celui d'une copie périmée : `DeckChainsControllerTest` **23/23 verts**,
`riftbound:playbook:derive` rend « 36 decks — 0 écrit, 26 inchangés, 10 sans chaîne » (le playbook de
`Vex Champion Deck` est celui que l'étude dérive encore), et la coverage reste 35 / 215 / 930. Les deux
sont donc un état de l'**environnement du worktree** — sa copie des artefacts (`Resources/Knowledge/
CardAst`, gitignorée, générée par root dans son conteneur) et non un défaut du dépôt ; la cause exacte
de l'écart côté worktree n'est pas établie. Ce que ça change : la mesure Vex contre Vex ci-dessus
reste valable **telle qu'elle est prise** (sous `unplayable_first_turn`, une politique nommée), mais
son motif « le playbook est cassé » est faux — elle aurait pu se prendre sous `deck_plan`. La
task-66, livrée le même soir depuis un autre worktree, a rencontré les **mêmes 15 rouges** avec le
même verdict sur `main`.
