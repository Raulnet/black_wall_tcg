# Task 234 — Le filtre par MÉCANIQUE : l'index dérivé de l'AST, servi au deck builder et au navigateur de cartes

**Cadrée le 2026-10-14** (Raulnet, le soir même du cadrage de la 233 : « *la masse de cartes est trop importante et tu en
perds quelques-unes en cours de route. J'ai le même problème lorsque je cherche une mécanique précise pour construire un
deck. Il faudrait, au moment de construire l'AST, relier la carte à une sorte de Category/Logic — si je cherche des cartes
qui fournissent de la DRAW, je devrais pouvoir avoir un filtre sur toutes les cartes qui donnent une Draw, même chose pour
"return a friendly unit to its owner's hand", etc.* »). **Task d'OUTILLAGE** (couche `Ast/Index/`, `Query/`, un critère
de filtre, un écran), affectée à `opus-moteur` en worktree, **en file APRÈS la 233** (décision Raulnet, 2026-10-14, après un
premier « avant » : le relevé de la 233 est fait, et l'outil est plus complet s'il arrive quand les clefs de rejeu existent —
la facette expose alors aussi la famille `replay:` et les `alternatives` que la 233 indexe). Zéro `Game/`. Numéros
libres : **ADR 0157**, l'index d'interactions passe de **1.1 à 1.2** (une section de plus dans le même fichier) ; **CardAst
inchangé** ; **aucun schéma d'état**. La 233 garde **ADR 0156** et l'index **1.1**.

Le fait qui la fonde est arrivé deux fois le même soir : le relevé de la 233, fait en parcourant les artefacts à la main,
comptait **10** remises en main amies là où l'index en range **17** — six sont payées en **coût additionnel** (Ekko,
Ingenious ; Legion Quartermaster ; Parallel Convergence ; Skystrike Squadron ; Spirit of the Forge) et un parcours des
seuls nœuds `action` ne les voit pas. L'index les voyait. **Toute recherche d'une mécanique qui ne passe pas par l'index
perd des cartes**, que ce soit un script de Fable ou Raulnet relisant des textes pour construire un deck.

<a id="existe-234"></a>
## Ce qui existe, et la moitié qui manque

**La donnée existe.** `Resources/Knowledge/InteractionIndex.json`, construit par `riftbound:index:build`
(`Ast/Index/InteractionIndexBuilder.php`) à partir des artefacts CardAst et des deux tables de règles (`EffectEventMap`,
`EffectZoneMap`) : **82 clefs `provides`, 64 `requires`** depuis la 233 (index **1.1**, livré le 2026-10-15 — 71 / 54 au
cadrage), plus le champ `selfReplays` (29 cartes qui se déplacent elles-mêmes, ⚖️ n°5 de la 233), vocabulaire fermé, une liste de cartes par clef. C'est déjà « la
carte reliée à une logique », avec la discipline du dépôt (`PROJECT_GUIDELINES.md` §5.2 « détection typée, pas de
tag-matching plat », §5.3 « indexer, jamais comparer ») :

| Clef | Cartes | Ce qu'elle dit |
|---|---|---|
| `fills:draw:self` | 180 | la carte fait piocher son contrôleur |
| `fills:return:self` | 17 | la carte remet en main un objet à son contrôleur — en effet **ou en coût** |
| `fills:return:either` | 29 | … un objet à qui que ce soit (Gust : « *a unit at a battlefield* ») |
| `event:card_played` (requires) | 260 | la carte écoute un jeu de carte |

**Trois choses manquent, et aucune n'est de la donnée nouvelle :**

