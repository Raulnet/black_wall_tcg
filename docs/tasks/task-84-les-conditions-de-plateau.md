# Task 84 — les CONDITIONS de plateau : compter, comparer, exister

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 10 (après la 83) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ tranchés par la règle, un avec
recommandation.** Zéro JS/CSS, **aucun schéma** : une condition se relit au plateau à l'instant où
elle est posée, rien n'est stocké.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `cd61a47c`)

`conditional` est le nœud « *if [condition], [effet]* », et ses conditions forment une famille de
**vingt-huit lignes** au backlog. La 35 a écrit `alone` (740.2.a) et `ChampionZoneIsEmpty`, la 64
l'XP, la 76 l'**existence à état** (`UnitExists`, `ExistenceConditionShape`). Ce qui reste est
**quatre formes**, cartes relevées :

| ligne | 1er refus | seul obstacle | forme dans l'artefact | ce que la carte écrit |
|---|---|---|---|---|
| `conditional:existence:count` | 10 | 10 | `existence {target: {determiner: at_least\|exactly, quantity: N, filter}}` | « *if you control two or more gear* » (Dropboarder), « *if you have 4+ units at that battlefield* » (Might of Demacia), « *if you control 7 or more runes* » (Tomb-Raider Barbara), « *4 or fewer runes* » (Protective Sands), « *3 or more other gear* » (Patched Porobot) |
| `conditional:existence:named_conditions` | 9 | 9 | `existence {filter.namedConditions: [is_ready\|is_at_my_battlefield\|…]}` | « *if there is a **ready** enemy unit here* » (Dune Drake), « *if there is **exactly one** other unit you control here* » (Shen ×2), « *if you have 7+ units here, you win* » (The Grand Plaza), « *a facedown card at a battlefield* » (Mushroom Pouch — `[Hidden]`, reste) |
| `conditional:comparison` | 15 | 15 | `comparison {operator, left: stat_ref\|excess_damage_assigned, right: constant}` | « *if your other units have total Might 5 or more* » (Kinkou Initiate), « *if you have one or fewer cards in your hand* » (Loose Cannon ×2), « *if you assigned 3 or more excess damage* » (Piltover Enforcer ×2, Trapping Grounds, Yeti Brawler), « *if you spent 4 or more* » (Revna, Virtuoso ×2), « *if it had 3 [M] or less* » (Death from Below, Wind and Ghosts — un **look-back**) |
| `static:condition:existence` / `:comparison` / `static:conditional` | 3 / 3 / 6 | 3 / 2 / 5 | la même condition sur une **passive** (363) | « *While you have another unit here, I have +1 [M]* » (Trusty Ramhound), « *While you have 8+ runes, +4 [M]* » (Yi Meditative), « *If you've spent 4+ … this turn, I have +4* » (Prepared Neophyte), « *I cost 2 less if you control a battlefield with exactly two units* » (Keeper of Law) |

Plus `conditional:logical` (5 — un `and`/`or` de conditions : Swain « *if you've played a non-token
unit, a non-token gear, and a spell this turn* », Affectionate Poro), `conditional:look_back` (4),
`conditional:replaces_previous` (7), `within_range` (3), `matches_filter` (3) — nommés, mesurés,
**hors périmètre sauf `logical`** (un `AllOf` existe déjà).

```
740.1.a.  "Friendly" and "enemy" are relative to the controller of the source …
142.4.b.  [la Might courante d'une unité — celle que LayersResolver sert]
108.7.    [la main — sa taille est de l'Information Publique, 128 ?]
465.2.    [la Combat Damage Step — l'excess damage y est assigné]
```

## Mesure d'entrée (à rejouer)

