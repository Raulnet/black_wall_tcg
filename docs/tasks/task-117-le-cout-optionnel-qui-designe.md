# Task 117 — le coût optionnel qui DÉSIGNE (355.12, 383.3.a.3) : « *you may kill a gear. If you do, buff me* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 17 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : les deux arrêts existent
(`Target` 1.25, `ResolutionCost` 1.37), et ce que cette task change est QUAND l'objet du coût est
désigné — à la finalisation, comme la 355.12 l'écrit.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `5d0ae913`, 2026-09-14)

`unsupported_node:cost_gated:optional:kill:other` — **6 cartes à obstacle unique**, en réserve
depuis le plan 9 (« *un coût optionnel qui DÉSIGNE (kill a gear, 6)* ») :

| Carte | Le texte | Le coût | Le « then » |
|---|---|---|---|
| `Adaptatron` (ogn-056-298) | *When I conquer, you may kill a gear. If you do, buff me.* | un gear (any) | `buff` — écrit |
| `Pickpocket` (sfd-074-221) | *When you play me, you may kill a gear with Energy cost ≤ 1. If you do, play a Gold gear token exhausted.* | un gear, `costBound` (88) | `create_token` + état d'entrée (96, 85) — écrits ; le token Gold compile depuis la 112 |
| `Dusk Rose Lab` (unl-209-219) | *At the start of your Beginning Phase, you may kill a unit you control here to draw 1.* | une unité amie « here » (359.3.f.1) | `draw` — écrit |
| `Jayce, Man of Progress` (ven-175-166, sfd-084-221) | *When you play me, you may kill a friendly gear. If you do, you may play a gear with Energy cost ≤ 7 from hand this turn, ignoring its Energy cost.* | un gear ami | une PASSIVE RETARDÉE (390.4) qui ignore l'Energy (356.1) — **à mesurer** : la 86 lit une remise retardée, pas un « ignore » |
| `Bottled Constellation` (ven-067-166) | *At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point.* | **TROIS** objets | `score` — écrit |

**Le refus est nommé au compilateur, avec son motif d'époque** — `RiftboundEffectCompiler.php
#le-cout-qui-designe` (:2500-2534) : « *« you may kill a gear » demande un objet du Board (355.8)
AVANT que la question « payes-tu ? » ait un sens : ce sont deux arrêts imbriqués, et
`SuspensionStage` `#jamais-les-deux` en interdit deux à la fois* » — le ⚖️ n°1 de la task-81. **La
task-83 a depuis tranché la même question pour le « you may » NU**, et la règle est la 355.12 :

```
355.12. If a spell specifies that a player may perform a Game Action on some number of Game
        Objects, then all choices are considered targeted and chosen independently of the
        decision to perform the Game Action.
```

« *Un « you may kill a gear » désigne donc son gear avec les autres cibles (355.5, 355.8), et seul le
oui/non se déplace* » (`src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution`). Ce qui manque n'est donc pas un
second arrêt imbriqué : c'est de lire le coût d'un `cost_gated` **comme une cible de l'item**, puis
de ne poser en résolution que la question de la 383.3.a.3 — l'arrêt `ResolutionCost` existant, avec
son `rescost:accept:` / `rescost:decline:`.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/RiftboundEffectCompiler.php:2500-2534` — `optionalBaseCost()`, le refus et le
  prédicat `paysWithItself()` ; `:2392-2451` — `cost_gated:optional`, `CostGatedInstruction` ;
- `Game/Effect/CostGatedInstruction.php` — le « *you may pay X. If you do, Y* » de la 81, dont le
  `then` vit DANS le pas ; `SuspensionStage::ResolutionCost` (1.37) ; `RiftboundOptionalCost…`
  (les actions `rescost:`) ; `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution` — « *la cible est choisie à la
  finalisation, et c'est la 355.12 qui le dit* » ;
- `Game/Play/TargetRequirement.php` — `costBound` (88), `zone`, `cardTypeIds`, `controller` ; la
  table des cibles `ChainItem::$choices['target:{rang}']` (355.15) ; `RiftboundTargetChoice::
  satisfiable()` (355.8) et `satisfiableAbility()` (402.3) ;
- `Game/Action/Kill` (428) — le geste ; `PlayCard::withdrawPendingAbility()` `#retiree` (383.3.a.2) ;
- la politique CPU : `first_legal_target` pour la cible, `declines_optional_costs` pour le oui/non —
  **un siège CPU ne paiera jamais**, et c'est l'aveu à publier.

## Spécification — deux tranches, un commit chacune

### T1 — le coût lu comme une cible

