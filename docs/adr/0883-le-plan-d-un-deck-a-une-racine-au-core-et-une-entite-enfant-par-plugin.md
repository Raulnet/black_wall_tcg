# ADR 0883 — Le plan d'un deck a une racine au Core et une entité enfant par plugin

**Date** : 2026-12-20
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-20) — rédigé par Fable
**Task** : aucune — à cadrer avec les archétypes et la matrice de matchups

## Contexte

L'étude `.local/studies/black_wall_tcg_studies.md` posait quatre tables au Core (`deck_plan`, `deck_plan_matchup`, `deck_plan_playbook`, `archetype`) dont les colonnes — portefeuille, réservations, horizon, seuils — décrivent le plan de Riftbound ; Fable proposait soit un payload opaque, soit ces tables telles quelles, et Raulnet a proposé une troisième voie.

## Décision

Le plan d'un deck suit le principe de `Card` : une entité au Core, racine d'héritage, qui ne porte que ce que tout jeu partage, et une entité par plugin qui en hérite et porte la forme du plan de son jeu.

## Conséquences

- **La racine `deck_plan` ne porte que le commun** *(lecture de Fable, acceptée sous le nom « option C »)* : `game_id`, `deck_id`, `rules_version`, `plan_version`, `provenance`, le run d'origine. Le Core sert un plan dont la version est courante et refuse l'autre, sans lire sa forme.
- **La forme du plan vit dans l'entité enfant du plugin** (`deck_plan_riftbound`), avec des colonnes typées ; un second jeu ajoute la sienne sans toucher au Core.
- **L'héritage ne sert qu'à la racine** *(lecture de Fable)* : les sous-plans par archétype adverse et leurs playbooks sont des tables du plugin seul, rattachées à son entité enfant.
- **La carte des entités enfants est fournie par les plugins** *(lecture de Fable)* : `Card` importe aujourd'hui les trois classes de plugin dans son `DiscriminatorMap`, ce que le Core ne devrait pas faire ; `deck_plan` ne reproduit pas cet accroc, `Card` reste tel quel.
- **Le fichier `Resources/Decks/{slug}.playbook.json` reste la source d'un plan dérivé** *(lecture de Fable)* : le simulateur joue sans base et lit ce fichier, et son suivi dans git est le garde d'une dérivation qui bouge. La table en est la forme chargée, par un import câblé dans `make db`.
- **Une ligne `measured` n'a pas de fichier** : elle se refait par son run. Dérivé et mesuré cohabitent dans la même table par la colonne `provenance`, comme dans `heuristic_weights`, et l'import ne forge jamais un `measured`.
- **Rien ne lit cette table aujourd'hui** : elle se cadre avec son premier consommateur, pas avant.

## Corps

Raulnet, 2026-12-20, à la lecture des deux options de Fable (payload opaque, ou les quatre tables de l'étude) :

> « Question: ne peut on pas avoir le même principe que pour la class Card cad un entity core+entity plugin qui herite de core ? »

Puis, à la lecture de la formulation de Fable et de ses trois réserves :

> « option C »

## Origine

Conversation du 2026-12-20, sans texte antérieur à recopier.