1. **Le grain.** `fills:return:self` écrase ce que le nœud porte : **unité ou gear** (`target.filter.cardTypeIds`), **effet
   ou coût** (`action` / `additional_cost.costChoices[]` / un coût d'activation), **depuis** quelle zone (`fromZone`),
   **vers** laquelle (`toZone`), et pour un déclencheur **ce qu'il écoute et sur qui** (`trigger.subject`). Tout est dans
   l'artefact ; la clef le perd.
2. **L'exposition.** `/cards` (Core, tous jeux) filtre par jeu, set, deck, domaine, type, légalité ; `/api/riftbound/cards`
   (`Query/RiftboundCatalogFilter`, le catalogue du deck builder) par recherche, domaine, type, coût, set, identité. Aucun
   ne lit l'index.
3. **Le libellé.** Une clef est un identifiant du plugin ; l'écran doit la nommer depuis les dictionnaires qui portent déjà
   un `name` (`EffectDictionary.json` : « Draw », « Return » ; `EventDictionary.json` : « Leave the Board » ; le
   dictionnaire des mots-clefs).

**La facette est RIFTBOUND, et seulement Riftbound** (Raulnet, 2026-10-14 : « *ces category/logic doivent être reliées à
Riftbound, aucun intérêt de les avoir pour Cyberpunk ou autre* ») : son vocabulaire est le dictionnaire d'effets du plugin,
sa donnée vit dans `Resources/Knowledge/` du plugin, son lecteur dans `src/Plugin/Riftbound/`. Le Core ne gagne ni enum, ni
table, ni vocabulaire — au plus un contrat de passage opaque pour l'écran `/cards`, et seulement si le [⚖️ n°2](#arbitrages-234)
le retient. Un second jeu qui voudrait une facette écrirait la sienne, avec son dictionnaire (ADR 0064).

**Ce que ce n'est PAS, et c'est la frontière de la task :** un étiquetage à la main. Une catégorie saisie sur une carte
serait réécrite au prochain import (`.agent/database.md` : seuls `banned` et `card_legality` sont saisis ; tout le reste
est dérivé et rejoué). La facette se **dérive** de l'AST au même moment que l'index, se reconstruit à chaque
`index:build`, et aucune colonne n'entre en base : c'est un fichier de connaissance, lu par un service du plugin.

<a id="facettes-234"></a>
## La facette — une entrée par NŒUD, des dimensions fermées, un index inversé par dimension

Le builder émet, pour chaque nœud porteur d'un verbe, une **entrée de mécanique** aux dimensions fermées :

| Dimension | Valeurs | D'où ça vient |
|---|---|---|
| `verb` | un `effectId` du dictionnaire (`draw`, `return`, `kill`, `recycle`, `play`…), ou `listen:{eventId}` pour un déclencheur, ou `keyword:{id}` pour un mot-clef porté ou accordé | `effectId`, `trigger.events` (+ `alternatives`), `kind: keyword`, `grantedKeywordId` |
| `as` | `effect` · `cost` (coût additionnel, coût d'activation, « *as an additional cost* ») · `trigger` · `keyword` | la position du nœud dans l'artefact |
| `whose` | `friendly` · `enemy` · `any` · `self` (la carte elle-même) | `target.filter.controller`, `subject.object` |
| `what` | `unit` · `gear` · `spell` · `rune` · `battlefield` · `card` · `any` | `target.filter.cardTypeIds` |
| `from` / `to` | une zone du vocabulaire (`hand`, `trash`, `main_deck`, `board`, `banishment`…) ou `null` | `fromZone`, `toZone`, la table des zones sinon |

Puis **un index inversé par dimension et par valeur** (`mechanics.byVerb[draw] = [cartes]`, `byAs[cost]`, `byWhose[friendly]`,
`byWhat[unit]`, `byFrom[trash]`, `byTo[hand]`), dans la section `mechanics` d'`InteractionIndex.json` **1.2**, **à côté** des
clefs `provides` / `requires` et de `selfReplays`, qui ne bougent pas d'une ligne (les chaînes les lisent). Un filtre est une **intersection** de
valeurs, une par dimension : « remet en main une unité amie » = `verb:return ∧ whose:friendly ∧ what:unit ∧ to:hand` ;
« fournit de la pioche » = `verb:draw`. Deux verbes ne se composent pas en une clef : « remet en main ET pioche » est deux
critères posés à la suite, l'intersection des deux listes — jamais une mécanique composée inventée.

**Ce qui est interdit, nommé :** aucun score, aucun rang, aucune « force » d'une mécanique ; une carte est dans la liste ou
n'y est pas. Pas de synonymes libres : `verb` est le vocabulaire fermé du dictionnaire d'effets, et une mécanique que le
dictionnaire ne nomme pas n'a pas de facette — c'est `riftbound:keywords:discover` qui garde l'entrée, pas ce filtre.

<a id="fichiers-234"></a>
## Ce qui existe, `fichier:ligne`

**Lignes relevées au cadrage, AVANT la 233** : `InteractionIndexBuilder` a gagné `indexReplay()` et `ReplayRoute` /
`ReplayChain` / `TriggerListening` / `CardCosts` existent depuis (`7afe31ee`) — relire les numéros, et lire les
`alternatives` par `TriggerListening::events()`, jamais par un second parcours de `trigger.events`.

- `Ast/Index/InteractionIndexBuilder.php` — `build()` :79 (le fichier, `SCHEMA_VERSION` :64), `indexCard()` :116 (le
  parcours par nœud : `trigger()` :383, `effectOf()`, `fromZone()` :312, `side()`), `walk()` :393 (tous les nœuds en
  profondeur — « *un index qui décide par nœud et jamais par section ne peut pas rater une section* », `#effect-text`).
  Le test `tests/Plugin/Riftbound/Ast/InteractionIndexTest.php` — `test_a_cost_counts_as_a_producer()` :110 est l'invariant
  à reprendre pour la dimension `as`.
- `Ast/Index/InteractionIndex.php` — le lecteur (`providersOf()`, `consumersOf()`, `natureOf()` :98) ; la section
  `mechanics` lui donne ses accesseurs.
- `Query/RiftboundCatalogFilter.php` :70-79 (`fromQuery()` :90, listes blanches) et `Query/RiftboundCardCatalog.php` —
  `search()` :64, `applyFilters()` :100 (`andWhere` par critère), `applyCosts()` :146, `applyIdentity()` :181 :
  **le catalogue du deck builder**, et le premier écran à servir.
- `Api/CardCatalogController.php` :36 — `GET /api/riftbound/cards`, `meta.filter = $filter->toQuery()` (les critères
  assainis, jamais la query brute) ; `templates/deck/build.html.twig` et son module `public/js/` qui envoient les critères.
- `Core/Card/Query/CardListFilter.php` :78-89 (`fromQuery()` :103, `toQuery()` :154), `Core/Card/Query/CardFilterChip.php`,
  `src/Repository/CardRepository.php` — `search()` :37 ; `Controller/CardController.php` :33-70 (`/cards`, les puces, le
  compteur « N of 1181 ») ; `templates/card/index.html.twig` :250-275 (le `dropdown` des domaines, `name="domain[]"`,
  **sans JS** — le modèle du sélecteur à copier).
- `Core/Contract/DeckChainsInterface.php` — le contrat **optionnel taggé** (`AutoconfigureTag`, `supports(Game)`, « *le
  Core transporte, il ne lit pas* »), résolu par `Core/Deck/Service/DeckChainsService` : le modèle du contrat que `/cards`
  demande pour ne rien savoir d'une facette Riftbound.
- `Resources/Knowledge/EffectDictionary.json` (`effects[].name`), `EventDictionary.json` (`name`), le dictionnaire des
  mots-clefs — les libellés.
- `.agent/routing.md` § « Les vues collection filtrent par la query string » (`domain[]`, `deck`), `.agent/plugin.md`
  § « Ce qu'un plugin PEUT implémenter — des contrats optionnels, taggés » (la table à compléter d'une ligne).

<a id="tranches-234"></a>
## Tranches

**T1 — la facette dans l'index (1.2).** Le builder émet les entrées par nœud et les index inversés par dimension ;
`InteractionIndex` les lit ; `riftbound:index:build` publie les comptes par verbe. Tests : **Ekko, Ingenious** →
`return · cost · friendly · unit · to:hand` ; Pack of Wonders → `return · effect · friendly · unit|gear · to:hand` ; Scuttle
Crab → `draw · effect` et `listen:card_played · trigger · self` ; Fizz → `play · effect · from:trash · spell` ; Runeblade
Anvil → `listen:left_board` (les `alternatives`, que la 233 a mises dans `requires` par `TriggerListening` — la facette lit
le même nœud) ; Ekko, Recurrent → la facette porte aussi ce que `selfReplays` dit (un `recycle · cost · self`), sans quoi
l'invariant de non-perte le manquerait ; Pack of
Wonders → `verb:replay` sur la route main, tel que la 233 l'a écrit (la famille `replay:` est un verbe de la facette, pas une
dimension de plus) ;
**l'invariant de non-perte** : toute carte sous `fills:{verbe}:{côté}` est sous `byVerb[{verbe}]`, et tout nœud à `effectId`
de tout artefact a une entrée — le test parcourt le corpus, pas une liste.

