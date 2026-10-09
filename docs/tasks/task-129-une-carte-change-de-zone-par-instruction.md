# Task 129 — une carte CHANGE DE ZONE par instruction (108, 124, 127.1) : « *return a unit from your trash to your hand* », « *put it on the top or bottom of your Main Deck* » — neuf cartes, un handler

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : une carte qui change de zone est ce que `ZoneTransfer` fait déjà (task-55, ⚖️ n°4 — le
point de passage unique de la 124.1), et ce qui manque est l'INSTRUCTION qui le demande.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

Deux familles, un même geste — une carte quitte une zone hors Board pour une autre :

### `unsupported_effect:return:from:trash` — 4 cartes, 4 à obstacle unique

| Carte | Le texte | Le nœud (`RiftboundEffectCompiler` `#return`) |
|---|---|---|
| `Annie, Stubborn` (ogs-010-024) | *When you play me, return a spell from your trash to your hand.* | `return`, `target {a, spell}`, `fromZone trash/controller`, `toZone hand/controller` |
| `Aspiring Engineer` (sfd-061-221) | *…return a gear from your trash to your hand.* | idem, `gear` |
| `Cemetery Attendant` (ogn-165-298) | *…return a unit from your trash to your hand.* | idem, `unit` |
| `Morbid Return` (ogn-170-298) | *[Action] Return a unit from your trash to your hand.* | idem — un SORT, la cible se désigne à la pose |