1. **⚖️ n°1 — l'objet du coût est une CIBLE de l'item** : **option A** — le compilateur lit le
   `kill` d'un `cost_gated:optional` comme un `TargetRequirement` au rang du pas (`target:{rang}`),
   désigné à l'étape 2 avec les autres cibles (355.12), et le `CostGatedInstruction` porte en
   résolution la seule question oui/non (383.3.a.3, arrêt `ResolutionCost`) : accepter tue la cible
   retenue (428) puis exécute le `then`, décliner saute le pas (359.3.e.6). **Une capacité dont ce
   coût n'a aucune cible légale est RETIRÉE** (383.3.a.2, `#retiree`) — le moteur offre moins que la
   règle (un « you may » sans objet aurait pu simplement être décliné), la stance déjà prise par la
   83 pour le « you may » nu et nommée telle quelle. **Option B** — un arrêt `Target` ouvert en
   résolution après le oui : deux arrêts pour un pas, ce que 1.15 ne porte pas.
2. **⚖️ n°2 — PLUSIEURS objets dans un coût** : **option A** — `Bottled Constellation` (trois
   objets, « *and/or* ») reste **refusée par son nom** (`cost_gated:optional:kill:several`) : la table
   de la 355.15 porte une cible par rang, et « trois » demanderait N rangs pour UN pas ou une cible
   à cardinalité — un chantier à part (la 820.3 de la 82 a la même forme). **Option B** — dérouler
   en trois cibles de trois rangs : les rangs sont l'adresse des arrêts, un pas à trois rangs
   casserait `#executer-n-fois`.
3. **Le `then` de Jayce** (« *you may play a gear … from hand this turn, ignoring its Energy cost* »)
   : c'est une passive RETARDÉE (390.4, `#une-capacite-retardee`) dont l'effet est `ignoresCost` sur
   l'Energy (356.1.b, la 88 l'écrit pour un `play` en résolution) — mesurer si `delayedAt()` et
   `CostResolver` `#la-remise-dune-fenetre` la portent ; sinon **refusée par son nom**
   (`delayed:applied:ignore_energy`), Jayce restant dehors avec sa raison. Les quatre autres
   entrent.
