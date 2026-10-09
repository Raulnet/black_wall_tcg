# Task 131 — deux CONDITIONS de passive (363, 383.1.b, 740.2.a) : « *if you've spent 4 or more to play a spell this turn* » et « *while a unit here is defending alone* » — neuf cartes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : un cumul « *this turn* » se lit au registre du tour (schéma 1.35, la charge utile
`energy_spent` de la 1.42), une conjonction compose des prédicats qui existent (`AllOf`,
`UnitIsAlone`, `is_defender`).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

### `unsupported_ability:static:condition:comparison` — 5 cartes, 5 à obstacle unique

| Carte | Le texte | Le nœud (`condition`) |
|---|---|---|
| `Prepared Neophyte` (unl-004-219) | *If you've spent [4] or more to play a spell this turn, I have +4 [M].* | `comparison ≥ 4` sur `resource_spent {energy, of controller, scope this_turn, activityCardTypeIds [spell]}` |
| `Jhin, Meticulous Killer` (unl-089-219, -a) | *…If you've spent [4] or more to play a spell this turn, you may play me for [Mind].* | le même `comparison`, sur un `modifier` de COÛT (un coût alternatif conditionnel — 829 n'a qu'une valeur, `AlternatePlayCost`, la 122 l'a nommé pour `[Legion]`) |
| `Sivir, Mercenary` (sfd-143-221, -a) | *…If you've spent at least [Power][Power] this turn, I have +2 [M] and [Ganking].* | `comparison ≥ 2` sur `resource_spent {power, scope this_turn, activityCardTypeIds null}` — TOUT ce qui a été payé |

`src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` nomme ce refus depuis la 98 : « *un cumul sur le tour
(`resource_spent:scope:this_turn`, trois passives)* ». La 98 a posé `energy_spent` (444.1, 356.7)
sur le fait `card_played` d'un SORT — une clef ABSENTE dit « non mesuré » —, et le registre du tour
(1.35) porte tous les faits du tour. **La somme existe, personne ne la fait.** Le Power dépensé,
lui, **n'est pas dans la charge utile** : à mesurer.

### `unsupported_ability:static:condition:logical:and` — 4 cartes, 4 à obstacle unique

| Carte | Le texte | Le nœud (`logical`, `conditions[]`) |
|---|---|---|
| `Wielder of Water` (ogn-055-298) | *While I'm attacking or defending alone, I have +2 [M].* | `and(or(named is_attacker self, named is_defender self), existence NIÉE d'une autre unité amie ici)` |
| `Wuju Bladesman` (ogs-019-024, Legend) | *While a friendly unit defends alone, it gets +2 [M].* | `and(named is_defender {a, unit, friendly, binding defending_unit}, existence niée …)` — une passive AMIE sur l'unité liée |
| `Forbidding Waste` (unl-210-219, Battlefield) | *While a unit here is defending alone, it has −2 [M].* | `and(named is_defender {a, unit, is_at_my_battlefield, binding}, existence niée …)` — un LIEU qui vise sa garnison, les DEUX camps |
| `Symbol of the Solari` (ogn-227-298) | *If a combat where you are the attacker ends in a tie, recall ALL units instead.* | `and(named is_attacker, named combat_tied)` sur un **Replacement** (370) — **refusée par son nom**, `static:replacement:combat_tied` |

« *alone* » est la 740.2.a — « *no other friendly units at the same location* » —, que
`UnitIsAlone` lit déjà (task-84 ; la grammaire l'écrit ici en existence NIÉE, la 84 sait lire
`negated`). « *defending* » est la désignation de la 464.2.c.3 / 323.2, que `is_attacker` lit
depuis la 116 (`TargetState`, `SubjectHasState`) et dont `is_defender` est le jumeau.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/Condition/AllOf.php`, `UnitIsAlone.php` (740.2.a), `SubjectHasState` (`is_attacker`,
  116), `UnitExists` / `CountMatches` / `BoardPopulation` (84), `EventFactIs` (98) ;
  `TriggerConditionShape`, `ConditionalPassiveShape` (118 — la condition d'une passive, à DEUX
  endroits), `ExistenceConditionShape` `#trois-appelants` ;
- `Boardgame::$turnLedger` (1.35, `EmittedEvent[]`, vidé où `scoredThisTurn` l'est),
  `Game/Trigger/EventFact.php` (`energy_spent`, 444.1 ; `cause_kind`, `excess_damage`…), le site qui
  pose `energy_spent` sur le `card_played` d'un sort (98 — « *le cri d'un PERMANENT ne porte aucune
  Energy* ») ;