**T2 — le catalogue du deck builder.** `RiftboundCatalogFilter` gagne les cinq critères (`mechanic`, `as`, `whose`,
`what`, `from`, `to`), chacun validé contre la liste blanche que l'index publie ; `RiftboundCardCatalog::applyFilters()`
intersecte les listes de l'index et pose `c.originId IN (:ids)` (une liste vide est une réponse : zéro carte, pas « tout »).
`/api/riftbound/cards` les rend dans `meta.filter`. L'écran du deck builder : un sélecteur « Mécanique » libellé depuis le
dictionnaire, et les quatre affinements qui n'apparaissent que si un verbe est choisi ; le module existant envoie les
critères comme les autres — **aucun module JS neuf**, et le JS ne décide rien (`.agent/frontend.md`).

**T3 — `/cards`, tous jeux — NE SE JOUE PAS (⚖️ n°2 tranché B)**, gardée ici pour la forme du contrat si Raulnet la
rouvre au retour. Un contrat optionnel taggé `CardMechanicsInterface` (`supports(Game)`, `vocabulary(Game)`,
`cardOriginIdsOf(Game, array $criteria)`), implémenté par Riftbound sur l'index, résolu par un service Core ; `CardListFilter`
porte les critères comme des chaînes opaques ; le `dropdown` « Mechanic » n'est rendu que si le jeu courant `supports()`,
et une puce par critère. Magic et Cyberpunk n'ont pas la section, et **ce n'est pas une section vide**.

