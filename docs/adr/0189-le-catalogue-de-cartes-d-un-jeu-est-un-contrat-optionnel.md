# ADR 0189 — Le catalogue de cartes d'un jeu est un contrat optionnel

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui prend ⚖️ E1-3 sur la recommandation du recensement de la 0.2 — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/1.6-cardcataloginterface-le-catalogue-de-cartes-d-un-jeu.md`

## Contexte

`/cards` ne nomme aucun jeu dans son contrôleur, mais son modèle est celui de Riftbound : `CardListFilter` ne connaît
que les colonnes du Core, et `Domain` comme `Classification` n'ont pas de `game_id`. Pour un second jeu, les filtres
proposent le vocabulaire du premier, tous à zéro résultat, et ses propres critères sont ignorés sans message.

## Décision

Un jeu dont le modèle commun ne suffit pas implémente `App\Core\Contract\CardCatalogInterface`, contrat optionnel
taggé (`app.card_catalog`) : il rend son filtre (`CardCatalogFilterInterface`, opaque pour le Core), une `CardPage` par
une requête qu'il écrit sur sa table enfant, le total du jeu, les puces de ses critères actifs, le gabarit de sa barre
de filtres et les vocabulaires de ce gabarit. `CardCatalogService` le résout par `supports(Game)` et rend `null` à un
jeu qui n'en a pas : celui-ci reste sur le chemin par défaut. **Riftbound n'implémente pas ce contrat.**

## Conséquences

- L'écran de Riftbound est inchangé : le chemin par défaut n'est pas touché, et personne n'appelle le service avant
  la 4.5.
- `CardPage` sert telle quelle : son total est le total filtré ; le total du jeu est une méthode du contrat, pas un
  champ de page.
- Deux fournisseurs pour un même jeu : le premier répond, comme pour les trois contrats optionnels précédents.
- E2 mesurera si le catalogue JSON du constructeur de deck (`CardCatalogController`) se sert du même contrat.

## Corps

**(a) Le contrat suffit, s'il rend trois choses et pas une liste déclarative.** Sur la forme de `DeckChainsInterface`
(`#[AutoconfigureTag]`, `supports(Game)`, résolu par un service Core à `#[AutowireIterator]` comme `DeckChainsService`
et `MechanicsBacklogService`), il rendrait : un **objet filtre** du plugin lu depuis la query (avec son `toQuery()`
pour la pagination) ; une **page de cartes** (`CardPage`) pour ce filtre — c'est le plugin qui joint sa table enfant,
jamais le Core ; le **nom du gabarit** de la barre de filtres et ses variables (les vocabulaires du jeu). Une liste de
critères déclarative ne suffirait pas : coût, puissance, couleurs et mots-clefs (JSON) demandent des jointures et des
opérateurs propres à chaque table. Le gabarit de **carte** n'a pas besoin du contrat : `card/{slug}/detail.html.twig`
est déjà résolu par slug. Sans fournisseur, le contrôleur garde le chemin actuel — la réponse « ce jeu ne sait pas »
et la vue « tous les jeux ».

**(b) Riftbound identique à l'octet** : le plus sûr est que **Riftbound n'implémente rien** dans la 5.1 ; son écran
reste le chemin par défaut, inchangé, et ses tests fonctionnels ne bougent pas. Une implémentation qui recopierait
`CardListFilter` et la barre actuelle n'apporterait que du risque.

**(c) Découpage proposé pour la 5.1** (une task = un contrat ou un service) : 1. le contrat + son résolveur Core,
testé sur deux faux fournisseurs ; 2. l'objet filtre One Piece ; 3. le fournisseur One Piece (la requête jointe à
`card_one_piece`) ; 4. `CardController::index` délègue quand un fournisseur répond, vocabulaires et total filtrés
par jeu ; 5. les gabarits `templates/card/one_piece/` (barre de filtres, `detail`), l'état vide écrit avec
`game.slug` ; puis 5.1.1 et 5.1.2 comme cadrées. Ordre 1 → 2 → 3 → 4 ; le `detail` de 5 peut partir dès maintenant,
il ne dépend de rien.

**(d) Risques, et ce qu'il vaut mieux NE PAS faire maintenant** : ne pas rendre `CardListFilter` « générique » avec
coût et puissance (il joindrait une table de plugin) ; ne pas donner de `game_id` à `Domain`/`Classification` dans la
5.1 (migration du Core et de Riftbound) — filtrer par les cartes du jeu suffit ; ne pas toucher `CardCatalogController`
ni `DeckController`, fuites de E2, que le même contrat pourrait servir — à mesurer alors ; aucun JS. Risque : deux
chemins dans un contrôleur ; le test de l'étape 4 doit tenir les deux.

## Origine

`docs/tasks/one-piece/E1-corpus-et-mots-clefs/0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md`, section
`## Mesures` (ancre `mesures-e1-0-2`), « ⚖️ E1-3 — la forme du remède pour `/cards` », au commit `9624b621` — recopié
mot pour mot.
