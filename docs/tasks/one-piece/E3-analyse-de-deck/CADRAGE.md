# One Piece — E3 : cadrage proposé

**Statut :** retenu par Raulnet le 2026-11-15 sur ses recommandations, E3 avant E4 ([ADR 0204](../../../adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)) ; les treize fiches sont dans le
[README](README.md) — la task de V0 proposée ici est fondue dans la 4.1.
**Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E3, [`docs/DECK_ANALYSE.md`](../../../DECK_ANALYSE.md) (la couche
générique), le recensement de la
[E1/0.2](../E1-corpus-et-mots-clefs/0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md#mesures-e1-0-2)
(zone C : `src/Core/Deck/`, `/decks/{id}/analyse`), les chapitres 1, 2, 5, 6 et 7 des Règles complètes.

## Ce que E0 → E2 ont rendu possible, et ce qu'ils n'ont pas changé

- Six decks One Piece sont en base (deux de démonstration, quatre listes réelles), chacun de 51 cartes (un Leader et
  50), **aucun n'a d'analyse** : `app:deck:analyse` lève `UnsupportedDeckAnalyseException` pour ce jeu.
- Chaque carte porte en colonnes ce qu'un KPI sans compilateur peut lire : catégorie, couleurs, types, attributs,
  coût, puissance, Vie (Leader, mesurée de 2 à 6), (Symbole) Contre (1 794 Personnages sur 2 306 en portent un),
  texte de `[Déclenchement]` (301 Événements sur 434, 223 Personnages, 7 Lieux), mots-clefs du dictionnaire fermé.
- `Hypergeometric`, `DeckAnalyseService`, `app:deck:analyse`, la ligne de base (`Core/Deck/Baseline/`) et ses deux
  commandes sont génériques **par leur code**, et Riftbound **par leur forme** : `DeckAnalyseResult` a 27 champs
  nommés obligatoires et `deck_analyse` 27 colonnes, dont `runeConsistencyByTurn`, `runeEconomy`, `runePotential`,
  `battlefieldSelection`, `legendProfile`, `domainBalance`, `pointScoring`. `DeckAnalysisSummary` (la liste `/decks`)
  lit la consistance de rune ; `/decks/{id}/analyse` rend `RiftboundKpiPage` ; `/api/decks/{id}/analysis` sert
  `RiftboundAnalysisSerializer`. **C'est la fuite du Core que cette étape rencontre** (⚖️ E3-1).
- `make db` n'analyse que Riftbound (`deck-analyse GAME=riftbound`).

## Le modèle de jeu, lu dans le règlement

Tout ce qui suit est un fait du règlement, sans effet de carte :

| Fait | Règle | Ce qu'il donne à un KPI |
|---|---|---|
| Deck de 50 cartes, 1 Leader, deck DON!! de 10 | 5.1.2 | la population d'un tirage est 50 |
| Main de départ de 5 cartes | 5.2.1.6 | tirage initial |
| Une repioche : toute la main retourne au deck, remélangé, 5 nouvelles cartes | 5.2.1.6.1 | deux tirages **indépendants** — le gain du mulligan est exact, sans politique |
| La Vie : autant de cartes du dessus du deck que la valeur de Vie du Leader, face cachée | 5.2.1.7, 2.9.2 | un second tirage sans remise, de taille propre au Leader |
| 1 carte piochée par tour, sauf le premier tour du premier joueur | 6.3.1 | cartes vues au tour T : 5 + (T − 1) en premier, 5 + T en second |
| 2 DON!! par tour, 1 au premier tour du premier joueur, 10 au plus | 6.4.1 à 6.4.3 | la ressource est **déterministe** : 1, 3, 5, 7, 9, 10 en premier ; 2, 4, 6, 8, 10 en second |
| Jouer une carte coûte son coût en DON!! redressées | 2.7.2 à 2.7.4 | une carte est jouable au tour T si son coût ≤ DON!! du tour T |
| Un Personnage défaussé de la main ajoute son (Symbole) Contre | 2.10, 7.1.3.1.1 | la défense tenue en main est un tirage |
| Un Événement `[Contre]` se paie et s'active à l'étape de Contre | 7.1.3.1.2 | idem, avec un coût |
| Une Vie perdue rejoint la main ; un `[Déclenchement]` peut s'activer | 7.1.4.1.1.2 | probabilité d'un `[Déclenchement]` parmi les cartes de Vie |
| Deck vide = défaite | 1.2.1.1.2 | le tour d'épuisement sans effet : 50 − 5 − Vie cartes, une par tour |

**La différence avec Riftbound qui commande tout le reste** : la ressource ne se pioche pas. Il n'y a ni « manquer de
ressource » ni « en piocher trop » ; la question devient « ai-je en main, au tour T, une carte que mes DON!! du tour T
paient ? ». Aucun KPI de Riftbound ne se recopie : ce plugin écrit les siens
([ADR 0064](../../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)), sur le seul `Hypergeometric` du Core.

## Les KPI proposés — quatorze, en cinq familles

Chacun cite sa règle dans `src/Plugin/OnePieceCardGame/document/deck-analyse/`. Aucun ne lit un texte d'effet.

| Famille | KPI | Ce qu'il mesure | Règle |
|---|---|---|---|
| **Pioche** | `opening_hand` | P(au moins une copie) de chaque carte et de chaque groupe dans les 5 cartes de départ | 5.2.1.6 |
| | `mulligan_gain` | la même probabilité avec la repioche, et l'écart | 5.2.1.6.1 |
| | `seen_by_turn` | P(avoir vu la carte) au tour 1 à 10, en premier et en second | 6.3.1 |
| | `redundancy` | ce que 1, 2, 3 ou 4 exemplaires d'un même numéro donnent au tour T | 5.1.2.3 |
| | `deck_exhaustion` | le tour où le deck est vide sans effet de pioche | 1.2.1.1.2 |
| **DON!! et coût** | `don_by_turn` | la table des DON!! disponibles, déterministe, pour les deux sièges | 6.4 |
| | `cost_curve` | les cartes du deck par coût et par catégorie | 2.7 |
| | `playability` | P(au moins une carte jouable en main) à chaque tour ; P(une carte du coût exact du tour) | 2.7.2, 6.4.1 |
| | `dead_hand` | P(aucune carte jouable aux tours 1 à 3) dans la main de départ | 2.7.2, 5.2.1.6 |
| **Défense** | `counter_density` | cartes à (Symbole) Contre par valeur, Événements `[Contre]` ; valeur de Contre attendue en main au tour T ; P(au moins k cartes de Contre) | 2.10, 7.1.3 |
| | `blocker_density` | Personnages `[Bloqueur]` par coût, P(en avoir un jouable) au tour T | chap. 10 |
| **Vie** | `life_triggers` | P(au moins un `[Déclenchement]`) et nombre attendu parmi les cartes de Vie du Leader | 5.2.1.7, 7.1.4.1.1.2 |
| **Composition** | `composition` | répartition par catégorie, couleur (Leader bicolore), type, attribut, puissance par coût, densité de chaque mot-clef imprimé | 2.2 à 2.6 |
| | `legality` | le verdict de `OnePieceDeckLegality`, recopié dans l'analyse | 5.1.2 |

Paramètres de l'analyse : `onThePlay` (premier ou second, défaut premier) ; la Vie se lit sur le Leader du deck.

**Ce qui n'est pas mesuré, et qui est nommé** (`limits.md`) : la pioche, la recherche et le retrait (effets, E4) ;
les DON!! gagnés ou rendus par un effet, `[DON!! −X]` ; la réduction de coût ; la capacité du Leader ; les synergies
de type (le deck dit *combien* de cartes portent un type, pas quel type son Leader demande) ; la main qui grossit
quand une Vie est perdue ; toute politique de mulligan (le KPI donne la probabilité, pas la décision).

## ⚖️ à trancher

- **E3-1 — Où le Core range les payloads de One Piece.** Trois voies :
  - **A — réutiliser les 27 champs** : remplir ceux dont le nom convient, laisser les autres vides. Aucun changement
    au Core, mais `runeEconomy` porterait des DON!! ou resterait vide, et la moitié des KPI ci-dessus n'a aucun champ.
  - **B — un champ opaque de plus (recommandé)** : `DeckAnalyseResult::$payloads` et une colonne `deck_analyse.payloads`
    (JSON, `identifiant de KPI → payload`), les 27 champs nommés devenant facultatifs ; One Piece n'écrit que là, la
    ligne de base le parcourt. Riftbound ne change pas d'un octet — garde : sa ligne de base suivie régénérée sans
    diff, `deck-remeasure` identique. Une migration, un ADR.
  - **C — migrer aussi Riftbound vers ce champ** : l'état final juste, mais 27 colonnes, le sérialiseur, la page des
    KPI et la remesure de Riftbound bougent pendant que la phase 3 les lit. Hors de ce chantier ; à nommer dans l'ADR
    comme la dette que B laisse.
- **E3-2 — Le palier.** Comme en E2 : **palier A (recommandé)** — calculer, stocker, situer, documenter, câbler
  `make db`, sans écran ; **palier B** — la page `/decks/{id}/analyse` et le résumé de `/decks` pour One Piece, par
  un contrat optionnel (`RiftboundKpiPage` et `RiftboundAnalysisSerializer` sont injectés par type concret). Le
  critère de sortie de la roadmap ne demande pas d'écran. Le palier A vérifie quand même que la liste `/decks` et la
  page d'un deck One Piece ne montrent rien de faux une fois l'analyse stockée.
- **E3-3 — La ligne de base sur six decks.** `resources/deck-baseline/one_piece.json` est dans l'objectif de l'étape,
  et six decks font un rang « 3ᵉ sur 6 ». Recommandation : l'écrire quand même — une position est un rang **et son
  dénominateur**, le fichier ne ment pas — et l'élargir quand Raulnet dépose d'autres listes dans `Resources/Decks/`
  (format onepiecetopdecks, ADR 0198) ; la régénération produit alors un diff, ce qui est le garde voulu.
- **E3-4 — Les groupes d'une carte.** `opening_hand` et `seen_by_turn` par carte sont sans débat ; par **groupe**, il
  faut une liste fermée. Recommandation : les groupes sont ceux que le corpus porte déjà — catégorie, coût, valeur de
  Contre, mot-clef imprimé, type — et aucun rôle (« finisseur », « retrait ») n'est inventé avant E4.
- **E3-5 — L'horizon.** Recommandation : tours 1 à 10 (les 10 DON!! sont là au tour 6 en premier, au tour 5 en
  second ; au-delà, seule la pioche bouge), publié pour les deux sièges plutôt que par un paramètre qui en cache un.