**T4 — mesure et documentation.** Les comptes par verbe publiés dans ce dossier (`## Mesures`) et comparés aux clefs
`fills:` (égalité attendue verbe par verbe, un écart nommé) ; le relevé que la 233 a publié **rejoué par le filtre** (17/14 attendu
pour `return · friendly · to:hand`, 198 pour `listen:card_played · self`, 19 pour `play · from:trash`, 55 pour `recycle`,
et les comptes de `replay:` tels que la 233 les a livrés : `replay:hand:self` 16 fournisseurs / 202 demandeurs,
`replay:hand:either` 14, `replay:trash:spell` 271 / 9, `replay:deck` 17 / 1 155, `selfReplays` 29) ;
`make js-test` ; `riftbound:index:build` idempotent (deux passages, un diff vide hors `generatedAt`). ADR 0157 ;
`.agent/plugin.md` (une ligne dans la table des contrats optionnels — seulement si T3 se joue), `.agent/routing.md` (une phrase : les critères de
mécanique, leur forme), `src/Plugin/Riftbound/.agent/` (où la facette vit et ce qu'elle ne fait pas), `roadmap.md` étape 12
(une phrase : l'index est servi, un lien) ; `make docs-check`, `make rules-check`.

<a id="arbitrages-234"></a>
## ⚖️ — tranchés d'AVANCE au lancement (2026-10-15, au merge de la 233)

**Tranchés sur les recommandations du dossier, Raulnet n'étant pas là au lancement** (règle d'enchaînement : la
suivante part au merge de la précédente) : **n°1 A**, **n°2 B** (le deck builder et l'API Riftbound seuls ; T3 ne se joue
pas, le Core ne gagne rien), **n°3 A**. Raulnet peut rouvrir l'un des trois au retour de l'agent ; un ⚖️ rouvert se
rejoue en tranche, il ne se devine pas en cours de route.

**⚖️ n°1 — des DIMENSIONS ou une clef composée.** **A** — cinq dimensions fermées et un index inversé par valeur,
l'intersection faite à la requête (ci-dessus). **B** — une clef composée par nœud (`return:cost:friendly:unit:to:hand`) et
une liste par clef. **Recommandation A** : B rend le sélecteur impossible (une clef par combinaison, des centaines
d'options) et retombe sur le tag plat que §5.2 refuse ; A est ce que `domain[]` fait déjà avec un tableau.

**⚖️ n°2 — les deux écrans, ou le deck builder seul.** **A** — les deux, le deck builder d'abord (T2 puis T3), `/cards`
par un contrat de passage opaque (`supports(Game)`, des chaînes que le Core ne lit pas — `DeckChainsInterface` recopié).
**B** — le deck builder et l'API Riftbound seuls ; `/cards` en task à part, ou jamais. **Recommandation B, depuis la
consigne de Raulnet du 2026-10-14** (« *reliées à Riftbound, aucun intérêt pour Cyberpunk ou autre* ») : le deck builder
est l'écran qui construit, et c'est l'API Riftbound que Fable interrogera pour un relevé ; T3 ne se joue que si Raulnet le
demande au lancement, et alors sans un mot de vocabulaire côté Core.

**⚖️ n°3 — la dimension `as` distingue-t-elle coût ADDITIONNEL et coût d'ACTIVATION ?** **A** — non : `cost` couvre les
deux, le lecteur veut « cette carte me demande de rendre une unité » (Raulnet construit un deck, pas un moteur). **B** —
deux valeurs, `additional_cost` et `activation_cost`. **Recommandation A**, en gardant le sous-type dans l'entrée (pas dans
l'index inversé) pour que la 233 puisse le lire si elle en a besoin.

<a id="sortie-234"></a>
## Sortie attendue

L'index 1.2 avec sa section `mechanics`, ses tests et l'invariant de non-perte ; le deck builder filtre par mécanique,
libellée (`/cards` seulement si le ⚖️ n°2 est rouvert) ; le relevé publié par la 233 reproduit par le filtre, chiffre par chiffre ; ADR 0157 ; `make test`, `stan`,
`cs-check`, `test-suites-check`, `js-test`, `docs-check`, `rules-check` verts.

## Hors périmètre — nommé

- **Le rejeu** (la famille `replay:` et ses chaînes) : task-233, qui précède — ici elle n'est qu'un verbe de plus à servir.
- **Un score ou un tri par mécanique**, une « puissance » : interdit (`PROJECT_GUIDELINES.md`).
- **Une catégorie saisie à la main**, une colonne en base, un tag libre : la donnée est dérivée, et seulement dérivée.
- **Les mécaniques que le dictionnaire ne nomme pas** (`unresolved`, texte non parsé) : `report-unparsed` les tient, ce
  filtre ne les invente pas — une carte sans facette est un aveu du pipeline, lisible dans `ast-report`.
- **Magic et Cyberpunk** : « règlement seul », pas de corpus, pas de section.

## Mesures

<a id="mesures-t1-234"></a>
### T1 — la facette dans l'index 1.2 (branche `task-234-filtre-mecanique`, base `b2b88518`, 2026-10-15)

`riftbound:ast:generate` puis `riftbound:index:build` : **1 409 cartes, 82 clefs `provides`, 64 `requires`** —
inchangées, et `provides` / `requires` / `selfReplays` **identiques octet pour octet** à l'index 1.1 reconstruit au
lancement (`selfReplays` 29). La section `mechanics` porte **3 509 entrées sur 1 306 cartes** (103 cartes sans entrée :
30 runes, 19 battlefields, 9 unités sans texte, et 45 cartes dont le texte ne porte ni verbe du dictionnaire, ni
déclencheur, ni mot-clef — une capacité statique, un modificateur de Might), **107 verbes**. Index inversés :

- `byAs` : `cost` 289, `effect` 1123, `keyword` 522, `trigger` 681
- `byWhose` : `any` 583, `enemy` 126, `friendly` 602, `self` 1080
- `byWhat` : `any` 487, `battlefield` 6, `card` 272, `gear` 197, `legend` 118, `rune` 61, `spell` 225, `unit` 922
- `byFrom` : `banishment` 3, `base` 11, `battlefield` 155, `champion_zone` 3, `hand` 109, `main_deck` 215, `rune_deck` 47, `trash` 54
- `byTo` : `banishment` 38, `base` 101, `battlefield` 186, `champion_zone` 1, `hand` 233, `main_deck` 57, `trash` 149

**Deux passages de `riftbound:index:build`, un diff vide hors `generatedAt`** (aussi tenu par
`MechanicFacetTest::test_two_builds_are_identical_but_for_the_date`).

<a id="comptes-par-verbe-234"></a>
### Les comptes par verbe, comparés aux clefs `fills:`

Publiés par `riftbound:index:build` à chaque passage. **Égalité sur les onze verbes qui ont une clef `fills:`, zéro
écart** — l'invariant de non-perte se lit ici avant d'être tenu par le test (qui parcourt le corpus). Les verbes sans
`fills:` sont ceux que la table des zones dit sans déplacement de carte (`EffectZoneMap.json`, `fills: null`).
`listen:{événement}` est égal, liste pour liste, à `requires[event:{événement}]` (tenu par le test).

| Verbe | Cartes (`byVerb`) | `fills:{verbe}:*` | Écart |
|---|---|---|---|
| `add_resource` | 49 | — | — |
| `attach` | 52 | — | — |
| `banish` | 38 | 38 | 0 |
| `buff` | 59 | — | — |
| `burn` | 11 | 11 | 0 |
| `channel` | 46 | 46 | 0 |
| `counter` | 12 | — | — |
| `create_object` | 127 | 127 | 0 |
| `deal_damage` | 114 | — | — |
| `detach` | 4 | — | — |
| `discard` | 52 | 52 | 0 |
| `disempower` | 22 | — | — |
| `double` | 9 | — | — |
| `draw` | 182 | 182 | 0 |
| `empower` | 75 | — | — |
| `exhaust` | 213 | — | — |
| `gain_control` | 7 | — | — |
| `gain_point` | 28 | — | — |
| `gain_xp` | 24 | — | — |
| `heal` | 8 | — | — |
| `hide` | 3 | 3 | 0 |
| `keyword:accelerate` | 48 | — | — |
| `keyword:action` | 93 | — | — |
| `keyword:ambush` | 25 | — | — |
| `keyword:assault` | 66 | — | — |
| `keyword:backline` | 10 | — | — |
| `keyword:deflect` | 66 | — | — |
| `keyword:deploy` | 14 | — | — |
| `keyword:disarm` | 14 | — | — |
| `keyword:flow` | 17 | — | — |
| `keyword:ganking` | 63 | — | — |
| `keyword:hidden` | 52 | — | — |
| `keyword:hunt` | 16 | — | — |
| `keyword:quick_draw` | 7 | — | — |
| `keyword:reaction` | 77 | — | — |
| `keyword:repeat` | 23 | — | — |
| `keyword:shield` | 52 | — | — |
| `keyword:show_off` | 6 | — | — |
| `keyword:tank` | 40 | — | — |
| `keyword:temporary` | 16 | — | — |
| `keyword:unique` | 3 | — | — |
| `keyword:vision` | 14 | — | — |
| `keyword:weaponmaster` | 21 | — | — |
| `kill` | 84 | 84 | 0 |
| `listen:ability_activated` | 4 | — | — |
| `listen:attach` | 6 | — | — |
| `listen:banish` | 3 | — | — |
| `listen:became_empowered` | 12 | — | — |
| `listen:became_mighty` | 4 | — | — |
| `listen:beginning_phase_started` | 15 | — | — |
| `listen:buff_spent` | 1 | — | — |
| `listen:burn` | 1 | — | — |
| `listen:card_discarded` | 5 | — | — |
| `listen:card_hidden` | 2 | — | — |
| `listen:card_played` | 264 | — | — |
| `listen:card_seen_while_looking` | 1 | — | — |
| `listen:chosen` | 10 | — | — |
| `listen:combat_ended` | 2 | — | — |
| `listen:combat_opened` | 1 | — | — |
| `listen:combat_won` | 12 | — | — |
| `listen:conquered` | 93 | — | — |
| `listen:draw` | 2 | — | — |
| `listen:ending_step_started` | 15 | — | — |
| `listen:gains_attacker_designation` | 71 | — | — |
| `listen:gains_defender_designation` | 34 | — | — |
| `listen:held` | 74 | — | — |
| `listen:left_board` | 2 | — | — |
| `listen:main_phase_started` | 6 | — | — |
| `listen:might_changed` | 3 | — | — |
| `listen:might_reduced` | 2 | — | — |
| `listen:move_completed` | 51 | — | — |
| `listen:permanent_killed` | 56 | — | — |
| `listen:recycle` | 5 | — | — |
| `listen:returned` | 1 | — | — |
| `listen:reveal` | 1 | — | — |
| `listen:showdown_started` | 2 | — | — |
| `listen:unit_buffed` | 2 | — | — |
| `listen:unit_exhausted` | 12 | — | — |
| `listen:unit_readied` | 9 | — | — |
| `listen:unit_stunned` | 6 | — | — |
| `lose_control` | 1 | — | — |
| `move` | 85 | — | — |
| `place_in_zone` | 12 | — | — |
| `play` | 69 | — | — |
| `predict` | 35 | — | — |
| `prevent_damage` | 4 | — | — |
| `ready` | 143 | — | — |
| `recall` | 19 | 19 | 0 |
| `recycle` | 55 | 55 | 0 |
| `replace` | 4 | — | — |
| `replay:deck` | 17 | — | — |
| `replay:hand:either` | 14 | — | — |
| `replay:hand:self` | 16 | — | — |
| `replay:trash:gear:burn` | 8 | — | — |
| `replay:trash:gear:discard` | 8 | — | — |
| `replay:trash:gear:kill` | 8 | — | — |
| `replay:trash:spell` | 9 | — | — |
| `replay:trash:unit:burn` | 18 | — | — |
| `replay:trash:unit:discard` | 18 | — | — |
| `replay:trash:unit:kill` | 18 | — | — |
| `return` | 48 | 48 | 0 |
| `reveal` | 39 | — | — |
| `spend_buff` | 18 | — | — |
| `stun` | 32 | — | — |
| `swap_values` | 1 | — | — |
| `take_additional_turn` | 1 | — | — |
| `win_game` | 2 | — | — |

<a id="releve-233-rejoue-234"></a>
### T4 — le relevé de la 233 rejoué PAR LE FILTRE

Chaque ligne est la réponse de `InteractionIndex::cardsWithMechanic()` — la même que `GET /api/riftbound/cards`
(rejouée par requête HTTP sur la base de dev de la branche : 16, 6, 202, 19, 55, 16, 9, 17, et 182 pour `draw`). La
colonne « intersection par carte » est ce que rendrait l'intersection des listes inversées SANS l'entrée : elle montre
pourquoi l'intersection se tranche sur une entrée (une carte qui rend une unité adverse et pioche pour soi n'est pas
« *remet en main une unité amie* »).

| Relevé de la 233 | Critères | Le filtre (impressions / noms) | Intersection par carte | Par Set |
|---|---|---|---|---|
| remises en main amies | `verb=return · whose=friendly · to=hand` | **16** / 13 noms | 21 | OGN 2, RAD 6, SFD 2, UNL 5, VEN 1 |
| … dont en coût | `verb=return · whose=friendly · to=hand · as=cost` | **6** / 5 noms | 13 | RAD 5, SFD 1 |
| … dont en effet | `verb=return · whose=friendly · to=hand · as=effect` | **10** / 8 noms | 17 | OGN 2, RAD 1, SFD 1, UNL 5, VEN 1 |
| remises amies, toute destination | `verb=return · whose=friendly` | **17** / 14 noms | 22 | OGN 3, RAD 6, SFD 2, UNL 5, VEN 1 |
| écouteurs de leur propre entrée | `verb=listen:card_played · whose=self` | **202** / 166 noms | 237 | OGN 48, OGS 2, RAD 41, SFD 40, UNL 40, VEN 31 |
| jeu depuis la trash | `verb=play · from=trash` | **19** / 17 noms | 20 | OGN 6, RAD 3, SFD 5, UNL 4, VEN 1 |
| recycle | `verb=recycle` | **55** / 44 noms | 55 | OGN 19, RAD 9, SFD 17, UNL 7, VEN 3 |
| replay:hand:self (déplaceurs) | `verb=replay:hand:self` | **16** / 13 noms | 16 | OGN 2, RAD 6, SFD 2, UNL 5, VEN 1 |
| replay:hand:either (déplaceurs) | `verb=replay:hand:either` | **14** / 14 noms | 14 | OGN 4, RAD 1, SFD 3, UNL 4, VEN 2 |
| replay:trash:spell (déplaceurs) | `verb=replay:trash:spell` | **9** / 7 noms | 9 | OGN 3, OGS 1, SFD 3, UNL 1, VEN 1 |
| replay:deck (déplaceurs) | `verb=replay:deck` | **17** / 13 noms | 17 | OGN 7, RAD 3, SFD 5, UNL 1, VEN 1 |
| se déplace elle-même | `whose=self · verb=recycle` | **2** / 2 noms | 40 | OGN 1, RAD 1 |

**Lu contre le relevé de la 233 (`#releve-dentree-233`)** :

- **remises en main amies : 17 / 14 attendus, le filtre rend 16 / 13 vers la main et 17 / 14 toutes destinations.**
  L'écart est `Hallowed Tomb` (`ogn-281-298`) : il rend une unité amie depuis la trash vers la **zone de champion**
  (`toZone: champion_zone`), que l'index range sous `fills:return:self` par la table (`return` → main). La facette lit
  le nœud ; c'est le grain que la task est venue chercher. **6 en coût** (5 noms : Ekko Ingenious ×2, Legion
  Quartermaster, Parallel Convergence, Skystrike Squadron, Spirit of the Forge) — égal au relevé.