`ExecutableEffect::Return` existe (task-53, `Game/Action/ReturnToHand` `#aucune-game-action` — le
*bounce* d'un objet du **Board** vers la main de son propriétaire, 124) et refuse par son nom toute
autre `fromZone`. Le Trash est balayé pour une cible depuis la 88 (`TargetRequirement::$zone`,
355.9.a — « *"Recycle a unit from your trash" targets a unit card in your trash* »), donc **la
désignation existe et le geste existe** : ce qui manque est l'aiguillage entre les deux.

### `unsupported_effect:place_in_zone` — 5 cartes à obstacle unique, 3 en partage, 12 nœuds

| Carte | Le texte | Le nœud |
|---|---|---|
| `Altar of Memories` (sfd-169-221) | *When a friendly unit dies, you may exhaust me to draw 1, then put a card from your hand on the top or bottom of your Main Deck.* | `place_in_zone`, `target {a}`, `fromZone hand/controller`, `toZone main_deck/controller, position: top_or_bottom` |
| `Keeper's Verdict` (unl-204-219) | *[Action] Choose an enemy unit at a battlefield. **Its owner** places it on the top or bottom of **their** Main Deck.* | `place_in_zone`, `target {self, ref target_binding}`, **`source {owner_of_binding}`**, `toZone main_deck/owner_of_binding, top_or_bottom` — depuis le **Board** |
| `Pakaa Protector` (ven-033-166) | *…If it's a unit, draw it. Otherwise, **put it in your trash** and give me +2 [M] this turn.* | `place_in_zone`, `target {self, ref reveal_target_1}`, `toZone trash/controller` — la carte RÉVÉLÉE (127) |
| `Ravenbloom Conservatory` (sfd-215-221) | *…If it's a spell, **put it in your hand**. Otherwise, recycle it.* | idem, `toZone hand/controller` |
| `Stacked Deck` (ogn-183-298) | *[Action] Look at the top 3 cards of your Main Deck. **Put 1 into your hand** and recycle the rest.* | `place_in_zone`, **`target null`**, `toZone hand/controller` — une carte parmi un LOT regardé (le régime de `#predire-au-navigateur`, 436) |

La 127 a mesuré que `place_in_zone` **n'est pas une défausse** (422.1, « *from their hand* » —
la carte de Pakaa n'a jamais été en main) : c'est le **quatrième chantier du backlog**, et c'est
bien un changement de zone au sens de la 124.

## Ce qui existe, `fichier:ligne`

- `Game/Action/ZoneTransfer.php` `#pourquoi-un-point-de-passage` — `moveTo()` puis l'insertion,
  UNE fois (124.1, 186.1) ; `Game/Action/ReturnToHand.php` (le bounce, 124) ; `Game/Action/Recycle.php`
  (416, vers le FOND du deck, l'ordre aléatoire de la 416.5) ; `Game/Action/Draw.php` (413) ;
- `ExecutableEffect::Return` (`:339`), `::Recycle` (`:653`), `::Reveal` (`:540`), `::Predict` (`:458`) ;
  `RiftboundEffectCompiler` `#return` (le refus `return:from:{zone}`), le refus générique
  `unsupported_effect:place_in_zone` (un `effectId` sans `case`) ;
- `TargetRequirement::$zone` (88 — la zone balayée, Trash public 108.2.d / main masquée 108.7),
  `RiftboundTargetView` ; la carte RÉVÉLÉE liée par `reveal_target_N` (127, `BoundObjectMatches`) ;
- `SuspensionStage::Mode` (355.3, `mode:{rang}:{k}`, `RiftboundModeChoice`, politique `first_mode`) —
  l'arrêt qu'un « top or bottom » réemploie ; `SuspensionStage::Predict` (436.1, le dessus du deck
  regardé) — ce que `Stacked Deck` réemploie ;
- `EffectStep::$actorStep` / `performerRole` (97, 107 — « *its owner* » = le propriétaire d'un objet
  lié, 127.1) ;
- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#le-play-en-resolution` (la zone d'une cible), `#reveler-une-main-un-regard`.

## Spécification — deux tranches, un commit chacune

### T1 — le handler

1. **⚖️ n°1 — UN handler à vocabulaire FERMÉ de destinations** : **option A** —
   `ExecutableEffect::PlaceInZone` exécute `{carte, destination}` par `ZoneTransfer`, la destination
   étant un vocabulaire fermé `PlacementDestination` — `hand` (108.7), `trash` (108.2), `deck_top`,
   `deck_bottom` (108.2.a, le Main Deck est ORDONNÉ) —, dont la relecture d'une valeur inconnue
   LÈVE ; `Return` depuis le Trash entre par le **même** handler (« *return … to your hand* » est
   un `PlaceInZone(hand)` dont la carte est désignée dans le Trash — la 88 balaie, la 355.9.a
   désigne), donc `return:from:trash` n'est plus un refus mais une forme de `PlaceInZone`. Le
   propriétaire de la zone d'arrivée est le PROPRIÉTAIRE de la carte (127.1) — une carte ne va
   jamais dans la main ni le deck d'un autre. **Option B** — un handler par destination : quatre
   `case` pour un seul geste, et `ZoneTransfer` appelé quatre fois.
2. **⚖️ n°2 — « top or bottom » est un CHOIX DE MODE** : **option A** — la 355.3 s'applique à
   « *put it on the top or bottom* » : deux branches, `mode:{rang}:0` (top) et `mode:{rang}:1`
   (bottom), l'arrêt `Mode` réemployé avec un second énumérateur (la stance de la 88 pour
   `Location`), **aucun schéma** ; la politique CPU `first_mode` prend le dessus — un aveu, et la
   mesure le publie. Une question à réponse unique ne se pose pas : `deck_top` seul (aucun occupant
   au corpus, zéro « top of ») ne demande rien. **Option B** — un dixième `SuspensionStage`
   « placement » : redirait ce que `Mode` dit.
3. **⚖️ n°3 — « *its owner places it* » est le PROPRIÉTAIRE de l'objet lié** (Keeper's Verdict,
   127.1, 411.1) : **option A** — `source {owner_of_binding}` se lit comme le `owner` de la 107
   (`Retreat`, « *its owner channels* ») : l'acteur est le propriétaire de la cible liée, par un
   RANG qui voyage ; la carte quitte le **Board** (124 — les modifications temporaires tombent, un
   token cesse d'exister, 186.1) pour le deck de son propriétaire, et c'est le propriétaire qui
   choisit top/bottom (le mode est posé au siège acteur, comme la défausse de la 97 l'est).
   **Option B** — refuser `source:owner_of_binding` : une carte sur cinq pour un rôle que la 107
   lit déjà.
4. `Stacked Deck` : « *Look at the top 3 … Put 1 into your hand and recycle the rest* » est la
   COMPOSITION de la 99 (`#reveler-une-main-un-regard`, 424.4.a) avec `hand` au lieu de `draw` —
   si elle entre par la même composition (le regard est un `predict` sans question, le choix un
   `choice` sur les N cartes regardées, la carte choisie va en main, le reste est recyclé), le dire ;
   si son `target null` n'est pas lisible sans le lot regardé (`play:pool_selection`, le régime
   nommé de la 88), la refuser **par son nom** (`place_in_zone:pool_selection`). Mesurer, pas
   supposer.
5. Tests : Annie rend un sort du Trash en main (la cible désignée à la pose, Trash public — `detail`
   servi aux deux sièges) ; Morbid Return sur un Trash sans unité est injouable (355.8) ; Altar of
   Memories pose une carte de la main sur le dessus PUIS sur le dessous (les deux modes, l'ordre du
   deck vérifié) ; Keeper's Verdict : l'unité ennemie quitte le Board vers le deck de SON
   propriétaire, un token cesse d'exister (186.1), le mode est posé au propriétaire ; Pakaa
   Protector : une non-unité révélée va au Trash ET la source gagne +2 ; Ravenbloom Conservatory :
   un sort révélé va en main. Un CPU prend le premier mode.

### T2 — la mesure

6. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des neuf, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Cemetery Attendant, Morbid Return, Pakaa Protector
   ou Altar of Memories. 0 gel. Le compte de `place_in_zone` résolus par destination, et de modes
   posés. **`make db-e2e` dans la batterie** ; un plateau qui dérive se répare par un geste de plus
   (85, 86, 128).
7. Documentation : ce dossier ; `.agent/moteur.md` — une entrée `#une-carte-change-de-zone` (le
   handler, le vocabulaire, les deux refus), et `#reveler-une-main-un-regard` si Stacked Deck entre
   par la composition ; `make measures-index`.

## Hors périmètre — nommé

- **`Recall` (455) reste à la Base** — rien ici ne touche la Game Action, et le `recall` de COÛT mal
  nommé de la 126 (un retour en main écrit `recall`) est un chantier de grammaire à part ;
- **une carte qui irait dans la zone d'un AUTRE propriétaire** (127.1 l'interdit) — refusée par son
  nom si un nœud l'écrit ;
