# La ligne de base du corpus One Piece

La ligne de base distribue, champ par champ, ce que les decks du corpus font sur les vingt-quatre KPI, et permet de
situer un deck dans cette distribution par un **rang et son dénominateur**. Elle est entièrement générique : le
balayage, les quantiles et le fichier sont ceux de [`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#ligne-de-base),
dont les quatre décisions s'appliquent ici sans exception ; ce document ne dit que ce qu'elles donnent sur le corpus
de ce jeu. Les chiffres datés vivent dans la task qui les a mesurés,
[E3/4.2](../../../../../docs/tasks/one-piece/E3-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-one-piece.md#mesures-e3-4-2).

```bash
make deck-baseline GAME=one_piece        # régénère resources/deck-baseline/one_piece.json (suivi)
make deck-position DECK="Démonstration — Portgas D. Ace, rouge"
php bin/console app:deck:position --deck="robin_dalen_11_12_2026" --extremes --format=json
```

<a id="ce-qui-est-distribue"></a>
## Ce qui est distribué

Le fichier porte les six listes de `Resources/Decks/` (⚖️ E3-3, [ADR 0204](../../../../../docs/adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)),
toutes analysées, aucune refusée ; leur nombre et leurs noms sont dans le fichier (`corpus.deckCount`,
`corpus.decks`). Chaque KPI de `payloads` est distribué sous son identifiant ([ADR 0205](../../../../../docs/adr/0205-deckanalyseresult-porte-un-champ-opaque-payloads-pour-un-second-jeu.md)).

- **Aucun chemin ne nomme une carte.** Les entrées par carte des KPI sont des **listes** triées par numéro
  ([groupes](kpi-draw.md#groupes)), que la règle 3 n'ouvre pas ; aucun numéro `OP…`, `ST…`, `EB…`, `P-…` n'apparaît
  dans une clef.
- **Les groupes sont distribués**, parce qu'une table clefée par groupe pose la même question à chaque deck :
  `cost:4`, `counter:1000`, `keyword:blocker`, `category:personnage`. Les groupes `type:…` et
  `composition.by_type.…` sont clefés par le **nom imprimé du type** : ce n'est pas une carte, la règle 2 les garde, et
  ils se comparent d'un deck à l'autre — mais seulement entre les decks qui jouent ce type. Aucun type n'est porté par
  les six decks : chacun de ces chemins est **partiel**, et un rang y est « sur 2 » ou « sur 1 ».
- **Un type s'écrit dans la langue de la carte qui le porte** : le corpus fusionne la liste française et la liste
  anglaise ([ADR 0203](../../../../../docs/adr/0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md)),
  et le corpus actuel porte `The Four Emperors` sur un deck et `Quatre Empereurs` sur cinq : deux chemins pour ce qui
  se lit comme un seul type. La ligne de base le montre sans le corriger ; le vocabulaire des types appartient au
  corpus.

<a id="ce-que-six-decks-disent"></a>
## Ce que six decks permettent de dire, et ce qu'ils ne permettent pas

Un rang est **« k sur n »**, avec `n ≤ 6`, et rien de plus. Six decks donnent un ordre : tel deck a le moins de
Contres du corpus, tel autre la plus forte probabilité de voir un Bloqueur au tour 3. Ils ne donnent **aucun seuil**
(un quartile de six valeurs est la 2ᵉ ou la 5ᵉ d'entre elles, pas une frontière), **aucune note**, et aucune lecture de
méta : la provenance du fichier le dit, ce sont six listes de construction. `--extremes` ne montre que les champs où
le deck est premier ou dernier **et** où le corpus n'est pas plat — l'égalité à six n'est pas un extrême.

Un rang sur un chemin partiel se lit avec son effectif à lui (`of`), jamais avec les six du corpus.

<a id="bruit"></a>
## Le bruit nommé

La ligne de base distribue tout ce que les quatre règles laissent passer, et une part de ce qui passe ne distingue
aucun deck **par construction**. Elle n'est pas filtrée côté Core — un filtre y serait une seconde copie de la forme
des payloads — ni retirée des payloads, dont la forme est celle de leurs tasks. Elle est nommée ici, et mesurée dans
la [task](../../../../../docs/tasks/one-piece/E3-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-one-piece.md#mesures-e3-4-2) :

- **les constantes d'un deck légal** : `population` (50, chaque KPI la recopie), `drawn` (5), `deck_size`,
  `don_by_turn.don_deck` (10), `composition.off_leader_color_copies` (0), `legality.verdict.failing_count` (0) ;
- **la table des tours** : `don_by_turn` en entier, et les `cards_seen` et `don` que `seen_by_turn`,
  `counter_density`, `blocker_density`, `playability` et `dead_hand` recopient à chaque tour — des fonctions du seul
  tour et du siège ([pioche](game-model.md#pioche), [DON!!](game-model.md#don)) ;
- **`redundancy` en entier** : la probabilité de voir une carte à 1, 2, 3 ou 4 exemplaires dans un deck de 50 ne
  dépend que de ces deux nombres ; la seule partie du KPI qui varie, ses entrées par carte, est une liste ;
- **les `copies` des groupes**, recopiées sous chaque KPI de pioche qui reprend le groupe (`opening_hand`,
  `mulligan_gain`, `seen_by_turn` premier et second) : le même nombre, quatre chemins ;
- **`seen_by_turn`** porte à lui seul plus de la moitié des chemins — dix tours, deux sièges, chaque groupe.

- **les KPI de l'effet compilé** recopient la même table des tours (`cards_seen` sous `effect_draw_search` et
  `effect_removal`) ; `effect_don_acceleration.by_cost.….without` est une fonction du seul coût et du siège, et
  `….by` est un numéro de carte (une chaîne, non distribuée) ou `null` (compté « non défini ») ; un chemin `by_cost.{c}`
  ou `by_bound.{borne}` n'existe que sur les decks qui ont ce coût ou cette borne. Un deck analysé sans artefacts n'a
  **aucun** chemin des neuf KPI qui lisent les artefacts : « non mesuré » n'est pas un zéro
  ([ADR 0323](../../../../../docs/adr/0323-un-kpi-one-piece-qui-lit-l-effet-compile-dit-non-mesure-sans-artefacts.md)) ;
- **le second lot** n'est distribué que par ses tables : les sites, les paires, les déclenchements et les conditions
  sont des **listes** (non distribuées) ; restent `copies`, `by_kind`, `by_timing`, `by_duration`, `by_genre`,
  `by_relation`, `distinct_pairs`, `feeds.by_kind` et `seen_by_turn` d'`effect_defense` — un `by_timing.{moment}` ou un
  `by_duration.{durée}` n'existe que sur les decks qui ont ce moment ou cette durée.

Le reste des champs plats est une **observation** et non une construction : une probabilité saturée à 1 sur les six
decks (`playability.….playable.probability` aux derniers tours), `composition.leader.power` à 5 000 sur les six
Leaders. Ceux-là pourraient bouger avec une septième liste.
