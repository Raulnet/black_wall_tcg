# ADR 0064 — Un plugin ne partage aucun outil avec un autre : seul le Core, par ses interfaces

**Date** : 2026-09-13
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`

## Contexte

Le cadrage de la task-108 proposait un générateur d'index Cyberpunk « frère » de celui de Riftbound, important ses fonctions, sous des cibles `make` communes — dans la continuité du parseur PHP `NumberedMarkdownRulebookParser`, nommé par le format pour servir les deux jeux.

## Décision

Recadrage Raulnet : CyberpunkTCG est un AUTRE plugin — nouvelles règles, nouvel AST, nouveau moteur de jeu — et les outils de Riftbound ne doivent PAS lui être compatibles ; ce qui se partage vit uniquement au niveau du Core, via des interfaces.

## Conséquences

- La task-108 est recadrée : le générateur d'index Cyberpunk ne partage rien avec celui de Riftbound, et ce que les deux ont en commun est le CONTRAT (`make rules-index GAME=…`), jamais une fonction importée.
- `tools/rules/*.py` sous un nom générique EST la dérive nommée : c'est l'outillage de Riftbound, à ranger sous son nom (`tools/rules/riftbound/`).
- `NumberedMarkdownRulebookParser` dans `src/Core/Rule/Import/` est la même dérive côté PHP — un parseur de format posé au Core pour qu'un second jeu le réemploie ; le Core garde `RulebookParserInterface`, `RulebookImporter` et `AbstractImportRulesCommand`, le parseur redescend dans son plugin (task à cadrer).
- La phrase de `src/Plugin/Riftbound/CLAUDE.md` « *L'import du règlement n'est pas là, et c'est volontaire* » cesse d'être une doctrine et devient l'historique de cette dérive.

## Corps

Raulnet, 2026-09-13, à la lecture du cadrage de la task-108 :

> Alors important il y a eu une dérive sur le projet, CyberpunkTCG est un autre plugin, donc
> nouvelles règles, nouvel AST, nouveau moteur de jeu, etc. Les outils de Riftbound ne devraient
> pas être compatibles, uniquement au niveau du Core via les interfaces.

Ce que le cadrage avait proposé, et que cette décision écarte :

- **⚖️ n°1 de la 108, option A** — « *un script FRÈRE … qui importe de `index-rulebook.py` ce
  qui ne dépend pas de la grammaire* » : une importation d'un outil de Riftbound par un outil de
  Cyberpunk, c'est-à-dire une dépendance de plugin à plugin sous couvert d'un dossier
  `tools/rules/` au nom générique ;
- **⚖️ n°3 de la 108, option A** — « *les mêmes cibles régénèrent et vérifient Riftbound PUIS
  Cyberpunk* » avec des variables `_CYBERPUNK` à côté des variables Riftbound : un `Makefile` qui
  énumère les jeux au lieu de les résoudre par `GAME=`, la forme que `game-create`, `rules-import`
  et `decks-import` suivent déjà.

Ce qui l'avait rendu plausible : `tools/rules/index-rulebook.py` dit dans son propre docstring
« *Il lit les deux règlements numérotés du dépôt, comme `NumberedMarkdownRulebookParser` du côté
PHP — Riftbound et Cyberpunk TCG, dont le préambule dit lui-même être « structured in the format
used by the Riftbound Core Rules »* ». Le document Cyberpunk d'alors (une restitution non
officielle, remplacée le 2026-09-03) avait été ÉCRIT dans le format de Riftbound pour être lu par
ses outils — c'est la dérive, et son remplacement par les Comprehensive Rules officielles (un
format à elles) en a retiré la seule justification.

## Origine

Message de Raulnet dans la session du 2026-09-13, en réponse au cadrage `624c73fb` ; recadrage
appliqué au dossier de la task-108 dans le commit qui porte cet ADR.