Coverage **51 / 266 / 863** (**après la 83**, à rejouer) ; les 28 lignes `conditional*` /
`static:condition*` avec leurs cartes et, par carte, le **second** obstacle (sonde jetable —
beaucoup de ces cartes ont un effet interne qui ne compile pas : « *you win the game* »,
`create_token`, `play` en résolution) ; `game:measure` Lux/Garen (référence) et **une paire portant
`Dropboarder`, `Kinkou Initiate` ou `Loose Cannon`**.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Effect/Condition/` — `BoardPredicate` (`isSatisfiedBy(Boardgame,
  seatIndex, ?subject)`), `UnitExists` (76), `UnitIsAlone` (35), `PlayerXpAtLeast`/`Below` (64),
  `AllOf`, `ChampionZoneIsEmpty`, `SourceIsAtABattlefield`, `SourceIsInShowdown` ;
- `src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php:75` `carriesAState()`,
  `:91` `read()` → `UnitExists` — **le lecteur à étendre** : `determiner: at_least|exactly` +
  `quantity` (un compte), `namedConditions` au-delà de l'état (`is_ready`, `is_at_my_battlefield`) ;
  « *lu UNE fois pour trois familles de refus* » (76 T3 : `conditional`, `cost_modifier`, `static`)
  — **c'est la propriété à garder** : un prédicat de plus entre par ce seul site ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` — `cardTypeIds`, `controller`,
  `atBattlefield`, `atSourceLocation`, `tag`, `state` (76) : **le filtre d'une existence est un
  `TargetRequirement`** (76), donc « *ready enemy unit here* » est `state: ready` + `controller:
  enemy` + `atSourceLocation` ; `is_ready` = `!exhausted`, le même champ que la 76 (414) ;
- `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` — `[Level N]` (824) : une condition
  **relue à chaque calcul** — le régime des passives conditionnelles ; `PassiveAbility.php:273-278`
  — la condition refusée (⚖️ n°1 de la 43) et `#pas-la-portee-self` (la portée `self` refusée, 14
  nœuds — **Kennen, Trusty Ramhound, Yi Meditative y butent AUSSI** : la 76 l'a mesuré) ;
- `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` (75) — « *if you've spent 4+ this turn* »
  demande un **montant** dans l'événement (`card_played` ne porte pas le coût payé) ; « *if a unit
  died this turn* » (85) se lit au registre ;
- `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` — l'excess damage (465.2) : **est-il porté
  par un événement** (`conquered`, `combat_won` — `EmittedEvent` n'a pas de charge utile numérique,
  task-71 famille F) ? À mesurer : sinon « *if you assigned 3 or more excess damage* » (4 cartes)
  est nommé hors périmètre ;
- `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php:393-400` — les prédicats nommés
  d'un coût (`is_at_battlefield`…), et `condition:existence` (76).

## Spécification — trois tranches, un commit chacune

### T1 — COMPTER : `at_least` / `exactly` / `at_most` sur un `TargetRequirement`

1. **Tranché par la règle** : `UnitExists` devient (ou gagne un frère) `CountMatches(requirement,
   comparison, n)` — « *two or more gear* » est `count(gear ∧ friendly) ≥ 2`, « *exactly one other
   unit here* » est `count(unit ∧ friendly ∧ atSource ∧ excludes self) = 1`, « *7 or more runes* »
   est un compte de **runes** (`cardTypeIds: rune` — la zone des runes, pas le Board : le
   `TargetRequirement` balaie-t-il les runes ? sinon un prédicat `RuneCount` à part, dit). Le
   filtre entre par `ExistenceConditionShape::read()`, **un seul site**, pour les trois familles
   (`conditional`, `cost_modifier`, `static`).
2. `namedConditions` d'existence : `is_ready` (`state: ready` — le champ de la 76 lu à l'envers),
   `is_at_my_battlefield` (= `atSourceLocation`, déjà lu par « *here* »), `is_stunned`/`is_exhausted`
   (76) ; `is_facedown` refusé par son nom (`[Hidden]`, 811).
3. Coverage : `existence:count` 10 → N, `existence:named_conditions` 9 → N, `static:condition:
   existence` 3 → N — **avec la réserve de `#pas-la-portee-self`** : une passive `self` reste
   refusée par la 43, et **⚖️ n°1 (recommandation)** : **ouvrir la portée `self` d'une passive
   conditionnelle** dans cette task (option A) — Trusty Ramhound, Yi Meditative, Kennen (76),
   Prepared Neophyte, soit 5+ cartes dont la condition est écrite ici et dont **le seul** obstacle
   restant est cette portée ; la 43 l'avait fermée « *mesurée sur 14 nœuds* » parce qu'aucune
   condition ne compilait — ce motif tombe avec T1. `LayersResolver` relit le prédicat à chaque
   calcul (le régime de `[Level N]`, jamais un `ActiveEffect`). **Option B** : laisser à une task
   « passives `self` » — refusée si le compte est ≥ 5 et que la portée coûte une ligne.

