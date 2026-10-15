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