- **écouteurs de leur propre entrée : 198 attendus, 202** — les 4 impressions de `Teemo, Strategist`, dont l'écoute de
  `card_played` est une `alternative` (« *or I'm played from [Hidden]* ») que la 233 a fait entrer dans `requires`
  (`TriggerListening`) ; les 198 du relevé ne lisaient que `trigger.events`. Égal aux 202 demandeurs de
  `replay:hand:self` et à `requires[event:card_played]` restreint au sujet `self`.
- **jeu depuis la trash : 19**, égal. **recycle : 55**, égal ; `recycle · self` : **2** (Ekko Recurrent en coût, Elnuk
  Herd en effet), égal au « *dont 2 sur SOI* » de la 233.
- **`replay:` — le filtre rend le côté DÉPLACEUR**, la carte dont le nœud porte le geste : `replay:hand:self` **16**,
  `replay:hand:either` **14**, `replay:deck` **17** (= les fournisseurs de l'index), `replay:trash:spell` **9** (= ses
  demandeurs, le déplaceur étant du côté `requires` sur la route trash). **Les 271 fournisseurs de `replay:trash:spell`
  ne sont pas des entrées** : ce sont les sorts, par règle (351.2), une propriété du TYPE et pas d'un nœud — le filtre
  `type` du catalogue les rend (271 cartes de type `spell` au corpus). Les 202 / 1 155 demandeurs de `replay:hand` /
  `replay:deck` sont de même des faits de type (un permanent qui écoute son entrée, toute carte jouable). Écart nommé :
  la facette suit « *une entrée par nœud* » du cadrage, elle ne recopie pas les clefs de carte.
- **`selfReplays` 29** : chacun des 29 a son entrée `whose: self` (tenu par le test) ; les 15 `[Flow]` par
  `keyword:flow · from:trash` (le geste est un coût alternatif de mot-clef, `alternate_play_cost`, que le dictionnaire
  d'effets ne nomme pas).

<a id="gardes-234"></a>
### Ce qui ne devait pas bouger

| Mesure | Avant (`b2b88518`) | Après (branche) |
|---|---|---|
| `make effects-coverage` | 269 jouables / 1 139 sans effet / 1 refusée (4 déclencheurs inertes, 2 instructions inertes) | **identique** |
| `riftbound:playbook:derive --dry-run` | 38 decks — 28 écrits, 0 inchangé, 10 sans chaîne, 0 refusé | **identique, sortie mot pour mot** |
| `app:deck:baseline --game=riftbound` | régénérée sur la base de la branche | **identique hors `generatedAt`** |
| `provides` / `requires` / `selfReplays` | index 1.1 : 82 / 64 / 29 | **identiques octet pour octet** |

**Écart nommé, hors périmètre** : la ligne de base SUIVIE (`resources/deck-baseline/riftbound.json`) date du
2026-10-14 et compte **37** decks ; régénérée sur main, avant toute ligne de cette task, elle en compte **38** (`Ziggs
Full Control`, importé depuis). La dérive précède la task et n'est pas commitée ici ; avant et après la task, la
régénération est identique.

<a id="ecarts-234"></a>
### Écarts au cadrage, nommés

1. **L'intersection se tranche sur l'ENTRÉE**, pas sur la carte. Le ⚖️ n°1 A dit « *un index inversé par dimension,
   l'intersection faite à la requête* » : les listes inversées donnent les candidates, puis une entrée doit satisfaire
   tous les critères. Sans ce second pas, `return · friendly · to:hand` rend 21 cartes au lieu de 16. Aucune clef
   composée n'est écrite ; les entrées sont la donnée que le ⚖️ n°3 demandait déjà de garder (le sous-type de coût).
2. **`what` porte `legend`** en plus des valeurs listées : c'est un type imprimé du corpus (une cible « *your legend* »,
   un `exhaust` de légende). Le taire l'aurait rangé sous `card`.
3. **`cost` a un troisième sous-type** : un « *pay X to do Y* » (`cost_gated`, « *Recycle me to ready your runes* »)
   en plus de l'additionnel (`additional_cost`) et de l'activation (`activated`) — `costOf` porte le `kind` du nœud qui
   tient la liste de coûts, lu et non inventé.
4. **Les clefs `replay:` sont servies côté déplaceur** (ci-dessus) : les 271 sorts de `replay:trash:spell` sont un fait
   de type, que le filtre `type` sert déjà.
5. **Le libellé de la famille `replay:`** n'est dans aucun dictionnaire : il est lu sur la clef (« *Replay via hand ·
   self* »). Les trois autres familles portent le `name` de leur dictionnaire.