- **`Hidden` de Keeper's Verdict** : aucun ; **une politique CPU qui choisit le mode** — ADR 0065.

---

## Mesures

<a id="mesures"></a>

Rejouées le **2026-09-15**, worktree `agent-task-129` (base `67c85ec1`), commande par commande.

### `make effects-coverage` — avant / après

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| **avant** (`67c85ec1`) | 96 | 517 | **567** | 4 |
| **après** | **98** | **524** | **558** | 4 |

**Neuf cartes sortent du refus et une dixième avec elles**, non prévue par le cadrage
(`Guardian of the Passage`), plus **deux** qui changent de nom de refus sans changer de camp. Les
sept qui atterrissent en « exécutable sans effet » sont des **capacités déclenchées** : c'est la
colonne que la couverture leur réserve, une carte y étant comptée par ce que son *effet de carte*
compile (`RiftboundEffectsCoverageMeasure`).

### La somme CLOSE des onze cartes

| Carte | Ce qu'elle imprime | Après |
|---|---|---|
| `ogs-010-024` — Annie, Stubborn | « *return a spell from your trash to your hand* » | **ENTRE** (déclenchée) |
| `sfd-061-221` — Aspiring Engineer | « *…return a gear from your trash…* » | **ENTRE** (déclenchée) |
| `ogn-165-298` — Cemetery Attendant | « *…return a unit from your trash…* » | **ENTRE** (déclenchée) |
| `ogn-170-298` — Morbid Return | « *[Action] Return a unit from your trash…* » | **ENTRE**, jouable — `place_in_zone:hand` |
| `sfd-035-221` — Guardian of the Passage | « *you may return a unit or gear from your trash…* » | **ENTRE** — la dixième, hors cadrage |
| `sfd-169-221` — Altar of Memories | « *…put a card from your hand on the top or bottom…* » | **ENTRE**, DEUX modes |
| `unl-204-219` — Keeper's Verdict | « *Its owner places it on the top or bottom of their Main Deck* » | **ENTRE**, jouable, DEUX modes |
| `ven-033-166` — Pakaa Protector | « *…Otherwise, put it in your trash…* » | **ENTRE** — `place_in_zone:trash` |
| `sfd-215-221` — Ravenbloom Conservatory | « *…If it's a spell, put it in your hand* » | **ENTRE** — `place_in_zone:hand` |
| `ogn-183-298` — Stacked Deck | « *Look at the top 3. Put 1 into your hand…* » | **REFUSÉE** — `place_in_zone:pool_selection` |
| `ven-103-166` — Shadows of the Past | « *Return up to 2 units from your trash…* » | **REFUSÉE**, nom CHANGÉ — `return:from:trash` → `return:from:trash:owner:none` |

