# Task 127 — une DÉFAUSSE sans cible (422, 411.1) et un « *if it's a gear* » sur la carte révélée (424, 359.3.e) : deux petits lecteurs, dix cartes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : une défausse sans cible est celle
du contrôleur (411.1), et un « *if it's a X* » se lit sur la carte que le pas précédent a révélée
(359.3.f.4).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

### `unsupported_field:discard.target:none` — 5 cartes

| Carte | Le texte | Qui défausse |
|---|---|---|
| `Jinx, Demolitionist` (ogn-030-298, -a, ven-168-166) | *When you play me, discard 2.* | le CONTRÔLEUR (411.1), deux cartes de sa main (422.1.a, `remaining: 2`) |
| `Lunar Boon` (unl-125-219) | *Discard 1, then draw 2.* | idem — la forme de la 135.2.b (une suite, pas un coût) |
| `Invert Timelines` (ogn-201-298) | *Each player discards their hand, then draws 4.* | CHAQUE joueur (`byEachSeat`, 107), la main ENTIÈRE — aucun choix (422.1.a n'a rien à choisir) |

Le refus (`RiftboundEffectCompiler.php:8263,8990,9241` — `{effet}.target:none`) dit qu'un
`discard` sans `target` n'a pas de lecteur ; or la 422 lit déjà « *discard X* » comme le choix du
contrôleur (`RiftboundDiscardChoice`, 19/114). Un `target` absent EST « le contrôleur », comme un
`source` absent est la carte (117).

### `unsupported_node:conditional:matches_filter` — 5 cartes

| Carte | Le texte | Ce qu'il faut lire |
|---|---|---|
| `Apprentice Smith` (sfd-041-221) | *When I move, reveal the top card of your Main Deck. If it's a gear, draw it. Otherwise, recycle it.* | le TYPE de la carte révélée par le pas précédent (424, 99) + un `else` |
| `Pakaa Protector` (ven-033-166) | *…If it's a unit, draw it. Otherwise, put it in your trash and give me +2 [M] this turn.* | idem (`place_in_zone` trash = une défausse depuis le deck — à mesurer) |
| `Ravenbloom Conservatory` (sfd-215-221) | *…If it's a spell, put it in your hand. Otherwise, recycle it.* | idem |
| `Blood Money` (sfd-162-221) | *Kill a unit… If it was an enemy unit, play a Gold token. If it was a friendly unit, play two.* | le CONTRÔLEUR de la cible TUÉE — un look-back (189 : le contrôleur survit au changement de zone, la 80 le lit) |
| `Veiled Temple` (sfd-221-221) | *…you may ready a friendly gear. If it's an Equipment, you may detach it.* | le TAG de la cible liée (`TargetTag` `Equipment`, 113) + `detach` (435, `effect:detach` 4 nœuds — écrit ?) |

Le refus `conditional:matches_filter` : un `conditional` dont la condition est un FILTRE sur un
objet lié (« *it* ») — la 84 lit des existences, des comptes, des états, la 116 des montants ; pas
encore « *l'objet lié satisfait-il ce filtre* ». `TargetRequirement` sait déjà dire si un objet
satisfait un filtre (`RiftboundTargetView::admits()`) — c'est ce lecteur qu'il faut brancher.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler.php:8263,8990,9241` — les trois refus `.target:none` ; `EffectStep::
  $performerRole` / `$byEachSeat` (97/107) ; `RiftboundDiscardChoice` (422.1.a, masqué) ;
  `Game/Action/Discard.php` ;
- le `conditional` (35/84/116), `ConditionalAmountShape` (116) ; `RiftboundTargetView::admits()`
  (le filtre d'une cible) ; `EmittedEvent.facts` et le look-back (80 : `filter.controller` survit,
  189) ; `Reveal` (424, 72/99), `TargetTag` (113) ; `Game/Action/` `Detach` (435) — à vérifier ;
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` ; `#reveler-une-main-un-regard` (99).

## Spécification — deux tranches, un commit chacune

### T1 — les deux lecteurs

1. **⚖️ n°1 — un `discard` sans cible est celui du contrôleur** : **option A** — `target: none` sur
   un `discard` compile en une défausse par le siège qui accomplit le pas (411.1 — le contrôleur,
   ou CHAQUE joueur sous `byEachSeat`), `remaining` = le montant (422.5), l'arrêt `Resolution`
   masqué (422.1.a) — la forme exacte de « *They discard 1* » (97) sans joueur désigné ; « *discards
   their hand* » = toutes les cartes, aucune question (une question à réponse unique ne se pose
   pas). **Option B** — refuser par son nom : trois cartes sous un mot pour une valeur par défaut.
2. **⚖️ n°2 — « *if it's a X* » est un filtre sur l'objet lié** : **option A** — un `BoardPredicate`
   `BoundObjectMatches(rang, TargetRequirement)` lu par `RiftboundTargetView::admits()` (le même
   lecteur qu'une cible — `#jamais-deux-listes`), avec sa branche `else` (359.3.e — deux pas
   dont l'un s'exécute) ; l'objet lié peut être la carte RÉVÉLÉE (99, le dessus du deck — hors
   Board, donc `admits()` sur ses caractéristiques imprimées) ou une cible tuée (Blood Money — le
   contrôleur lu au look-back, 189, la 80). **Option B** — un `conditional` par type de filtre.