- **E3-6 — Comment les nombres publiés sont vérifiés.** Riftbound a `deck-remeasure`, qui relit les nombres de sa
  documentation contre le code. Recommandation : pas de commande de remesure ici ; chaque KPI a un test à **valeur
  exacte calculée à la main** sur une liste de démonstration (une fraction, pas un arrondi), et `verification.md` dit
  lesquelles ; la documentation ne publie aucun nombre de corpus hors de la ligne de base suivie.
- **E3-7 — Le Leader à plusieurs Vies imprimées ou sans Vie lue.** La Vie mesurée va de 2 à 6. Recommandation : un
  deck dont le Leader n'a pas de Vie en base est **refusé** par l'analyse, nommé, jamais analysé avec une valeur par
  défaut.

## Découpage proposé (palier A, voie B)

| Task (grain d'un contrat ou d'un service) | Vague |
|---|---|
| Ce que `/decks`, la page d'un deck et l'API d'analyse font d'un deck One Piece analysé — mesuré, pas supposé | V0 |
| `DeckAnalyseResult::$payloads`, la colonne `deck_analyse.payloads`, les 27 champs facultatifs, `CorpusValueWalker` les parcourt (ADR) | V1 |
| Le modèle de jeu : `document/deck-analyse/README.md` et `game-model.md`, chaque fait avec sa règle | V1 |
| `OnePieceDeckPopulation` : un deck → Leader, Vie, les 50 cartes et leurs groupes ; ce qu'il refuse | V2 |
| `OnePieceTurnModel` : cartes vues et DON!! disponibles par tour et par siège | V2 |
| `OnePieceDrawKpi` (`opening_hand`, `mulligan_gain`, `seen_by_turn`, `redundancy`, `deck_exhaustion`) | V2 |
| `OnePieceDonKpi` (`don_by_turn`, `cost_curve`, `playability`, `dead_hand`) | V2 |
| `OnePieceDefenseKpi` (`counter_density`, `blocker_density`) | V2 |
| `OnePieceLifeKpi` (`life_triggers`) | V2 |
| `OnePieceCompositionKpi` (`composition`, `legality`) | V2 |
| `OnePieceDeckAnalyse` (`DeckAnalyseInterface`) : assemble, version d'algorithme `1.0`, instantané `cards` | V3 |
| `make db` analyse les decks One Piece ; `app:deck:analyse` ne nomme plus Riftbound dans son aide ni son erreur | V4 |
| `resources/deck-baseline/one_piece.json` : la ligne de base suivie, et `app:deck:position` sur un deck One Piece | V4 |
| La documentation par famille (`kpi-draw.md`, `kpi-don.md`, `kpi-defense.md`, `kpi-life.md`, `kpi-composition.md`), `limits.md`, `verification.md` | V5 |

Quatorze tasks, aucune sur du JS, une seule migration. Ordre : V0 ‖ modèle de jeu ; la V1 du Core ; `Population` ‖
`TurnModel` ; les cinq familles deux par deux ; l'assembleur ; les deux exposants ; la documentation.

## Hors périmètre proposé

Tout KPI qui lit un effet compilé (E4) ; l'écran d'analyse (palier B, à décider après le A) ; les chaînes d'un deck
(`DeckChainsInterface`, après E4) ; un plan de deck ou un playbook ; une analyse « contre » un deck adverse ; la
migration des 27 colonnes de Riftbound (voie C).