- `PassiveAbility` `#la-condition-est-lue` (la borne de la 476 : une condition de passive ne lit
  AUCUNE Might) ; `LayersResolver::friendlyGrants()`, `FriendlyGrant {condition, sourceOnly}` (84),
  le prédicat de LIEU d'une passive de Battlefield (`#le-here-dun-lieu-cible-aussi`, 118) ;
- `RiftboundEffectCompiler:1868` (`static:condition:comparison` nommé « *un motif qui dit la forme
  du nœud et pas le travail* »), `:7019-7221` (`conditional:logical:*`, le lecteur d'un `logical`
  d'EFFET — pas celui d'une passive) ;
- `AlternatePlayCost` (829, une valeur, sans condition — 122 `static:optional:alternate_cost:legion`).

## Spécification — deux tranches, un commit chacune

### T1 — les deux lecteurs

1. **⚖️ n°1 — « *spent X this turn* » est une SOMME sur le registre du tour** : **option A** — un
   `BoardPredicate` `ResourceSpentThisTurn(seat, resource, min, cardTypeIds)` lit
   `turnLedger` et somme la clef `energy_spent` des faits `card_played` du siège dont la carte a les
   types demandés (444.1, 356.7 — le montant réellement payé, remises comprises) ; **aucun compteur
   nouveau, aucun schéma** : un compte est une QUESTION posée au registre (ADR 0048). La 476 n'est
   pas relancée — aucune Might n'est lue. **Le Power dépensé** (Sivir) : si la charge utile ne le
   porte pas, c'est une clef de plus du vocabulaire fermé de la 1.42 (`power_spent`) — **un schéma
   qui monte, donc un ADR** ; mesurer d'abord, et si c'est le cas, l'écrire avec son ADR ou refuser
   Sivir par son nom (`resource_spent:power`) — les deux sont acceptables, le dossier dit lequel.
   Jhin (un coût alternatif CONDITIONNEL) : `AlternatePlayCost` n'a ni condition ni seconde valeur —
   refusée par son nom (`static:cost_modifier:alternate:conditional`), comme `Undying Legion`.
   **Option B** — un compteur `energySpentThisTurn` sur `Player` : un schéma pour un nombre que le
   registre porte déjà.
2. **⚖️ n°2 — « *and* » compile en `AllOf` de prédicats existants** : **option A** — le lecteur de
   condition de passive (118, `ConditionalPassiveShape` / `TriggerConditionShape`) accepte
   `logical: and` (et `or`, pour Wielder of Water) et compose `AllOf` / `AnyOf` de ce que chaque
   branche sait déjà lire — `is_attacker` / `is_defender` par `SubjectHasState` (la désignation de
   la 323.2, relue à chaque calcul), « *alone* » par `UnitIsAlone` (740.2.a) ; ce qui ne se lit pas
   dans une branche refuse la conjonction ENTIÈRE sous le nom de la branche (jamais « and »). Pour
   Wuju Bladesman et Forbidding Waste, le sujet de la condition est l'unité que la passive VISE
   (`defending_unit`, la liaison de la 84 — `FriendlyGrant::$condition` relue par objet) ; Forbidding
   Waste vise les DEUX camps (un lieu, `#le-here-dun-lieu-cible-aussi`). **Option B** — un `and`
   comme prédicat dédié : `AllOf` existe.
3. Symbol of the Solari : **refusée par son nom** — un Replacement de FIN DE COMBAT (740.3.a, la
   466) que la 120 n'a pas écrit ; `combat_tied` n'a pas de lecteur, et le « *instead* » de la 370
   intercepte un événement que rien ne crie.