**Une douzième carte change de nom sans être du périmètre** : `ogn-281-298` (`Hallowed Tomb`)
passait par `targeting_effect:optional:return:filter:namedConditions:is_chosen_champion` et bute
désormais sur sa **destination** — `unsupported_effect:optional:return:to:champion_zone`. La
Champion Zone (108.3.e) n'est pas une des quatre du vocabulaire fermé, et le refus arrive plus tôt
que le filtre parce que la forme du nœud est lue avant sa cible. Le camp ne bouge pas, le chantier
nommé oui.

### Ce que le backlog perd

`effect:place_in_zone` (« 12 nœuds au corpus », 5 cartes au plafond) **quitte** la table des effets
du dictionnaire sans handler : le handler existe. Ce qui reste sous ce nom est une ligne de refus à
**une** carte (`place_in_zone:pool_selection`).

### Deux paires CPU contre CPU — 30 parties, graines 1..30

```
php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Annie Proving Grounds" --deck2="Jinx Champion Deck Origin" --runs=30
```

| Paire | | Victoires | Pas | Terminées | `place_in_zone` résolus |
|---|---|---|---|---|---|
| Lux / Garen (référence) | avant | 14 – 16 | 17 226 | 30/30 | — |
| | **après** | **14 – 16** | **17 226** | **30/30** | **0** |
| Annie Proving Grounds / Jinx Champion Deck Origin | avant | 5 – 25 | 16 089 | 30/30 | 0 |
| | **après** | **4 – 26** | **17 812** | **30/30** | **104** |

**La paire de référence est IDENTIQUE graine par graine** — même issue, même compte de pas, même
table d'effets résolus : aucune de ses deux listes ne porte une des onze cartes. **Zéro gel** sur
les 60 parties (30/30 terminées des deux côtés, et la 472 conclut).

La seconde paire est celle qui les joue : `Annie Proving Grounds` porte `Morbid Return` ×3 et
`Annie, Stubborn` ×2, `Jinx Champion Deck Origin` porte `Cemetery Attendant` ×2. Son écart est donc
la mesure de la tranche — 1 723 pas de plus, 165 cartes jouées de plus, 127 résolutions de plus, et
une victoire qui bascule (5–25 → 4–26).

### Le compte par DESTINATION, et les modes posés

| Destination | Fois |
|---|---|
| `place_in_zone:hand` | **104** |
| `place_in_zone:trash` | 0 |
| `place_in_zone:deck_top` | 0 |
| `place_in_zone:deck_bottom` | 0 |

**Les 104 vont toutes en MAIN**, et les trois autres destinations n'ont aucun occupant en partie —
ce qui est **mesuré** plutôt que supposé : aucune des 37 listes du corpus ne porte
`Altar of Memories` ni `Keeper's Verdict`, les deux seules cartes qui envoient au Main Deck, et
`Pakaa Protector` (le seul `trash`) n'est qu'au main deck de `Shen Champion Deck`, hors des deux
paires mesurées.

**ZÉRO MODE POSÉ** sur les 60 parties (`session_decisions` ne porte aucune ligne `mode:%`), et c'est
la même mesure lue à l'envers : les deux seules cartes à « *top or bottom* » ne sont dans aucune
liste. `first_mode` prendrait le **dessus** — l'aveu est écrit, et aucune partie ne l'exerce
aujourd'hui. Le rendre observable demande un plateau pré-monté, pas un producteur.

**Le compte par destination n'était PAS lisible avant cette tranche** : `session_decisions.detail
.steps` imprimait `$step->effect->label()`, donc les quatre destinations s'écrivaient toutes
`place_in_zone`. C'est `EffectStep::label()` (`#le-label-dun-pas`) qui les distingue, et il est lu
par les trois publications — l'offre de modes, la couverture, le journal.