3. Tests : Jinx défausse deux cartes de la main du contrôleur (question masquée) ; Invert Timelines
   vide les deux mains sans question et chacun pioche 4 ; Apprentice Smith révèle un gear → pioché,
   une unité → recyclée ; Blood Money sur une ennemie → un Gold, sur une amie → deux ; Veiled
   Temple sur une Equipment → `detach` offert (si écrit), sinon refusée par son nom.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des dix, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Jinx Demolitionist, Blood Money ou Apprentice
   Smith. 0 gel. Le compte de défausses et de branches vraies/fausses.
5. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` (la ligne « un objet
   lié satisfait un filtre ») ; `make measures-index`.

## Hors périmètre — nommé

- **`detach` (435)** s'il n'a pas de handler — nommé, pas écrit ici ;
- **`place_in_zone`** (Pakaa Protector, « *put it in your trash* » depuis le deck) — si ce n'est
  pas une défausse au sens de la 422, refusé par son nom.

## Mesures

Livrée le 2026-09-15 sur `worktree-agent-task-127`, base `9618ab4f`. T1 `decdf916`.

<a id="mesures"></a>

### Couverture des effets — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`9618ab4f`) | **93** | **513** | **574** |
| après | **96** | **517** | **567** |
| écart | **+3** | **+4** | **−7** |

**SEPT entrantes pour DIX cartes**, et l'écart de trois est nommé plutôt que résumé : les trois
restantes ne sont pas refusées par cette task, elles sont refusées **plus profond**.

### La somme CLOSE des dix

#### `unsupported_field:discard.target:none` — **5 → 0**, les cinq entrent

| Carte | Ce qu'elle écrit | Où elle va |
|---|---|---|
| `Jinx, Demolitionist` (ogn-030-298, ogn-030a-298, ven-168-166) | « *When you play me, discard 2* » | **exécutable sans effet** — sa déclenchée compile, sa carte reste hors de la liste jouable (un Power d'un autre domaine, 164.2.b) |
| `Lunar Boon` (unl-125-219) | « *Discard 1, then draw 2* » | **jouable avec effet**, et dans les DEUX listes de `RiftboundPlayableCardsTest` — elle ne cible rien |
| `Invert Timelines` (ogn-201-298) | « *Each player discards their hand, then draws 4* » | **jouable avec effet** |

Le refus disait qu'une défausse sans clause ne nomme « ni qui choisit ni quoi ». Il avait tort des
deux côtés : la 422.1 nomme la zone (« *from **their** hand* ») et la 411.1 le responsable. Un
`target` absent **EST** le contrôleur, comme un `source` absent est la carte.

#### `unsupported_node:conditional:matches_filter` — **5 → 0**, deux entrent et trois descendent

| Carte | Où elle va | Ce qu'elle bute maintenant |
|---|---|---|
| `Apprentice Smith` (sfd-041-221) | **ENTRE** (exécutable sans effet, et dans les deux listes jouables) | — |
| `Blood Money` (sfd-162-221) | **ENTRE** (jouable avec effet) | — |
| `Ravenbloom Conservatory` (sfd-215-221) | refusée | `unsupported_effect:place_in_zone` |
| `Pakaa Protector` (ven-033-166) | refusée | `unsupported_effect:place_in_zone` |
| `Veiled Temple` (sfd-221-221) | refusée | `unsupported_effect:optional:detach` |

**`place_in_zone` n'est PAS une défausse, et c'est MESURÉ contre la règle plutôt que supposé** : la
422.1 écrit « *sending one or more cards **from their hand*** », or « *put **it** in your trash* »
parle de la carte que le `reveal` vient de montrer — **le dessus du Main Deck**, qui n'a jamais été
en main. Le hors-périmètre du cadrage tient donc, et l'effet garde son refus par son nom.

**`detach` (435) n'a AUCUN handler**, vérifié : `Game/Action/` porte `Attach.php` et rien en face.
`Veiled Temple` est la première carte du corpus à l'atteindre — son `conditional` la refusait
au-dessus, donc son « you may » n'était jamais lu.

#### Ce qui bouge dans les motifs, et rien d'autre

```
-5  unsupported_field | discard.target:none
-5  unsupported_node  | conditional:matches_filter
-1  unsupported_node  | choice:mode:0:unsupported_field:discard.source
+1  unsupported_node  | choice:mode:0:unsupported_field:discard.source:each_player:chooses
+1  unsupported_effect| optional:detach
 3 -> 5  unsupported_effect | place_in_zone