### T2 — COMPARER : `stat_ref` et les faits de partie

4. `comparison {left: stat_ref}` : `hand_size` du contrôleur (108.7 — un compte de zone), `might`
   agrégée (`each` → **somme** des Might courantes servies par `LayersResolver`, 142.4.b), `might`
   d'un objet lié (« *it had 3 [M] or less* » — un **look-back** sur une unité tuée : la 124.1 fait
   tomber l'état, mais la Might imprimée + les couches du dernier Cleanup (`lastObservedMight`, 1.19)
   la portent-elles ? mesurer, sinon refuser `comparison:look_back`) ; opérateurs `>=`, `<=`, `=`,
   `<`, `>`. Un `stat` hors liste refusé `comparison:stat_ref:{stat}`.
5. **`excess_damage_assigned`** (4 cartes) et « *spent N or more* » (3 cartes) : deux faits
   d'événement que `EmittedEvent` ne porte pas (famille F de la 71). **⚖️ n°2 (recommandation)** :
   **hors périmètre, nommés** (option A) — un `EmittedEvent` à charge utile numérique est un schéma
   du registre de la 75 et une task à part ; **option B** : l'écrire ici — refusée, 7 cartes pour un
   schéma et un contrat d'événement, à cadrer avec le compte.
6. `conditional:logical` (5) : `AllOf`/`AnyOf` de prédicats déjà écrits ; ce qui compose une
   condition refusée reste refusé sous le nom de celle-ci.

### T3 — la mesure