4. Tests : Prepared Neophyte à 3 Might sans sort, 7 après un sort payé 4 le même tour, 3 de nouveau
   au tour suivant (le registre vidé) — un sort payé 3 puis un autre payé 1 = 4 (une somme, pas un
   maximum) ; une unité jouée pour 5 ne compte pas (`activityCardTypeIds [spell]`) ; Wielder of
   Water +2 en défense seule, 0 avec une amie au même lieu, 0 hors combat ; Wuju Bladesman +2 sur
   l'unité amie qui défend seule ; Forbidding Waste −2 sur l'unité ENNEMIE qui défend seule aussi.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des neuf, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Prepared Neophyte, Wielder of Water ou Wuju
   Bladesman. 0 gel. Le compte de conditions vraies / fausses par carte. **`make db-e2e` dans la
   batterie.**
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` (la ligne « un cumul
   sur le tour » au présent, la conjonction) ; `make measures-index` ; si `power_spent` entre, son
   ADR et la ligne de `.agent/database.md`.

## Hors périmètre — nommé

- **Symbol of the Solari** (un Replacement de fin de Combat) ; **Jhin** (un coût alternatif à
  condition) ;
- **`static:condition:comparison` d'autres formes** (une Might sommée dans une passive — la borne
  de la 476) — refusées par leur nom ;
- **une politique CPU** — ADR 0065.

---

## Mesures

**Livrée le 2026-09-16** (worktree `agent-task-131`, base `a67d6880`). Deux tranches, deux commits.
**Aucun schéma ne monte** — ni `Boardgame::SCHEMA_VERSION`, ni le schéma CardAst — et **aucun ADR
n'est écrit** : le Power dépensé est refusé par son nom plutôt qu'ajouté au vocabulaire de la 1.42
(voir « Le verdict sur le Power » ci-dessous). **Zéro ligne de JS ou de CSS.**

<a id="mesures"></a>

### Couverture — `make effects-coverage`, avant et après

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`a67d6880`) | 99 | 525 | **556** |
| après | 99 | **528** | **553** |

Le `playable` ne bouge pas : les trois entrantes sont des passives, donc elles compilent un effet
**vide** — ce que la carte fait est une Might relue par le `LayersResolver`, jamais une instruction
de résolution.

**Les déclencheurs neutralisés n'ont pas bougé** : 4 avant comme après
(`might_changed` ×3, `card_seen_while_looking` ×1).

### La somme close des NEUF — trois entrantes, six refusées par leur nom

| Carte | Sort | Détail |
|---|---|---|
| `Prepared Neophyte` (unl-004-219) | **ENTRE** | 444.1 / 356.7 — une SOMME sur le registre du tour |
| `Wielder of Water` (ogn-055-298) | **ENTRE** | 364.3.a / 740.2.a — un `and` dont le premier membre est un `or` |
| `Wuju Bladesman` (ogs-019-024) | **ENTRE** | 363 — la condition porte sur l'objet VISÉ |
| `Sivir, Mercenary` (sfd-143-221, `-a`) | refusée | `unsupported_ability: static:condition:resource_spent:power` |
| `Forbidding Waste` (unl-210-219) | refusée | `unsupported_ability: static:condition:alone:controller:any` |
| `Symbol of the Solari` (ogn-227-298) | refusée | `unsupported_ability: static:condition:named:is_attacker:subject` |
| `Jhin, Meticulous Killer` (unl-089-219, `-a`) | refusée | `unsupported_ability: static:cost_gated` |

**Le mouvement des motifs, mesuré et non déclaré** (`riftbound:effects:coverage --format=json`,
avant contre après) :

| Détail | avant | après |
|---|---|---|
| `static:condition:comparison` | 5 | **0** |
| `static:condition:logical:and` | 4 | **0** |
| `static:condition:resource_spent:power` | 0 | **2** |
| `static:condition:alone:controller:any` | 0 | **1** |
| `static:condition:named:is_attacker:subject` | 0 | **1** |
| `static:cost_gated` | 3 | **5** |

Les deux motifs opaques disparaissent : **9 cartes sous deux mots** deviennent 3 entrantes et 4
lignes qui nomment chacune leur chantier.

### Le verdict sur le POWER dépensé — refusé, sans schéma ni ADR

Le point 1 du cadrage demandait de **mesurer d'abord**. Mesuré :

- `EventFact` (schéma 1.42) porte **six** clefs et **aucune** ne dit le Power ; le seul écrivain est
  `PlayCard::complete()`, qui note `$total->energy` et rien d'autre ;
- **une clef `power_spent` ne suffirait PAS**, et c'est ce qui décide. `Sivir, Mercenary` écrit
  `activityCardTypeIds: null` — TOUT ce qui a été payé ce tour, permanents compris — or le cri d'un
  permanent part à la **POSE** (419.4.a), avant que l'étape 4 n'ait payé quoi que ce soit, et ne
  porte donc aucune charge utile. Il faudrait **une clef ET un second site d'émission**, c'est-à-dire
  déplacer ou dédoubler le cri de la 419.4.a.

Deux travaux pour deux cartes, dont l'un touche le moment d'un fait que quatre familles de
déclenchements lisent : refusé par son nom (`resource_spent:power`), les deux travaux nommés dans
le docblock de `ComparisonConditionShape` `#le-power-nest-pas-mesure`.

### Ce que la task n'a PAS livré, et le nom de l'écart