```

**La ligne renommée est `Minah Swiftfoot` (ven-111-166)**, qui n'est pas des dix : « *Each player
discards 1* » demanderait **DEUX** questions au même rang, et un arrêt de résolution porte UN siège
et UN rang. Elle reste refusée, sous un nom qui dit enfin lequel des deux champs bute.

### Ce qui reste refusé, par son nom

| Refus | Ce qu'il nomme | Occupants |
|---|---|---|
| `{effet}.source:each_player:chooses` | un arrêt de résolution par siège (419.3) | 1 (`Minah Swiftfoot`) |
| `matches_filter:of:{rôle}` | un sujet que rien ne désigne | 0 |
| `matches_filter:unbound` | une référence en AVANT — la 359.3.e.14 dit « *earlier* » | 0 |
| `matches_filter:filter:none` | un filtre vide, qui rendrait la condition toujours vraie | 0 |
| `filter:lacks_tags`, `filter:lacks_named_conditions` | une NÉGATION de critère | 0 |
| `filter:keywords` | un mot-clef imprimé sur un objet déjà nommé | 0 |
| `filter:stat_comparisons` | une Might au moment du fait, que rien ne stocke | 0 |
| `filter:excludes`, `filter:has_named_tag` | une RELATION à un second objet, que seul un balayage pose | 0 |
| `{effet}.from:hand:amount` | « *Discard X from your hand* » — un nombre ET une zone entière | 0 |
| `{effet}.target:revealed:amount` | « *draw 2 it* », deux nombres pour un pas | 0 |

<a id="cpu-127"></a>
### Les deux paires CPU contre CPU — 30 parties, graines 1..30, `deck_plan` des deux côtés

#### La paire de RÉFÉRENCE — inchangée au pas près

| | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16**, 17 226 pas | **14-16**, **17 226 pas** |

**30/30 terminées, 0 gel**, et les trente demi-tours par graine sont identiques
(`17,21,21,22,20,25,25,25,20,23,23,19,20,18,18,19,27,22,19,22,19,23,21,24,23,21,27,21,20,21`).
Aucune des dix cartes n'est dans ces deux listes : l'écart nul est le résultat attendu, publié parce
qu'un écart NON nul y aurait été le signe d'un défaut ailleurs.

#### La paire qui PORTE les entrantes — `Endless Jinx` / `Baron Do Mf Things`

`Endless Jinx` joue `Invert Timelines` ×2, `Baron Do Mf Things` joue `Lunar Boon` ×2.

| | avant | après | écart |
|---|---|---|---|
| Victoires | 16 / 14 | **19 / 11** | −3 pour le siège 0 |
| Pas au total | 16 356 | **18 607** | **+2 251** |
| Terminées | 30/30 | **30/30** | **0 gel** |
| Choix (422.1.a) | 346 | **612** | **+266** |
| Résolutions | 1 439 | 1 801 | +362 |
| Cartes jouées | 341 | 443 | +102 |

**Le compte de DÉFAUSSES est le chiffre de cette task** — `discard` résolu **39 → 103**, soit
**+64** en trente parties. La pioche suit (`draw` 219 → **335**), ce que `Lunar Boon` et
`Invert Timelines` écrivent l'une comme l'autre dans la même phrase.

**`reveal` ne bouge PAS (39 → 40)**, et c'est cohérent : aucune des deux listes ne porte
`Apprentice Smith`. Les **branches** du filtre sur objet lié ne sont donc pas exercées par ces
parties — ce sont les tests qui les tiennent, une par carte et une par camp (`Blood Money`).

**Une victoire qui change de camp n'est pas un verdict** : deux listes qui défaussent et piochent
davantage ne jouent plus la même partie, et 30 parties ne séparent pas 19-11 de 16-14. Ce qui est
mesuré ici est que le moteur ne gèle pas et que les gestes nouveaux se produisent.

### Les parcours navigateur

| Commande | Verdict |
|---|---|
| `make db-e2e` | **VERT** — les 8 plateaux se montent, aucune réparation nécessaire |
| `make js-e2e` | **64 passés, 2 échecs, 2 non lancés** |

**Les DEUX échecs sont ceux que la task-128 a nommés comme rouges de `main`** et laissés non
corrigés — `session-equip.spec.js:142` (818.1.b, l'item d'`[Equip]` qui ne se referme plus) et
`session-reaction.spec.js:126` (le `beforeAll` dont `openWindow()` ne voit jamais `[data-resume]`).
Voir [task-128 `#rouges-restants-128`](task-128-les-plateaux-pre-montes-perimes.md#rouges-restants-128).
Le compte diffère de la référence de la 128 (**65**) parce que celle-ci est celle de
`make js-e2e-full`, qui lance en plus la partie complète `@long`.