7. Lux/Garen graine par graine ; la paire de la mesure d'entrée : conditions évaluées vraies /
   fausses par carte (le journal ne porte pas une condition — **une sonde jetable** dans
   l'exécuteur, retirée, comme la 75) ; publier.
8. Documentation : ce dossier ; `.agent/moteur.md` (`BoardPredicate` : la famille au présent ;
   `LayersResolver` huit sources si T1 ouvre `self`) ; `docs/rules-citations.md` ; `make
   measures-index`.

### Mesures de fin

Coverage avant/après, somme close par ligne (28 lignes, chacune vers zéro ou vers son nom suivant),
listes de corpus, `BoardPredicate` +N, `make test` / `test-suites-check` / `stan` / `cs` /
`rules-check` / `db-e2e`, backlog.

## Hors périmètre — nommé

- **les faits numériques d'événement** (excess damage, Energy dépensée) — un schéma du registre ;
- **`look_back`** (4) sauf si `lastObservedMight` suffit (T2, dit) ;
- **`replaces_previous`** (7), **`within_range`** (3 — « *within 3 points of the Victory Score* »,
  une comparaison sur les points, **facile** : à prendre si elle coûte une ligne, sinon nommer),
  **`matches_filter`** (3) ;
- `[Hidden]` (Mushroom Pouch) ; « *you win the game* » (The Grand Plaza, `win_game` sans handler) ;
- tout JS/CSS.

---

## Mesures

### Coverage — corpus entier (`make effects-coverage`)

| Moment | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| **Entrée** (main `5969ed47`, la 83 non mergée) | 51 | 266 | 863 |
| **Après T1** (compter) | 51 | **282** | **847** |

**+16 cartes exécutables**, aucune ne sort. La colonne `playable` ne bouge pas d'un cran, et c'est
attendu : une condition ne rend pas une carte *jouable avec effet*, elle lève le refus qui pesait
sur son texte.

### T1 — la somme close, ligne par ligne

Les lignes `conditional*` / `static:condition*` du backlog, avant et après. **Une ligne qui tombe à
zéro ne « disparaît » pas** : ses cartes vont soit dans la colonne exécutable, soit sur leur
**second** obstacle, et la colonne de droite dit lequel.

| Ligne du backlog | avant | après | Où sont parties les cartes |
|---|---|---|---|
| `conditional:existence:count` | 10 | **0** | 7 entrent (Dropboarder, Eclipse Dragon, Kha'Zix ×2, Renekton ×2, Patched Porobot) ; `Might of Demacia` tombe sur `existence:zone:role:event_param`, `Tomb-Raider Barbara` et `Protective Sands` sur leur effet |
| `conditional:existence:named_conditions` | 9 | **2** | `Dune Drake` entre par `is_ready` (415.2) ; les 2 restantes sont `is_hidden_facedown` (Mushroom Pouch, 811) et `is_banished_with_me` |
| `conditional:named:is_at_battlefield` | 2 | **0** | les 2 cartes passent leur condition (`SourceIsAtABattlefield`) et butent plus haut |
| `static:condition:named:is_at_battlefield` | 3 | **0** | idem, côté passive |
| `static:condition:existence` | 3 | **1** | 2 entrent (Trusty Ramhound, Yi Meditative) ; la 3ᵉ est un `determiner: self` |
| `static:cost_modifier:condition:existence` | 3 | **3** | **inchangée, et c'est mesuré** : `Keeper of Law` a perdu son compte à la GRAMMAIRE (son artefact ne dit que « *a friendly battlefield* »), `Ornn's Forge` et `Piltovan Forge` portent un `determiner: self` |
| `conditional:existence:zone:role:event_param` | 0 | **1** | ligne **NOUVELLE** — `Might of Demacia`, « *at THAT battlefield* » (famille F de la 71) |
| les 18 autres lignes `conditional*` / `static:condition*` | — | inchangées | `comparison` (15), `replaces_previous` (7), `static:conditional` (6), `logical` (5+3), `look_back` (4), `matches_filter` (3), `within_range` (3), et les 11 lignes à 1 ou 2 cartes |

### Les listes de corpus qui bougent (`RiftboundPlayableCardsTest`)

| Liste | avant | après | Entrantes |
|---|---|---|---|
| `PLAYABLE` (plateau vide) | 143 | **150** | `ogn-131-298`, `sfd-072-221`, `sfd-159-221`, `ven-016-166`, `ven-019-166`, `ven-019a-166`, `ven-058-166` |
| `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD` | 160 | **167** | les mêmes 7 |
| `DESIGNATION_LISTENERS_THAT_COMPILE` | 13 | **18** | `ogn-131-298`, `unl-143-219`, `unl-143a-219`, `ven-019-166`, `ven-019a-166` |

**L'écart entre les deux premières reste 13**, ce qui est le contrôle : une condition ne cible rien,
donc ses entrantes entrent des deux côtés.

<a id="la-portee-self-vaut-deux-et-non-cinq"></a>
### ⚠️ ÉCART AU CADRAGE — le ⚖️ n°1 ouvre DEUX cartes, pas cinq

Le cadrage retenait l'option A « *si le compte est ≥ 5 et que la portée coûte une ligne* », en
citant Trusty Ramhound, Yi Meditative, Kennen et Prepared Neophyte. **La portée coûte bien une
ligne** (`FriendlyGrant::$sourceOnly` et un `if` dans `LayersResolver::reaches()`), mais le compte
mesuré est **2** :

| Carte | Entre ? | Pourquoi |
|---|---|---|
| `Trusty Ramhound` (sfd-159-221) | **oui** | « *While you have another unit here, I have +1 [M]* » |
| `Yi, Meditative` (ogs-004-024) | **oui** | « *While you have 8+ runes, I have +4 [M]* » |
| `Kennen, Keeper of Balance` (ven-135-166, ven-135a-166) | non | sa SECONDE capacité est refusée sous `trigger_subject_unknown` — la portée `self` n'a jamais été son seul obstacle, et la task-76 l'avait déjà mesuré |
| `Prepared Neophyte` (unl-004-219) | non | sa condition est un `comparison: resource_spent`, que le **⚖️ n°2 met hors périmètre** |

**La portée est ouverte quand même**, et le rapport le dit plutôt que de le taire : le ⚖️ était
tranché d'avance, le geste tient en deux champs, et la frontière qu'il pose est celle que le refus
de `Crimson Pigeons` défendait — une passive `self` **sans** condition reste refusée
(`static:target:self`, **4** cartes), parce qu'un `while` perdu par la grammaire s'appliquerait en
permanence. C'est Fable qui arbitre s'il faut la refermer.

### T2 — COMPARER : la somme close

| Moment | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| Après T1 | 51 | 282 | 847 |
| **Après T2** (comparer) | 51 | **288** | **841** |

**+6 cartes**, aucune ne sort : `Loose Cannon` ×3 (`hand_size`), `Kinkou Initiate` (`total Might`),
`Trapper's Cabin` ×2 (`within_range`).

| Ligne du backlog | avant T2 | après T2 | Où sont parties les cartes |
|---|---|---|---|
| `conditional:comparison` | 15 | **9** | 4 entrent (`hand_size` ×3, `might` sommée ×1) ; 2 se renomment `comparison:stat:might:target_binding` |
| `conditional:comparison:stat:might:target_binding` | 0 | **2** | ligne **NOUVELLE** — le *look-back* que `lastObservedMight` ne sait pas porter |
| `conditional:logical` | 5 | **0** | **l'enveloppe disparaît, le travail réel apparaît** : `event_occurred:card_played` 1 → 3, `named:was_played_from_hand` 1 → 2, et une ligne naît (`named:has_been_dealt_damage_this_turn`, 1) |
| `conditional:within_range` | 3 | **0** | 2 entrent ; la 3ᵉ butait déjà ailleurs |
| `static:condition:comparison` | 3 | **3** | **inchangée, et c'est une borne de RÈGLE** : les 3 sont des `resource_spent` (⚖️ n°2), et une comparaison de Might ne pourrait de toute façon pas y entrer — voir ci-dessous |

<a id="une-comparaison-de-might-ne-peut-pas-etre-une-passive"></a>
### La borne que T2 a trouvée : une condition de Might ne peut PAS conditionner une passive

`ComparisonConditionShape` est le **seul** lecteur de conditions de cette task à n'avoir qu'un
appelant, là où `ExistenceConditionShape` en sert trois. Ce n'est pas une économie :
`LayersResolver::friendlyGrants()` `#chaque-ami` ne demande **aucune** Might résolue, exprès, parce
qu'une passive amie qui se demanderait sa propre valeur relancerait le point fixe de la **476**.
Une condition qui lit une Might est évaluée *pendant* ce calcul, donc elle ferait exactement ça.

`hand_size` ne poserait pas le problème et reste dehors quand même : **aucune passive du corpus ne
la porte**, et ouvrir un chemin qu'aucune carte n'exerce est ce que ce dossier refuse ailleurs.

<a id="lastobservedmight-ne-suffit-pas"></a>
### ⚠️ `lastObservedMight` NE SUFFIT PAS — la question du cadrage, tranchée par la mesure

Le cadrage demandait de vérifier si le champ du schéma 1.19 pouvait répondre à « *if it **had** 3
[M] or less* » (`Death from Below`, unl-186-219 ; `Wind and Ghosts`). **Non**, et la raison n'est
pas une approximation : `CardInstance::moveTo()` remet `lastObservedMight` à `null` dès qu'un objet
quitte le Board (124.1 / 709) — c'est-à-dire **exactement sur la transition** que ces 6 nœuds
lisent, un `kill` mettant la carte au Trash. Le champ vaut `null` au moment précis où la condition
l'interroge.

Même sans ce reset il aurait été faux : il porte la Might du **dernier Cleanup**, et la 321 interdit
un Cleanup pendant une résolution — un `+2 this turn` posé après lui ne s'y lirait pas. Le refus
porte donc son nom (`comparison:stat:might:target_binding`), et ce qui le débloquerait est un
**instantané pris au moment du fait**, le même chantier que la famille F de la task-71.

### Les listes de corpus après T2

| Liste | après T1 | après T2 | Entrantes |
|---|---|---|---|
| `PLAYABLE` | 150 | **153** | `unl-097-219`, `unl-116-219`, `unl-116a-219` |
| `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD` | 167 | **170** | les mêmes 3 |

L'écart reste **13**.

### T3 — les mesures CPU contre CPU

Deux paires, 30 parties chacune, graines 1..30, `deck_plan` des deux côtés. Le « avant » est
`5969ed47` (le commit d'entrée), rejoué **sur le même corpus** — aucun artefact n'a bougé, cette
task ne touche pas la grammaire.

| Paire | | Victoires | Pas | Cartes jouées | Résolutions |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | avant | 24-6 | 13 230 | 600 | 390 |
| (la référence) | **après** | **20-10** | **13 715** | **625** | **399** |
| `Jinx Champion Deck Origin` / `Garen Proving Grounds` | avant | 8-22 | 11 607 | 476 | 397 |
| (elle porte `Loose Cannon`) | **après** | **5-25** | **13 357** | **514** | **729** |

**Les issues bougent, et c'était attendu** : `Dune Drake` (×2 dans `Garen Proving Grounds`) et
`Loose Cannon` deviennent exécutables, donc elles résolvent un effet qu'elles ne résolvaient pas et
les parties divergent à partir de la première. Ce n'est pas un verdict sur les decks — la doctrine
de `.agent/moteur.md` depuis la task-07 : « *une mesure CPU vs CPU est d'abord une mesure de ce que
le corpus laisse jouer* ».

<a id="les-conditions-evaluees"></a>
### Ce que les conditions RÉPONDENT — sonde jetable, posée puis retirée

Le journal ne porte pas le verdict d'une condition (`session_decisions` consigne une **décision**,
et une résolution n'en est pas une). Une sonde a donc été posée au site unique d'évaluation
(`EffectExecutor`), pilotée par une variable d'environnement, et **retirée avant le commit** — la
méthode des tasks 52 et 75. Elle compte exactement ce que la couverture compte (325 = 313 + 12 sur
la seconde paire), ce qui est son propre contrôle.

| Paire | Condition | Évaluée | **vraie** | fausse |
|---|---|---|---|---|
| Jinx / Garen | `hand_size:less_than_or_equal:1` | 313 | **12** | 301 |
| Jinx / Garen | `exists:is_ready` | 12 | **0** | 12 |
| Lux / Garen | `exists:is_ready` | 22 | **0** | 22 |

**⚠️ `exists:is_ready` est VRAIE 0 fois sur 34, et c'est publié tel quel.** Ce n'est pas un défaut du
prédicat — `Dune Drake` dit « *When I attack, give me +2 [M] this turn if there is a ready enemy
unit **here*** », et les deux paires attaquent le plus souvent un Battlefield qu'aucune unité
ennemie n'occupe : la condition est alors fausse parce que la population est **vide**, ce qui est la
bonne réponse. Ce que la mesure dit est que **ces deux paires-là** ne produisent pas la situation,
pas que le lecteur se trompe — la distinction est celle que `mulligan:oracle` fait entre un plafond
et une stratégie.

`hand_size` est l'inverse : 12 fois vraie sur 313, donc la branche `then` est réellement prise et
c'est elle qui explique les +332 résolutions de la seconde paire.

## Écarts au cadrage — la somme

| Point du cadrage | Ce qui a été fait |
|---|---|
| ⚖️ **n°1** (ouvrir `self` si ≥ 5 cartes) | **retenu (option A)**, et le compte mesuré est **2** au lieu de 5 — Kennen bute sur son second obstacle, Prepared Neophyte sur un `resource_spent` hors périmètre (`#la-portee-self-vaut-deux-et-non-cinq`) |
| ⚖️ **n°2** (faits numériques hors périmètre) | **retenu (option A)**, les deux nommés et testés |
| `lastObservedMight` suffit-il ? | **NON**, mesuré : `moveTo()` le remet à `null` sur la transition même (`#lastobservedmight-ne-suffit-pas`) |
| `within_range` « si elle coûte une ligne » | **PRISE** — un prédicat et une branche de lecture, 2 cartes |
| un prédicat `RuneCount` à part ? | **NON nécessaire**, mesuré : une rune vit à la Base (430.1), le balayage du Board la trouve |
| `conditional:logical` par `AllOf`/`AnyOf` | fait — et la ligne tombe à **0**, ses membres nommant le travail réel |
| `is_facedown` refusé par son nom | fait (`existence:named_conditions`, 811) |
