# ADR 0323 — Un KPI One Piece qui lit l'effet compilé dit « non mesuré » sans artefacts

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : tranché par la fiche E3/2.8 (« *les cinq familles nouvelles disent « non mesuré : artefacts absents » d'une façon que l'appelant distingue d'un zéro* ») ; la forme est rédigée par l'agent de la fiche
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md`

## Contexte

Les artefacts `CardAst` et l'index des effets sont ignorés par git : un poste neuf, un worktree ou un `make db` qui ne
les génère pas analyse des decks sans eux. La fiche tranche le principe (ne rien deviner, distinguer d'un zéro, ne rien
casser) sans écrire la forme du payload ni l'ordre de `make db`.

## Décision

Un KPI qui lit l'effet compilé rend, sans artefacts ou sans index, le payload `{"reason": "…", "status":
"not_measured"}` — **aucun nombre** — et, mesuré, porte `"status": "measured"` à côté de ses nombres ; `make db` génère
les artefacts (`onepiece-ast-generate`) et l'index (`onepiece-index-build`) avant `deck-analyse GAME=one_piece`.

## Conséquences

- La ligne de base ne distribue aucun chemin d'un KPI non mesuré : `CorpusValueWalker` saute les chaînes, donc un deck
  non mesuré n'a pas de chemin, là où un zéro en aurait un.
- Les quatorze KPI qui ne lisent aucun effet sont calculés dans les deux cas, et `app:deck:analyse` ne lève pas.
- `make db` gagne deux étapes sans base ni réseau (≈ 15 s pour 3 001 numéros, mesuré le 2026-11-22) ; `db-test` et
  `db-e2e` ne changent pas.
- La couverture par le moteur (`engine_coverage`) lit un fichier suivi, pas les artefacts : elle n'est « non mesurée »
  que sans ce fichier.

## Corps

La fiche, mot pour mot : « **Les artefacts sont gitignorés** : sans eux, l'analyse ne devine rien. Les cinq familles
nouvelles disent « non mesuré : artefacts absents » d'une façon que l'appelant distingue d'un zéro, les cinq familles
existantes restent calculées, et `make db` ne casse pas. La fiche dit dans quel ordre `make db` doit générer les
artefacts pour que ces KPI soient remplis, et le fait si c'est une ligne de Makefile. »

## Origine

`docs/tasks/one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md`, § « Ce qui est tranché
d'avance » ; `src/Plugin/OnePieceCardGame/document/deck-analyse/kpi-effect.md#lecture`.