6. **`whose: self`** couvre aussi « *exhaust me* » (déterminant `self` sans référence), que `ReplayRoute::movesItself()`
   ne retient pas (il exige la référence, un déplacement de soi devant être démontré) ; un déterminant `self` qui
   référence un binding (« *recycle them* » de Teemo) n'est pas `self`.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/routing.md#le-filtre-par-mecanique` — les six critères de `GET /api/riftbound/cards`,
  leur forme, `meta.filter`, ce que le filtre ne fait pas.
- `src/Plugin/Riftbound/.agent/plan-de-deck.md#la-facette-de-mecanique` — où vit la facette et ce qu'elle ne fait pas.
- `.agent/routing.md` § « Les vues collection filtrent par la query string » — une phrase et un lien.
- `src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-12` — une phrase : l'index est servi au deck builder.
- `docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md`, et les index régénérés (`make adr-index`,
  `make measures-index`, `make rules-index GAME=riftbound`).
- `.agent/plugin.md` **inchangé** : T3 ne se joue pas, aucun contrat optionnel n'est ajouté.

**Les gardes, rejoués sur la branche** : `make test` **4 632 tests verts** (3 notices PHPUnit, celles de main), `make
stan` propre, `make cs-check` 0 fichier, `make test-suites-check`, `make js-check` / `make js-test` verts (287),
`make docs-check` 0 ancre cassée, `make rules-check` vert.

