# Task 84 — les CONDITIONS de plateau : compter, comparer, exister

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
