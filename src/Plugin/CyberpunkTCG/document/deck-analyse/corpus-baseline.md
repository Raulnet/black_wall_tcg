# La ligne de base du corpus Cyberpunk

La ligne de base distribue, champ par champ, ce que les decks du corpus font sur les vingt-six KPI de l'analyse, et
situe un deck dans cette distribution par un **rang et son dénominateur**. Elle est entièrement générique : le
balayage, les quantiles et le fichier sont ceux de
[`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#ligne-de-base), dont les quatre règles s'appliquent ici
sans exception ; ce document ne dit que ce qu'elles donnent sur le corpus de ce jeu. Les chiffres datés vivent dans la
task qui les a mesurés,
[E5/4.2](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-cyberpunk.md#mesures-cyberpunk-e5-4-2).

```bash
make deck-baseline GAME=cyberpunk_tcg          # régénère resources/deck-baseline/cyberpunk_tcg.json (suivi)
make deck-position DECK="gig control GGY"
php bin/console app:deck:position --deck="Relic Smasher YYY" --extremes --format=json
```

Le fichier se régénère depuis une base où les listes de `Resources/Decks/` sont importées (`make db`) ; il ne relit
aucune analyse stockée, `app:deck:baseline` recalculant chaque deck. Régénéré sur un corpus inchangé, il ne diffère
que par `generatedAt`.

<a id="ce-qui-est-distribue"></a>
## Ce qui est distribué

Chaque KPI de `payloads` est distribué sous son identifiant
([ADR 0205](../../../../../docs/adr/0205-deckanalyseresult-porte-un-champ-opaque-payloads-pour-un-second-jeu.md)) ;
le fichier nomme les decks mesurés (`corpus.decks`).

- **Aucun chemin ne nomme une carte.** Les entrées par carte (`cards`, `legends`, `readings`, `checks`, `unread`,
  `not_complete`) sont des **listes**, que la règle 3 n'ouvre pas ; `cards` de l'analyse est clefé par l'identifiant
  de carte de la source, que la règle 2 écarte s'il apparaissait dans une clef.
- **Les tables par siège et par tour sont distribuées** (`by_seat.first.by_turn.4`, `by_order.ascending.by_turn.6`),
  comme les tables clefées par un nom fermé : type de carte (`opening_hand.by_type.Unit`), couleur
  (`composition.by_color.Green`, `ram_profile.colors.Red.margin`), verbe, mot-clef et groupe d'effets des
  dictionnaires, genre de changement de Gig, nombre d'exemplaires (`redundancy.by_copies.3`).
- **Les tables par valeur imprimée sont clefées `{champ}:{valeur}`**, la valeur croissante, puis `{champ}:none` pour
  les cartes qui n'en impriment pas : `cost_curve.by_cost.cost:2`, `composition.by_cost.cost:5`,
  `composition.by_power.power:none`, `steal_power.by_steals.steals:2`, `legend_profile.face_up_after_calls.calls:1`.
  La courbe de coût d'un deck se situe ainsi coût par coût, à côté de `average_cost` et `without_cost`.
- **Un chemin partiel** se lit avec son effectif (`of`), jamais avec les dix du corpus : la table « une Legend partie
  au field » (`budget_by_turn.legend_gone`) n'existe que pour les decks dont une Legend a un coût, et elle vaut `null`
  pour les autres ; `opening_hand.by_type.Gear` et `mulligan_gain.by_type.Gear` manquent aux deux decks sans Gear ; une
  table par valeur imprimée ne porte que les valeurs que le deck imprime, si bien que `cost_curve.by_cost.cost:9`
  situe un deck parmi ceux qui jouent une carte de coût 9 et que son absence vaut zéro exemplaire.

<a id="ce-que-huit-decks-disent"></a>
## Ce que dix decks permettent de dire

Un rang est **« k sur n »**, avec `n ≤ 10`, et rien de plus : dix listes de construction donnent un ordre, ni un
seuil, ni une note, ni une lecture de méta — la provenance du fichier le dit. `--extremes` ne montre que les champs où
le deck est premier ou dernier **et** où le corpus n'est pas plat.

<a id="bruit"></a>
## Le bruit nommé

La ligne de base distribue tout ce que les quatre règles laissent passer ; une part ne distingue aucun deck **par
construction**. Elle n'est pas filtrée côté Core — un filtre y serait une seconde copie de la forme des payloads — ni
retirée des payloads, dont la forme est celle de leurs fiches :

- **les constantes du modèle** : `population`, `drawn` (6), la table « Legends gardées » de `budget_by_turn` (une
  fonction du tour et du siège, [€$ par tour](game-model.md#budget)), `street_cred_by_turn` en entier (les dés seuls,
  le même pour tout deck, [Gigs](game-model.md#gigs)) ;
- **les entrées des dictionnaires qu'aucun deck ne lit** : chaque verbe, mot-clef et groupe d'effets est publié, à
  zéro compris, pour des clefs stables (fiche 2.7) — un verbe qu'aucune des dix listes n'imprime est un chemin à 0
  partout ;
- **les `rule: null`** des verbes et des groupes d'effets que le règlement ne définit pas (ADR 0590) : une étiquette,
  pas une mesure, que la règle 4 compte comme `null` parce qu'elle vaut `null` ; la même entrée, quand elle porte un
  numéro, est une chaîne et n'est pas distribuée.