### La batterie

| Commande | Verdict |
|---|---|
| `make db-test` | OK |
| `make test` | **3 366 tests, 60 244 assertions, 0 échec** — référence 3 354, **+12** pour les deux nouveaux fichiers |
| `make stan` | No errors |
| `make cs-check` | 0 fichier à corriger |
| `make test-suites-check` | 3 366 = 2 452 + 273 + 507 + 134 |
| `make check-anchors` | 1 334 références, 0 cassée |
| `make db-e2e` | OK |
| `make js-e2e` | voir ci-dessus |

### Ce qui reste HORS PÉRIMÈTRE, et ce qui le débloquerait

- **`detach` (435)** — **aucun handler**, vérifié : `Game/Action/` porte `Attach.php` et rien en
  face. `Veiled Temple` est la première carte du corpus à l'atteindre, son `conditional` la refusant
  au-dessus jusqu'ici ;
- **`place_in_zone`** — **ce n'est PAS une défausse**, et c'est mesuré contre la règle : la 422.1
  écrit « *sending one or more cards **from their hand*** », or « *put **it** in your trash* » parle
  de la carte que le `reveal` vient de montrer, c'est-à-dire du dessus du Main Deck, qui n'a jamais
  été en main. L'effet garde son refus par son nom, et il est désormais le **quatrième chantier** du
  backlog (5 premières, 5 seul obstacle).
