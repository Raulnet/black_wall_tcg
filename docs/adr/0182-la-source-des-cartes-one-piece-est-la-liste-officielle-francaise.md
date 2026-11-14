# ADR 0182 — La source des cartes de One Piece Card Game est la liste officielle française

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet (« *pour la liste des cartes, il n'y a pas de json, uniquement un endpoint html, https://fr.onepiece-cardgame.com/cardlist/ ; il y a dedans un sélecteur qui fournit les id des sets et ensuite il faut faire un call sur /cardlist avec un formulaire et un id d'un set : exemple .local/onepiece_culr.txt* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/0.1-la-source-des-cartes-mesuree-sur-un-set.md`

## Contexte

⚖️ OP-5 de l'ADR 0178 laissait la source des cartes à une mesure. Raulnet l'a nommée ; Fable l'a mesurée sur un Set
(`622116`, OP-16), en un appel.

## Décision

Le corpus de One Piece Card Game est lu sur la liste de cartes du site officiel français : le sélecteur
`<select name="series">` donne l'identifiant de chaque Set, et un `POST /cardlist/` par Set (`freewords=&series={id}`)
rend une page HTML dont chaque bloc `<dl class="modalCol">` est une impression de carte.

## Conséquences

- Le texte, les caractéristiques et les mots-clefs sont en français : `fr_FR` reste la langue de référence du jeu
  (⚖️ OP-4, E1-2).
- Le brut suivi est un `cards.json` structuré extrait du HTML, jamais le HTML lui-même ; les images (`webp`) sont
  téléchargées hors dépôt.
- Une impression parallèle (`{numéro}_p1`) ne diffère de sa carte que par l'image : une carte = un numéro, ses
  impressions sont rattachées.
- La récupération fait un appel par Set, avec une pause, un client au nom générique, sans cookie ; elle n'est jamais
  jouée par `make db`, qui importe le corpus suivi.
- La source ne liste que 39 Sets : `OP-01` → `OP-08` et `ST-01` → `ST-14` en sont absents. C'est une limite nommée,
  et ce qu'on en fait est ⚖️ E1-10, à trancher par Raulnet sur les comptes de la 4.1.

## Corps

Voir la section `## Mesures` de la fiche 0.1 (l'accès, la table des caractéristiques, les mots-clefs).

## Origine

Conversation du 2026-11-14 ; `.local/onepiece_culr.txt` (hors dépôt).