4. Tests : Adaptatron avec un gear ennemi sur le Board → cible désignée à la finalisation, question
   posée à la résolution, accepter tue et buffe, décliner ne tue pas et ne buffe pas ; sans gear →
   la déclenchée est retirée ; Pickpocket → `costBound` respecté, le token Gold entre EXHAUSTED ;
   Dusk Rose Lab → « here » (359.3.f.1) ; Bottled Constellation refusée ; un siège CPU décline
   (`declines_optional_costs`), la ligne de journal porte l'alternative.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **77/467/636**), la somme close des six, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 270 pas**) et une paire qui porte Adaptatron, Pickpocket ou Dusk Rose Lab. 0 gel.
   Le compte de `rescost:decline:` sur ces cartes — **l'aveu publié** : un siège CPU ne paie jamais.
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution` — « *ce qui reste refusé* »
   perd `cost_gated:optional:kill:other` et gagne `:several` ; `make measures-index`.

## Hors périmètre — nommé

- **un coût à N objets** (`:several`, Bottled Constellation) et la 820.3 de la 82 : une cible à
  cardinalité, un chantier ;
- **le « you may » qui COMPOSE deux coûts** (`cost_gated:optional:composite`, 5 cartes) — la réserve
  depuis le plan 14 ;
- **une politique CPU qui paie** : la décision viendra du plan de jeu et des simulations (ADR 0065).

---

## Mesures

Livrée le 2026-09-14, deux tranches, worktree `agent-task-117` (base `eb1901a8`).

### Couverture — `make effects-coverage`

| | avant | après |
|---|---|---|
| cartes qui compilent un effet | 81 | **81** |
| exécutables sans rien exécuter | 471 | **473** |
| refusées | 628 | **626** |
| déclencheurs neutralisés | 4 | 4 |

`cost_gated:optional:kill:other` quitte la table des refus : **6 → 0**.

### La somme close des SIX, carte par carte

Toutes étaient refusées sous `unsupported_node: cost_gated:optional:kill:other`.

| Carte | Après | Ce qui la tient encore dehors |
|---|---|---|
| `Adaptatron` ogn-056-298 | **exécutable** | — |
| `Dusk Rose Lab` unl-209-219 | **exécutable** | — |
| `Pickpocket` sfd-074-221 | refusée | `targeting_effect: cost_gated:resolution:kill:unrecorded_restriction` |
| `Jayce, Man of Progress` ven-175-166 | refusée | `targeting_effect: cost_gated:resolution:then:play` |
| `Jayce, Man of Progress` sfd-084-221 | refusée | idem |
| `Bottled Constellation` ven-067-166 | refusée | `unsupported_node: cost_gated:optional:kill:several` (⚖️ n°2) |

**Jayce ne bute PAS où le cadrage l'attendait, et c'est un écart NOMMÉ.** Le cadrage (point 3)
annonçait une passive RETARDÉE dont l'effet serait un `ignoresCost`, et donc un refus
`delayed:applied:ignore_energy` si la 86 et la 88 ne la portaient pas. La grammaire n'écrit **aucun**
nœud `delayed` : son `then` est un `optional` enveloppant un `play` à cible **NEUVE** (un gear
d'Energy ≤ 7 en main), et un pas de branche n'a aucun rang où poser une cible (`branchSteps()`). Le
refus est donc **structurel et un cran plus haut** que la question de l'`ignoresCost`, qui n'est
jamais atteinte. `delayed:applied:ignore_energy` n'a et n'aura aucun occupant par ce chemin.

### Le défaut de grammaire trouvé en chemin — `Pickpocket`

`CostClauseParser::parseKill()` gardait `['target']` du sélecteur et **jetait le reste de la phrase
sans aucun diagnostic**. `Pickpocket` imprime « *kill a gear with Energy cost no more than [1]* » et
son artefact décrivait **n'importe quel gear** — carte rapportée « fully resolved », zéro diagnostic,
invisible aux trois rapports CardAst : exactement le piège que `docs/CARDAST.md` décrit.

Inoffensif tant que tout coût qui désigne était refusé au compilateur. Lu comme une **cible**, le même
artefact aurait fait tuer un gear que la carte n'autorise pas — c'est-à-dire offrir **PLUS** que la
carte, la seule chose que ce pipeline ne doit jamais faire. Le trailer non consommé lève désormais
l'aveu `unrecordedRestriction` (schéma 2.153), que `requirement()` refuse par son nom.

**UNE carte du corpus est concernée**, mesuré sur les 1 180 artefacts. L'aveu est posé sur `kill`
**seul** : c'est le seul coût que ce moteur lise comme une cible, et marquer les verbes voisins
renommerait des refus qu'aucune mesure n'a demandés.

### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | Score | Pas | Terminées | Gels |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 270** | 30/30 | **0** |
| `Leblanc Tempo Primer` / `Garen Proving Grounds` | 6-24 | 14 178 | 30/30 | **0** |

La paire de référence est **identique graine par graine** à la mesure d'avant la tranche (14-16,
17 270 pas) : rien de ce qui se jouait déjà n'a bougé.

### ⚠️ AUCUNE PAIRE CPU NE JOUE UNE ENTRANTE, et c'est mesuré plutôt qu'omis

C'est un écart à la règle du plan 17, et il est **structurel** :

- **`Adaptatron` n'est dans AUCUNE des 37 listes** du corpus (`grep -l` sur `Resources/Decks/*.txt`).
  Aucune paire ne peut donc la jouer ;
- **`Dusk Rose Lab` est sur le plateau, sa capacité PART, et elle est RETIRÉE à chaque fois.**
  Mesuré sur les snapshots des 30 parties `Leblanc` : la carte est un Battlefield présent dans
  **4 107** snapshots, contrôlé dans **3 115**, et sa capacité se déclenche **45 fois** (les
  Beginning Phases du siège qui contrôle le lieu). Les 45 sont retirées sous `chain:no_legal_target`
  (355.8 → 383.3.a.2).

  **La cause est ANTÉRIEURE à cette tranche et vit dans le ciblage, pas dans le coût** : « *a unit
  you control **here*** » se résout par `Boardgame::locationOf()` sur la source, or la source EST le
  lieu — une carte de Battlefield n'est à aucune Location. C'est exactement le cas que
  `src/Plugin/Riftbound/.agent/moteur/13-permissions.md#une-passive-qui-interdit` documente pour `Vilemaw's Lair` **du côté des
  passives**, où il a fallu un traitement propre ; le chemin de **ciblage** n'en a aucun. Ce qui le
  débloquerait est cette lecture-là, et c'est un chantier à part.

Conséquence assumée : `rescost:decline:` est compté **0 fois** sur les cartes entrantes, sur 71
lignes au total des deux runs (toutes sur `ogn-288-298` et `sfd-165-221`, des cartes d'avant cette
tranche). L'aveu `declines_optional_costs` reste donc **non exercé** par les entrantes — un siège CPU
ne paie jamais, et ici il n'a même pas été appelé à le refuser.

### Tests, statique

`make test` **3 181 → 3 190** (9 tests ajoutés), `make stan` propre, `make cs` propre,
`make test-suites-check` vert (3 190 = 2 276 + 273 + 507 + 134).

### Les commandes à rejouer

```bash
php bin/console riftbound:ast:generate && php bin/console riftbound:index:build
make effects-coverage            # 81 / 473 / 626
make mechanics-backlog GAME=riftbound
make test && make stan && make cs-check
php -d memory_limit=4G bin/console riftbound:game:measure \
  --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php -d memory_limit=4G bin/console riftbound:game:measure \
  --deck1="Leblanc Tempo Primer" --deck2="Garen Proving Grounds" --runs=30
```

## Journal des .agent

`src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution` — « *UNE question, DEUX formes* » devient **TROIS**, la
troisième étant le coût qui DÉSIGNE (son `awaiting.detail` ne porte **aucun** `cost`). La section
« *LA CIBLE EST CHOISIE À LA FINALISATION* » gagne ce que la 355.12 décide pour un `cost_gated` et
nomme le déplacement de la question, de la finalisation (383.3.a) vers la résolution (383.3.a.3).
« *Ce qui reste refusé* » perd `cost_gated:optional:kill:other` et gagne les trois refus mesurés
ci-dessus.
