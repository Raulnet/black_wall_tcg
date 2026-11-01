# ADR 0162 — `make db` analyse les decks qu'il importe

**Date** : 2026-11-01
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour câbler `app:deck:analyse` dans `make db`* », sur un ⚖️ remonté par l'agent de la task-236 et recommandé par Fable)
**Task** : livrée en commit séparé sur la branche de la task-237 (`docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md`), hors de ses tranches — une ligne de `Makefile`, aucune tranche à elle

## Contexte

`app:deck:analyse` existe depuis la task-20 et personne ne l'appelait sur une base fraîche : la base de dev portait **une** analyse pour 38 decks le 2026-11-01, alors que `/decks` propose un critère « à recalculer » et que la fiche d'analyse rend la dernière version stockée. La task-236 a porté le corpus à 46 decks et a lancé l'analyse à la main (46 analysés, 0 refus, ~2 s) ; son agent a demandé si la commande devait entrer dans `make db`.

Une analyse est **entièrement dérivée** du deck et du corpus, la discipline de `game_rules` et des `ai_profiles` (`.agent/database.md`) : rien n'y est saisi à la main, et elle se reconstruit à l'identique à algorithme égal. La ligne de base (`make deck-baseline`) ne dépend pas des analyses stockées : elle calcule sans persister, vérifié identique hors `generatedAt` après l'analyse.

## Décision

`make db` lance `app:deck:analyse --game=$(GAME)` après l'import des listes de decks, par une cible `deck-analyse` générique (`GAME=riftbound` par défaut, la forme de `deck-baseline`). Une base fraîche porte donc une version d'analyse par deck importé.

## Conséquences

- **`make db-test` et `make db-e2e` ne changent pas** : les tests qui ont besoin d'une analyse la produisent eux-mêmes, et une étape de plus dans la base e2e serait du temps payé par chaque passage sans qu'un parcours la consomme. Le jour où un parcours lit une analyse, c'est une ligne de plus dans `db-e2e`, pas un retour sur cette décision.
- **Le coût est mesuré** : ~2 s pour 46 decks (task-236, `#analyse-236`). Il croît avec le corpus ; une ligne de `## Mesures` le remesure si une task le fait bouger.
- **Un deck que l'analyse refuse** reste importé et le refus s'imprime : `make db` ne devient pas rouge pour une analyse, l'import des listes reste la vérité de la base.
- `.agent/database.md` dit en une phrase que les analyses sont dérivées et rejouées par `make db`, avec un lien ici.

## Corps

Raulnet, 2026-11-01, mot pour mot : « *Ok pour câbler `app:deck:analyse` dans `make db`* ».

Le ⚖️ tel que l'agent de la 236 l'a posé, mot pour mot : « *faut-il câbler `app:deck:analyse` dans `make db` ? Recommandation :
oui, après `decks-import`. Aujourd'hui une base fraîche n'a aucune version d'analyse en base. La ligne de base, elle, n'en
dépend pas : elle calcule sans persister, et je l'ai vérifiée identique hors `generatedAt` après l'analyse.* »