`Forbidding Waste` (unl-210-219) était annoncée comme entrante par le point 2 du cadrage. **Elle est
refusée**, et pour une raison de collecte mesurée pendant la tranche : `LayersResolver::friendlyGrants()`
`#chaque-ami` ne balaie que les sources du **contrôleur de l'objet visité**, et
`#pas-le-carton-du-lieu` ne balaie pas non plus le carton d'un Battlefield. Une passive de LIEU qui
vise les DEUX camps demande donc un second périmètre de collecte **et** une septième source au
résolveur — un chantier de couches, pas une lecture de condition. L'accepter aurait appliqué
**moins** que la carte (rien du tout sur l'autre siège) sans le dire.

Le refus la nomme au bon endroit : `condition:alone:controller:any` dit que le camp est le seul
obstacle, et le docblock de `PassiveAbility` `#la-population-dune-liaison` porte les deux travaux.

`Jhin, Meticulous Killer` est refusée sous `static:cost_gated` et **non** sous le
`static:cost_modifier:alternate:conditional` que le cadrage proposait : c'est la forme que son
artefact porte réellement (un `cost_gated` enveloppant un `play`), et lui inventer un nom aurait
déplacé les **trois autres** cartes de cette ligne sans qu'aucune tranche les ait regardées.

### Remesures CPU contre CPU — `riftbound:game:measure`, 30 parties, graines 1..30

| Paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16, 17 226 pas | **14-16, 17 226 pas** |
| `Lee Sin Champion Deck` / `Garen Proving Grounds` | 15-15, 14 423 pas | **15-15, 14 576 pas** |

**30/30 terminées, 0 Burn Out, 0 gel** des deux côtés et pour les deux paires.

La paire de référence est **identique au pas près**, et ce n'est pas une absence de mesure : une
sonde posée sur la ligne de condition du `LayersResolver` compte **ZÉRO** évaluation de condition de
passive sur ces 30 parties — aucun des deux decks ne porte une passive conditionnée.

La seconde paire est celle qui exerce la tranche : `Lee Sin Champion Deck` porte
`Wielder of Water` ×3. Le score ne bouge pas (15-15) et les parties, elles, bougent — **+153 pas,
+33 cartes jouées, +18 choix de cible** — parce qu'un +2 [M] pendant un Showdown change qui survit.

**⚠️ Le troisième deck candidat ne se monte pas** : `Yi Proving Grounds` porte à la fois
`Wielder of Water` ×3 et le Legend `Master Yi, Wuju Bladesman`, et
`RiftboundGameSetup` la refuse — « *has no Champion Legend to place in the Legend Zone* ». C'est un
défaut de **liste** antérieur à cette task et hors de son périmètre ; il est nommé plutôt que
contourné, et il fait que `Wuju Bladesman` n'est exercé par **aucune partie CPU**.

### Le compte de conditions vraies / fausses par carte

Sonde jetable sur `LayersResolver::timesReached()`, 30 parties
`Lee Sin Champion Deck` / `Garen Proving Grounds` :

| Carte | Condition | vraies | fausses |
|---|---|---|---|
| `Wielder of Water` (ogn-055-298) | `is_attacker\|is_defender&alone` | **331** | 10 514 |
| `Wizened Elder` (ogn-065-298, task-84) | `is_buffed` | 6 593 | 5 654 |
| `Prepared Neophyte` | `energy_spent_this_turn` | — | — |
| `Wuju Bladesman` | `is_defender&alone` | — | — |

Les deux dernières lignes sont vides et c'est un **fait** : `Prepared Neophyte` n'est dans **aucune**
des 37 listes du corpus, et la seule qui porte `Wuju Bladesman` est celle qui ne se monte pas. Leur
correction est tenue par les tests unitaires (`ResourceSpentThisTurnTest`, `LayersResolverTest`) et
par le corpus compilé, jamais par une partie.

Le ratio de `Wielder of Water` — **3 %** — est la 740.2.a lue à l'endroit : une unité n'est
désignée que pendant un Showdown, et elle y est rarement seule.

### La batterie

| Commande | Résultat |
|---|---|
| `make test` | **3 411 tests, 60 431 assertions, OK** (3 392 avant, +19) |
| `make stan` | **No errors** (baseline inchangée) |
| `make cs-check` | **0 of 1047** |
| `make test-suites-check` | OK — engine 2 497, cardast 273, deck 507, core 134, somme 3 411 |
| `make db-e2e` + `make js-e2e` | **68 passed** — le plateau pré-monté n'a demandé **aucune** réparation |
| `make rules-check` | OK |
| `make check-anchors` | OK |

### Journal des `.agent`

- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` — une ligne de plus dans la table (« une RESSOURCE
  dépensée ce tour »), et deux ancres neuves : `#une-condition-se-compose` (le `not`/`and`/`or`) et
  `#une-condition-de-passive-porte-sur-le-visite` ;
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md#letat-dun-objet` — `TargetState` passe de six à **sept** valeurs (`is_defender`) ;
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#une-passive-a-deux-endroits-ou-ecrire-sa-condition` — les deux motifs disparus
  sont remplacés par les quatre noms qui les recouvrent.

**`.agent/database.md` n'a pas bougé** : aucun schéma ne monte, donc il n'y a aucune ligne à écrire.