### La batterie

| Commande | Résultat |
|---|---|
| `make test` | **3 382 tests, 60 330 assertions, OK** (3 366 avant — 16 tests ajoutés) |
| `make stan` | No errors |
| `make cs-check` | 0 of 1 045 files |
| `make test-suites-check` | somme 3 382 = total 3 382 |
| `make rules-check` | vert (après `make rules-index GAME=riftbound` — le recensement bouge parce que les docblocks de la tranche citent des règles) |
| `make check-anchors` | 1 343 références, 0 cassée |
| `make db-e2e` + `make js-e2e-full` | **69 passed (21,7 min), 0 échec** |

**AUCUN PLATEAU PRÉ-MONTÉ N'A DÉRIVÉ**, et le parcours `@long` — le seul qui prouve qu'une partie
se termine dans un navigateur — passe en 11,8 min. C'est attendu plutôt que chanceux : les dix
cartes n'entrent dans aucun scénario de `app:e2e:stage`, et les paires que les parcours jouent ne
les portent pas. Aucun geste n'a eu à être ajouté.

**⚠️ DEUX PASSAGES CONCURRENTS ONT ÉTÉ TUÉS AVANT CELUI-CI**, et c'est nommé plutôt que tu : deux
`js-e2e-full` lancés à quelques minutes d'écart partagent le **même** serveur e2e et la **même**
base (`make js-e2e` ne reconstruit rien, par arbitrage documenté dans le `Makefile`), donc leurs
parties se seraient mélangées. Le chiffre publié est celui d'un passage **seul**.

## Journal des .agent

- `.agent/moteur.md` gagne `#une-carte-change-de-zone` — le handler, les quatre destinations, les
  deux verbes qu'une seule forme aiguille, le mode du « top or bottom », le silence assumé (aucun
  cri) et les six refus nommés.

## Écarts au cadrage — nommés

- **`Stacked Deck` est REFUSÉE**, et la mesure dit pourquoi : son nœud `place_in_zone` porte
  `target: null` **et** aucune clause `fromAmong` vers le binding `reveal_target_1` du `predict`
  d'à côté. La composition de la 99 lit une **liaison** ; ici il n'y en a aucune. Le cadrage
  autorisait les deux issues à condition de mesurer — c'est fait, et le refus porte le nom que le
  cadrage lui donnait ;
- **une DIXIÈME carte entre** (`Guardian of the Passage`, sfd-035-221) : le cadrage en nommait neuf,
  et ce `optional:return:from:trash` est la même forme sous une enveloppe de la 383.3.a.3 ;
- **deux refus changent de nom** (`Shadows of the Past`, `Hallowed Tomb`), aucun ne change de camp ;
- **`optionalInto()` recopie DEUX champs de plus** (`discardsWholeHand`, `placement`) : son propre
  docblock reprochait déjà à la forme positionnelle d'en laisser tomber en silence, et un pas qui
  perdrait sa destination ne saurait plus où envoyer sa carte ;
- **une invariante de `TargetRequirement` est ÉLARGIE au lieu d'être contournée** : la population
  sans type est permise dès qu'une **ZONE** la borne (355.9.a) et non plus seulement sous un
  `zoneOwner`. C'est le raisonnement que le docblock écrivait déjà (« *la ZONE est déjà la
  population* ») appliqué à son second occupant, `Altar of Memories`. Sur le Board (`zone === null`)
  l'absence de type reste un trou de grammaire refusé par son nom ;
- **`ExecutableEffect::takesAmount()` répond `true`** pour `place_in_zone`, parce que
  `EffectDictionary.json` lui donne un paramètre `amount` facultatif et qu'un test tient l'enum
  contre le dictionnaire. Le **compilateur** le refuse quand même par son nom (`{effet}:amount`,
  zéro occupant) : dire ce que le dictionnaire dit et exécuter ce que le moteur sait faire sont
  deux choses ;
- **hors périmètre, tenu** : `Recall` (455) n'est pas touché, aucun schéma ne monte, zéro ligne de
  JS ou de CSS, et aucune politique CPU ne choisit son mode (ADR 0065 —
  `MechanicsAndDecisionAreDecoupledTest` reste vert).
